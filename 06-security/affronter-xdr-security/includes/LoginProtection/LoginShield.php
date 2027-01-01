<?php

namespace AffronterXDR\LoginProtection;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\Detection\EventCollector;
use AffronterXDR\Firewall\WafEngine;
use WP_Error;

defined('ABSPATH') || exit;

/**
 * Microsoft Defender for Identity-inspired Login Shield:
 * - Instant Ghost-User Trap (immediate lockout & blocklist on non-existent or honeypot usernames!)
 * - Invisible Login Form Anti-Bot Honeypot
 * - Adaptive Progressive Lockout (30m -> 24h -> 7d) with strict UTC timestamp check
 * - Automatic Attack Disruption (Password-Spray & Credential-Stuffing Detector)
 * - Active Session Kill-Switch support
 */
final class LoginShield
{
    public function __construct()
    {
        add_filter('authenticate', array($this, 'guard_authenticate'), 1, 3);
        add_action('wp_login_failed', array($this, 'handle_failed_login'), 10, 2);
        add_action('wp_login', array($this, 'handle_successful_login'), 10, 2);
        add_action('login_form', array($this, 'render_login_honeypot'));
    }

    /**
     * Render invisible anti-bot honeypot field inside wp-login.php form.
     */
    public function render_login_honeypot()
    {
        if (get_option('afxdr_login_honeypot', '1') !== '1') {
            return;
        }
        echo '<p style="position:absolute;left:-9999px;top:-9999px;height:0;width:0;overflow:hidden;" aria-hidden="true">'
            . '<label for="aff_xdr_company_url">Website</label>'
            . '<input type="text" name="aff_xdr_company_url" id="aff_xdr_company_url" value="" tabindex="-1" autocomplete="off" />'
            . '</p>';
    }

    /**
     * Pre-authentication guard:
     * 1. Rejects locked IPs immediately (UTC-safe!)
     * 2. Catches bots that filled invisible honeypot field
     * 3. Catches blacklisted honeypot usernames instantly (admin, root, wpadmin...)
     */
    public function guard_authenticate($user, $username, $password)
    {
        $ip = IpHelper::get_client_ip();

        if (IpHelper::is_whitelisted($ip)) {
            return $user;
        }

        // 1. Check active lockout
        if ($this->is_ip_locked($ip)) {
            EventCollector::log(
                'login_blocked',
                'high',
                'Blocked login attempt from currently locked IP address.',
                sanitize_text_field((string) $username),
                $ip,
                'T1110'
            );
            return new WP_Error(
                'afxdr_ip_locked',
                __('Zu viele fehlgeschlagene Anmeldeversuche. Zugriff vorübergehend durch Affronter XDR gesperrt.', 'affronter-xdr')
            );
        }

        // 2. Check invisible login form honeypot
        if (get_option('afxdr_login_honeypot', '1') === '1' && !empty($_POST['aff_xdr_company_url'])) {
            $uname = sanitize_text_field((string) $username);
            $this->lock_ip($ip, $uname, 99, 24 * 60, 3, 'Bot triggered invisible login honeypot');
            WafEngine::add_rule($ip, 'block', 'Login Honeypot Bot Trap', 'auto_xdr', 48);
            EventCollector::log(
                'honeypot_triggered',
                'critical',
                'Automated login bot caught by invisible honeypot field — IP blocked for 48h.',
                $uname,
                $ip,
                'T1110.001'
            );
            return new WP_Error(
                'afxdr_honeypot',
                __('Automatisierter Anmeldeversuch blockiert (Affronter XDR Shield).', 'affronter-xdr')
            );
        }

        // 3. Check Honeypot Blacklist Usernames (e.g. admin, root, wpadmin) before password hashing
        $uname_clean = trim(sanitize_text_field((string) $username));
        if ($uname_clean !== '' && $this->is_honeypot_username($uname_clean) && !get_user_by('login', $uname_clean) && !get_user_by('email', $uname_clean)) {
            $ban_hours = max(1, (int) get_option('afxdr_unknown_user_ban_hours', 24));
            $this->lock_ip($ip, $uname_clean, 10, $ban_hours * 60, 2, 'Honeypot username instant trap: ' . $uname_clean);
            WafEngine::add_rule($ip, 'block', 'Ghost/Honeypot username trap (' . $uname_clean . ')', 'attack_disruption', $ban_hours);
            EventCollector::log(
                'ghost_user_trap',
                'critical',
                'Instant Brute-Force Trap: Attacker probed blacklisted non-existent username "' . $uname_clean . '" — IP banned for ' . $ban_hours . 'h.',
                $uname_clean,
                $ip,
                'T1110.001'
            );
            return new WP_Error(
                'afxdr_ghost_trap',
                __('Ungültige Anmeldedaten. Sicherheitsprüfung aktiv.', 'affronter-xdr')
            );
        }

        return $user;
    }

