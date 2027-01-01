<?php

namespace AffronterXDR\SecurityScore;

use AffronterXDR\Core\IpHelper;

defined('ABSPATH') || exit;

/**
 * Microsoft Secure Score-inspired 0-100 Exposure & Posture Scoring Engine.
 * Evaluates 4 weighted pillars: Identity/Brute-Force (30), Hardening/ASR (30), WAF/Containment (20), Integrity/Incidents (20).
 */
final class SecurityScoreEngine
{
    public static function calculate()
    {
        global $wpdb;

        $controls        = array();
        $recommendations = array();
        $earned          = 0;
        $max_points      = 100;

        // Helper to evaluate a boolean control
        $eval = function ($id, $pillar, $label, $points, $passed, $fix_url, $fix_hint) use (&$controls, &$recommendations, &$earned) {
            if ($passed) {
                $earned += $points;
            } else {
                $recommendations[] = array(
                    'id'      => $id,
                    'pillar'  => $pillar,
                    'label'   => $label,
                    'points'  => $points,
                    'fix_url' => $fix_url,
                    'hint'    => $fix_hint,
                );
            }
            $controls[] = array(
                'id'     => $id,
                'pillar' => $pillar,
                'label'  => $label,
                'points' => $points,
                'passed' => (bool) $passed,
                'hint'   => $fix_hint,
            );
        };

        // --- PILLAR 1: IDENTITY & BRUTE-FORCE DEFENSE (30 pts) ---
        $eval('ghost_trap', 'Identity', 'Ghost-User Instant Trap (unbekannte Loginnamen sofort sperren)', 10, get_option('afxdr_instant_ban_unknown_user', '1') === '1', 'afxdr-login-shield', 'Aktiviere den sofortigen Lockout bei nicht-existierenden Benutzernamen.');
        $eval('attack_disrupt', 'Identity', 'Automatic Attack Disruption (Password-Spray Schutz)', 8, get_option('afxdr_auto_attack_disruption', '1') === '1', 'afxdr-login-shield', 'Blockt IPs automatisch bei >= 3 unterschiedlichen Benutzernamen.');
        $eval('login_honeypot', 'Identity', 'Unsichtbarer Login-Formular Anti-Bot Honeypot', 6, get_option('afxdr_login_honeypot', '1') === '1', 'afxdr-login-shield', 'Fängt automatisierte Login-Bots noch vor der Passwortprüfung ab.');
        $has_admin_user = (bool) get_user_by('login', 'admin');
        $eval('no_default_admin', 'Identity', 'Kein Standard-Admin-Account namens "admin"', 6, !$has_admin_user, 'afxdr-login-shield', 'Nutze keinen Benutzer namens "admin" — höchstes Brute-Force-Ziel.');

        // --- PILLAR 2: ATTACK SURFACE REDUCTION & HARDENING (30 pts) ---
        $eval('xmlrpc_kill', 'Hardening', 'XML-RPC & system.multicall Hard-Kill aktiv', 7, get_option('afxdr_disable_xmlrpc', '1') === '1', 'afxdr-hardening', 'Blockiert XML-RPC Brute-Force-Amplification.');
        $eval('rest_users', 'Hardening', 'REST-API User-Enumeration (/wp/v2/users) blockiert', 6, get_option('afxdr_block_rest_users', '1') === '1', 'afxdr-hardening', 'Verhindert das Auslesen gültiger Loginnamen über die REST API.');
        $eval('author_enum', 'Hardening', 'Author-ID Enumeration (?author=1) blockiert', 5, get_option('afxdr_block_author_enum', '1') === '1', 'afxdr-hardening', 'Verhindert das Auslesen von Loginnamen über Author-URLs.');
        $eval('sec_headers', 'Hardening', 'OWASP HTTP Security Headers + HSTS aktiv', 6, get_option('afxdr_security_headers', '1') === '1', 'afxdr-hardening', 'Sendet nosniff, SAMEORIGIN, Referrer-Policy & HSTS.');
        $eval('generic_err', 'Hardening', 'Generische Login-Fehlermeldungen + WP-Version verborgen', 6, get_option('afxdr_generic_login_errors', '1') === '1' && get_option('afxdr_hide_wp_version', '1') === '1', 'afxdr-hardening', 'Verrät Angreifern weder gültige User noch die genaue WP-Version.');

        // --- PILLAR 3: REAL-TIME WAF & TLS (20 pts) ---
        $eval('waf_active', 'Firewall', 'Real-Time WAF (SQLi, XSS, LFI, RCE, Scanner Shield)', 12, get_option('afxdr_waf_enabled', '1') === '1', 'afxdr-firewall', 'Filtert schädliche Payloads und offensive Scanner in Echtzeit.');
        $eval('tls_https', 'Firewall', 'HTTPS / TLS Verschlüsselung aktiv', 8, is_ssl(), 'afxdr-hardening', 'Betreibe WordPress und Login ausschließlich über HTTPS/TLS.');

        // --- PILLAR 4: INTEGRITY & INCIDENT HYGIENE (20 pts) ---
        $last_fim = get_option('afxdr_last_fim_scan', array());
        $fim_ok   = is_array($last_fim) && !empty($last_fim['time']) && empty($last_fim['webshells']) && empty($last_fim['deleted']);
        $eval('fim_clean', 'Integrity', 'File Integrity & Uploads Webshell Radar sauber', 10, $fim_ok, 'afxdr-integrity', 'Führe einen SHA-256 Integritäts- & Webshell-Scan durch.');

        $incidents_table = $wpdb->prefix . 'afxdr_incidents';
        $open_critical   = 0;
        $open_high       = 0;
        if (IpHelper::table_exists($incidents_table)) {
            $open_critical = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$incidents_table} WHERE severity = 'critical' AND status = 'open'");
            $open_high     = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$incidents_table} WHERE severity = 'high' AND status = 'open'");
        }
        $eval('incidents_clean', 'Incidents', 'Keine unbehandelten Critical-Incidents offen', 10, $open_critical === 0, 'afxdr-incidents', 'Prüfe und schließe offene Critical-Incidents im Incident Center.');

        // Apply slight penalty if many unresolved high incidents pile up
        $score = max(0, min($max_points, $earned - min(10, $open_high * 2)));

        return array(
            'score'           => $score,
            'rating'          => self::get_rating_from_score($score),
            'grade_color'     => $score >= 85 ? '#16A34A' : ($score >= 65 ? '#D97706' : '#C1272D'),
            'controls'        => $controls,
            'recommendations' => $recommendations,
            'risk_factors'    => array(
                'open_critical' => $open_critical,
                'open_high'     => $open_high,
                'has_admin_uid' => $has_admin_user ? 1 : 0,
            ),
        );
    }

    public static function get_score()
    {
        $r = self::calculate();
        return (int) $r['score'];
    }

    public static function get_rating()
    {
        $r = self::calculate();
        return (string) $r['rating'];
    }

    private static function get_rating_from_score($score)
    {
        if ($score >= 90) {
            return 'Fortress Optimal';
        }
        if ($score >= 75) {
            return 'Strong Defense';
        }
        if ($score >= 55) {
            return 'Moderate Exposure';
        }
        return 'High Risk — Action Needed';
    }
}