    /**
     * Handle failed login with:
     * - Ghost-User Instant Ban (for ANY non-existent username!)
     * - Progressive Lockout (30m -> 24h -> 7d)
     * - Password-Spray Automatic Attack Disruption (>= 3 distinct usernames from same IP in 30m)
     */
    public function handle_failed_login($username, $error = null)
    {
        global $wpdb;

        $ip = IpHelper::get_client_ip();
        if (IpHelper::is_whitelisted($ip)) {
            return;
        }

        $uname = sanitize_text_field((string) $username);
        $table = $wpdb->prefix . 'afxdr_login_lockouts';
        if (!IpHelper::table_exists($table)) {
            return;
        }

        // Check if username actually exists in WordPress
        $user_exists = ($uname !== '') && (bool) (get_user_by('login', $uname) || (is_email($uname) && get_user_by('email', $uname)));

        // INSTANT GHOST-USER TRAP: attacker guessed a username that doesn't even exist!
        if (!$user_exists && $uname !== '' && get_option('afxdr_instant_ban_unknown_user', '1') === '1') {
            $ban_hours = max(1, (int) get_option('afxdr_unknown_user_ban_hours', 24));
            $this->lock_ip($ip, $uname, 5, $ban_hours * 60, 2, 'Non-existent login username trap: ' . $uname);
            WafEngine::add_rule($ip, 'block', 'Brute-force with non-existent username (' . $uname . ')', 'attack_disruption', $ban_hours);

            EventCollector::log(
                'ghost_user_trap',
                'high',
                'Brute-Force Shield: Non-existent username "' . $uname . '" attempted — IP automatically blocked for ' . $ban_hours . 'h.',
                $uname,
                $ip,
                'T1110.001'
            );
            return;
        }

        $record = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$table} WHERE ip_address = %s LIMIT 1", $ip),
            ARRAY_A
        );

        $failed_count = $record ? ((int) $record['failed_count'] + 1) : 1;
        $prev_user    = $record ? (string) ($record['username'] ?? '') : '';
        $distinct_u   = $record ? (int) ($record['distinct_usernames'] ?? 1) : 1;
        if ($record && $uname !== '' && strtolower($uname) !== strtolower($prev_user)) {
            $distinct_u++;
        }

        $max_attempts = max(1, (int) get_option('afxdr_login_max_attempts', 3));
        $base_mins    = max(5, (int) get_option('afxdr_login_lockout_minutes', 30));

        // Adaptive progressive lockout escalation
        $ban_level    = 0;
        $lock_minutes = 0;
        $reason       = 'Failed login attempts (' . $failed_count . ')';

        if ($failed_count >= ($max_attempts + 5)) {
            $ban_level    = 3;
            $lock_minutes = 7 * 24 * 60; // 7 days
            $reason       = 'Repeat Brute-Force Offender (7d ban)';
        } elseif ($failed_count >= ($max_attempts + 2)) {
            $ban_level    = 2;
            $lock_minutes = 24 * 60; // 24 hours
            $reason       = 'Escalated Brute-Force Lockout (24h)';
        } elseif ($failed_count >= $max_attempts) {
            $ban_level    = 1;
            $lock_minutes = $base_mins;
            $reason       = 'Threshold exceeded (' . $failed_count . '/' . $max_attempts . ')';
        }

        $this->lock_ip($ip, $uname, $failed_count, $lock_minutes, $ban_level, $reason, $distinct_u);

        // Single clean event log (no duplicate LoginMonitor!)
        EventCollector::log(
            'failed_login',
            $failed_count >= $max_attempts ? 'high' : 'medium',
            'Failed login attempt #' . $failed_count . ' for username "' . $uname . '"' . ($user_exists ? ' (existing account)' : ' (unknown account)'),
            $uname,
            $ip,
            'T1110.001'
        );

        if ($lock_minutes > 0) {
            if ($ban_level >= 2) {
                WafEngine::add_rule($ip, 'block', $reason, 'auto_xdr', (int) ceil($lock_minutes / 60));
            }
            EventCollector::log(
                'ip_locked',
                $ban_level >= 2 ? 'critical' : 'high',
                'IP locked for ' . $lock_minutes . ' min (' . $reason . ').',
                $uname,
                $ip,
                'T1110'
            );
        }

        // AUTOMATIC ATTACK DISRUPTION: Password Spray Detection (>= 3 distinct usernames from same IP)
        if (get_option('afxdr_auto_attack_disruption', '1') === '1' && $distinct_u >= 3) {
            WafEngine::add_rule($ip, 'block', 'Automatic Attack Disruption: Password Spray (' . $distinct_u . ' usernames)', 'attack_disruption', 72);
            $this->lock_ip($ip, $uname, $failed_count, 72 * 60, 3, 'Automatic Attack Disruption: Password Spray', $distinct_u);
            EventCollector::log(
                'password_spray',
                'critical',
                'AUTOMATIC ATTACK DISRUPTION: IP attempted ' . $distinct_u . ' distinct usernames — contained & blocked for 72h.',
                $uname,
                $ip,
                'T1110.003'
            );
        }
    }

    public function handle_successful_login($user_login, $user)
    {
        global $wpdb;
        $ip = IpHelper::get_client_ip();
        $table = $wpdb->prefix . 'afxdr_login_lockouts';
        if (IpHelper::table_exists($table)) {
            $wpdb->delete($table, array('ip_address' => $ip), array('%s'));
        }

        EventCollector::log(
            'successful_login',
            'low',
            'Successful authenticated login.',
            sanitize_text_field($user_login),
            $ip,
            'T1078'
        );
    }

    /**
     * Upsert lockout record cleanly with UTC locked_until.
     */
    private function lock_ip($ip, $username, $failed_count, $lock_minutes, $ban_level, $reason, $distinct_u = 1)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'afxdr_login_lockouts';
        if (!IpHelper::table_exists($table)) {
            return;
        }

        $locked_until = ($lock_minutes > 0)
            ? gmdate('Y-m-d H:i:s', time() + ((int) $lock_minutes * 60))
            : null;

        $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE ip_address = %s LIMIT 1", $ip));
        $data = array(
            'username'           => substr(sanitize_text_field((string) $username), 0, 60),
            'failed_count'       => (int) $failed_count,
            'ban_level'          => (int) $ban_level,
            'distinct_usernames' => max(1, (int) $distinct_u),
            'reason'             => substr(sanitize_text_field((string) $reason), 0, 190),
            'locked_until'       => $locked_until,
            'last_attempt'       => current_time('mysql'),
        );

        if ($exists) {
            $wpdb->update(
                $table,
                $data,
                array('ip_address' => $ip),
                array('%s', '%d', '%d', '%d', '%s', '%s', '%s'),
                array('%s')
            );
        } else {
            $data['ip_address'] = $ip;
            $data['created_at'] = current_time('mysql');
            $wpdb->insert(
                $table,
                $data,
                array('%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s')
            );
        }
    }

    /**
     * UTC-safe lockout verification (fixes v1.0.0 timezone drift bug!).
     */
    public function is_ip_locked($ip)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'afxdr_login_lockouts';
        if (!IpHelper::table_exists($table)) {
            return false;
        }

        $record = $wpdb->get_row(
            $wpdb->prepare("SELECT locked_until FROM {$table} WHERE ip_address = %s LIMIT 1", $ip),
            ARRAY_A
        );

        if (!$record || empty($record['locked_until'])) {
            return false;
        }

        $ts = strtotime($record['locked_until'] . ' UTC');
        if ($ts && $ts > time()) {
            return true;
        }

        // Expired lockout -> reset cleanly
        $wpdb->update(
            $table,
            array('failed_count' => 0, 'locked_until' => null, 'ban_level' => 0),
            array('ip_address' => $ip),
            array('%d', '%s', '%d'),
            array('%s')
        );
        return false;
    }

    private function is_honeypot_username($username)
    {
        $raw = (string) get_option('afxdr_honeypot_usernames', '');
        if ($raw === '') {
            return false;
        }
        $list = array_filter(array_map('strtolower', array_map('trim', preg_split('/\r\n|\r|\n/', $raw))));
        return in_array(strtolower($username), $list, true);
    }

    /**
     * Emergency Identity Kill-Switch: destroy all other sessions for all admins except current session.
     */
    public static function terminate_other_admin_sessions()
    {
        $current_user_id = get_current_user_id();
        $current_token   = function_exists('wp_get_session_token') ? wp_get_session_token() : '';
        $admins          = get_users(array('role' => 'administrator', 'fields' => array('ID')));
        $terminated      = 0;

        foreach ($admins as $adm) {
            $uid     = (int) $adm->ID;
            $manager = \WP_Session_Tokens::get_instance($uid);
            $all     = $manager->get_all();
            if ($uid === $current_user_id && $current_token !== '') {
                $before = count($all);
                $manager->destroy_others($current_token);
                $terminated += max(0, $before - 1);
            } else {
                $terminated += count($all);
                $manager->destroy_all();
            }
        }

        EventCollector::log(
            'session_terminated',
            'high',
            'Emergency Identity Kill-Switch executed: ' . $terminated . ' other administrator session(s) revoked.',
            wp_get_current_user()->user_login ?? 'admin',
            IpHelper::get_client_ip(),
            'T1550'
        );

        return $terminated;
    }
}
