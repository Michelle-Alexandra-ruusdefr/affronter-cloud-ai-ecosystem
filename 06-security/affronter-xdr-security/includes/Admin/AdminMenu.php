<?php

namespace AffronterXDR\Admin;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\Firewall\WafEngine;
use AffronterXDR\SecurityScore\SecurityScoreEngine;

defined('ABSPATH') || exit;

/**
 * Main XDR Executive Command Center (afxdr-dashboard) — Microsoft Defender XDR × Affronter Mars Design.
 */
final class AdminMenu
{
    public function __construct()
    {
        UiHelper::enqueue_assets();
        add_action('admin_menu', array($this, 'register_menu'));
        add_action('admin_post_afxdr_quick_ban_ip', array($this, 'handle_quick_ban_ip'));
    }

    public function register_menu()
    {
        add_menu_page(
            'Affronter XDR Command Center',
            'Affronter XDR',
            'manage_options',
            'afxdr-dashboard',
            array($this, 'render_dashboard'),
            'dashicons-shield-alt',
            58
        );
    }

    public function handle_quick_ban_ip()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_quick_ban_ip');
        $ip     = sanitize_text_field(wp_unslash($_POST['ip_address'] ?? ''));
        $reason = sanitize_text_field(wp_unslash($_POST['reason'] ?? 'Manual containment from XDR Command Center'));
        $hours  = intval($_POST['hours'] ?? 0); // 0 = permanent
        if ($ip !== '') {
            WafEngine::add_rule($ip, 'block', $reason, 'manual', $hours);
        }
        wp_safe_redirect(admin_url('admin.php?page=afxdr-dashboard&banned=1'));
        exit;
    }

    public function render_dashboard()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        global $wpdb;
        $events_t    = $wpdb->prefix . 'afxdr_events';
        $incidents_t = $wpdb->prefix . 'afxdr_incidents';
        $lockouts_t  = $wpdb->prefix . 'afxdr_login_lockouts';
        $blocklist_t = $wpdb->prefix . 'afxdr_blocklist';
        $integrity_t = $wpdb->prefix . 'afxdr_integrity';

        $score_data = SecurityScoreEngine::calculate();

        $threats_24h   = IpHelper::table_exists($events_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$events_t} WHERE severity IN ('medium','high','critical') AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)") : 0;
        $brute_total   = IpHelper::table_exists($events_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$events_t} WHERE event_type IN ('failed_login','ghost_user_trap','honeypot_triggered','ip_locked','login_blocked','password_spray')") : 0;
        $ghost_traps   = IpHelper::table_exists($events_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$events_t} WHERE event_type IN ('ghost_user_trap','honeypot_triggered')") : 0;
        $waf_blocks    = IpHelper::table_exists($events_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$events_t} WHERE event_type LIKE 'waf_%' OR event_type = 'xmlrpc_blocked'") : 0;
        $open_inc      = IpHelper::table_exists($incidents_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$incidents_t} WHERE status IN ('open','investigating')") : 0;
        $active_bans   = IpHelper::table_exists($blocklist_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$blocklist_t} WHERE list_type = 'block' AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())") : 0;
        $active_locks  = IpHelper::table_exists($lockouts_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$lockouts_t} WHERE locked_until IS NOT NULL AND locked_until > UTC_TIMESTAMP()") : 0;
        $fim_files     = IpHelper::table_exists($integrity_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$integrity_t} WHERE status = 'active'") : 0;

        // 7-day threat counts for inline SVG bar chart
        $days = array();
        for ($i = 6; $i >= 0; $i--) {
            $d = gmdate('Y-m-d', time() - ($i * DAY_IN_SECONDS));
            $days[$d] = 0;
        }
        if (IpHelper::table_exists($events_t)) {
            $trend_rows = $wpdb->get_results(
                "SELECT DATE(created_at) AS d, COUNT(*) AS cnt FROM {$events_t}
                 WHERE severity IN ('medium','high','critical') AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                 GROUP BY DATE(created_at)",
                ARRAY_A
            );
            if (is_array($trend_rows)) {
                foreach ($trend_rows as $tr) {
                    if (isset($days[$tr['d']])) {
                        $days[$tr['d']] = (int) $tr['cnt'];
                    }
                }
            }
        }

        // Top targeted usernames (showing fake vs real!)
        $top_users = IpHelper::table_exists($events_t) ? $wpdb->get_results(
            "SELECT username, COUNT(*) AS cnt FROM {$events_t}
             WHERE username IS NOT NULL AND username <> '' AND event_type IN ('failed_login','ghost_user_trap','honeypot_triggered','login_blocked','password_spray')
             GROUP BY username ORDER BY cnt DESC LIMIT 10",
            ARRAY_A
        ) : array();

        // Top attacker IPs
        $top_ips = IpHelper::table_exists($events_t) ? $wpdb->get_results(
            "SELECT ip_address, COUNT(*) AS cnt, MAX(severity) AS max_sev, MAX(created_at) AS last_seen
             FROM {$events_t}
             WHERE ip_address IS NOT NULL AND ip_address <> '' AND severity IN ('medium','high','critical')
             GROUP BY ip_address ORDER BY cnt DESC LIMIT 10",
            ARRAY_A
        ) : array();

        // Latest 25 security events
        $latest_events = IpHelper::table_exists($events_t) ? $wpdb->get_results(
            "SELECT * FROM {$events_t} ORDER BY id DESC LIMIT 25",
            ARRAY_A
        ) : array();

        UiHelper::render_header('afxdr-dashboard', 'Microsoft Defender XDR Executive Command Center — Echtzeit Brute-Force-Abwehr, WAF, MITRE ATT&CK & Secure Score', true);

        if (!empty($_GET['banned'])) {
            echo '<div class="afxdr-notice-ok">🚫 IP-Adresse wurde sofort in die Affronter XDR Firewall-Blockliste aufgenommen!</div>';
        }

        // Row 1: Secure Score Ring + 7-Day Threat Bar Chart
        echo '<div class="afxdr-grid-2">';

        echo '<div class="afxdr-magiccard is-mars">';
        echo UiHelper::render_score_ring($score_data);
        if (!empty($score_data['recommendations'])) {
            echo '<div style="margin-top:14px;padding-top:12px;border-top:1px solid #E2E8F0;">';
            echo '<div class="afxdr-kpi-lbl" style="margin-bottom:8px;">Top Empfehlungen zur Score-Steigerung</div>';
            foreach (array_slice($score_data['recommendations'], 0, 3) as $rec) {
                echo '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;font-size:12.5px;">';
                echo '<span>⚠ ' . esc_html($rec['label']) . ' <strong>(+' . intval($rec['points']) . ' Pkt.)</strong></span>';
                echo '<a class="afxdr-btn afxdr-btn-navy afxdr-btn-sm" href="' . esc_url(admin_url('admin.php?page=' . $rec['fix_url'])) . '">Beheben →</a>';
                echo '</div>';
            }
            echo '</div>';
        } else {
            echo '<div style="margin-top:12px;"><span class="afxdr-chip afxdr-chip-ok">✅ Alle 12 XDR Security Controls optimal aktiv!</span></div>';
        }
        echo '</div>';

        // 7-Day Threat Timeline Inline SVG
        $max_val = max(1, max($days));
        echo '<div class="afxdr-magiccard is-ochre">';
        echo '<div class="afxdr-panel-head" style="margin-bottom:8px;"><h2>📈 7-Tage Threat-Aktivität (Brute-Force &amp; WAF)</h2><a class="afxdr-btn afxdr-btn-ghost afxdr-btn-sm" href="' . esc_url(admin_url('admin.php?page=afxdr-dashboard')) . '">🔄 Aktualisieren</a></div>';
        echo '<svg viewBox="0 0 560 155" width="100%" height="155" role="img" aria-label="7-Tage Bedrohungstrend">';
        $idx = 0;
        foreach ($days as $day => $cnt) {
            $x = 24 + ($idx * 76);
            $h = max(4, (int) round(($cnt / $max_val) * 105));
            $y = 122 - $h;
            $fill = $cnt >= 10 ? '#C1272D' : ($cnt > 0 ? '#D97706' : '#CBD5E1');
            echo '<rect x="' . intval($x) . '" y="' . intval($y) . '" width="44" height="' . intval($h) . '" rx="6" fill="' . esc_attr($fill) . '" />';
            echo '<text x="' . intval($x + 22) . '" y="' . intval($y - 5) . '" text-anchor="middle" font-size="11" font-weight="700" fill="#0B1530">' . intval($cnt) . '</text>';
            echo '<text x="' . intval($x + 22) . '" y="142" text-anchor="middle" font-size="10.5" fill="#64748B">' . esc_html(substr($day, 5)) . '</text>';
            $idx++;
        }
        echo '</svg>';
        echo '</div>';

        echo '</div>'; // grid-2

        // Row 2: 8 KPI Magiccards (Pills & Chips)
        echo '<div class="afxdr-grid-4">';
        $kpis = array(
            array('Threats (24h)', $threats_24h, 'Medium / High / Critical Events', 'is-mars'),
            array('Brute-Force Events', $brute_total, 'Gesamt erfasste Login-Angriffe', 'is-ochre'),
            array('Ghost-User & Honeypot Traps', $ghost_traps, 'Falsche Loginnamen sofort abgefangen', 'is-mars'),
            array('WAF & XML-RPC Blocks', $waf_blocks, 'SQLi / XSS / LFI / Scanner gestoppt', 'is-cyan'),
            array('Offene XDR Incidents', $open_inc, 'MITRE ATT&CK korreliert', $open_inc > 0 ? 'is-mars' : 'is-green'),
            array('Aktive Firewall-IP-Bans', $active_bans, 'Sofortiger HTTP 403 Schutz', 'is-navy'),
            array('Aktive Login-Lockouts', $active_locks, 'Temporäre/eskalierte Sperren', 'is-ochre'),
            array('Überwachte FIM-Dateien', $fim_files, 'SHA-256 Integritäts-Baseline', 'is-green'),
        );
        foreach ($kpis as $k) {
            echo '<div class="afxdr-magiccard ' . esc_attr($k[3]) . '">';
            echo '<div class="afxdr-kpi-lbl">' . esc_html($k[0]) . '</div>';
            echo '<div class="afxdr-kpi-val">' . esc_html(number_format_i18n($k[1])) . '</div>';
            echo '<div class="afxdr-kpi-sub">' . esc_html($k[2]) . '</div>';
            echo '</div>';
        }
        echo '</div>';

        // Row 3: Top Targeted Fake Usernames + Top Attacker IPs (1-Click Ban!)
        echo '<div class="afxdr-grid-2">';

        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>🎯 Meistangegriffene Loginnamen (Real vs. Fake/Ghost)</h2><a class="afxdr-btn afxdr-btn-navy afxdr-btn-sm" href="' . esc_url(admin_url('admin.php?page=afxdr-login-shield')) . '">Login Shield →</a></div>';
        echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · Loginname</th><th>B · Status</th><th>C · Versuche</th></tr></thead><tbody>';
        if (!empty($top_users)) {
            foreach ($top_users as $i => $u) {
                $exists = (bool) (get_user_by('login', $u['username']) || (is_email($u['username']) && get_user_by('email', $u['username'])));
                echo '<tr><th class="rn">' . intval($i + 1) . '</th><td><code>' . esc_html($u['username']) . '</code></td>';
                echo '<td>' . ($exists ? '<span class="afxdr-chip afxdr-chip-high">Existierender User</span>' : '<span class="afxdr-chip afxdr-chip-critical">👻 Fake / Ghost-User</span>') . '</td>';
                echo '<td><strong>' . intval($u['cnt']) . '</strong></td></tr>';
            }
        } else {
            echo '<tr><td colspan="4">Noch keine fehlgeschlagenen Loginnamen protokolliert.</td></tr>';
        }
        echo '</tbody></table></div></div>';

        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>🚫 Top Angreifer-IPs (1-Klick Containment)</h2><a class="afxdr-btn afxdr-btn-mars afxdr-btn-sm" href="' . esc_url(admin_url('admin.php?page=afxdr-firewall')) . '">Firewall &amp; Hunting →</a></div>';
        echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · IP-Adresse</th><th>B · Alerts</th><th>C · Aktion</th></tr></thead><tbody>';
        if (!empty($top_ips)) {
            foreach ($top_ips as $i => $row) {
                $ip = $row['ip_address'];
                $wl = IpHelper::is_whitelisted($ip);
                echo '<tr><th class="rn">' . intval($i + 1) . '</th><td><code>' . esc_html($ip) . '</code></td><td><strong>' . intval($row['cnt']) . '</strong></td><td>';
                if ($wl) {
                    echo '<span class="afxdr-chip afxdr-chip-ok">Allowlist</span>';
                } else {
                    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:0;display:inline;">';
                    wp_nonce_field('afxdr_quick_ban_ip');
                    echo '<input type="hidden" name="action" value="afxdr_quick_ban_ip">';
                    echo '<input type="hidden" name="ip_address" value="' . esc_attr($ip) . '">';
                    echo '<input type="hidden" name="hours" value="0">';
                    echo '<button type="submit" class="afxdr-btn afxdr-btn-mars afxdr-btn-sm">🚫 Dauerhaft sperren</button></form>';
                }
                echo '</td></tr>';
            }
        } else {
            echo '<tr><td colspan="4">Noch keine verdächtigen Angreifer-IPs vorhanden.</td></tr>';
        }
        echo '</tbody></table></div></div>';

        echo '</div>'; // grid-2

        // Row 4: Latest 25 XDR Events in Mars-Ocker Excel Matrix
        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>📡 Live XDR Telemetrie-Stream (Letzte 25 Events · Mars-Ocker Matrix)</h2><a class="afxdr-btn afxdr-btn-ochre afxdr-btn-sm" href="' . esc_url(admin_url('admin.php?page=afxdr-firewall#hunting')) . '">🔎 Advanced Hunting &amp; Export →</a></div>';
        echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · Zeit</th><th>B · Severity</th><th>C · Event</th><th>D · MITRE</th><th>E · User</th><th>F · IP</th><th>G · Detail</th></tr></thead><tbody>';
        if (!empty($latest_events)) {
            foreach ($latest_events as $idx => $ev) {
                echo '<tr><th class="rn">' . intval($idx + 1) . '</th>';
                echo '<td>' . esc_html($ev['created_at']) . '</td>';
                echo '<td>' . UiHelper::severity_chip($ev['severity']) . '</td>';
                echo '<td><code>' . esc_html($ev['event_type']) . '</code></td>';
                echo '<td>' . UiHelper::mitre_chip($ev['mitre_id'] ?? '') . '</td>';
                echo '<td>' . esc_html($ev['username'] ?: '—') . '</td>';
                echo '<td><code>' . esc_html($ev['ip_address'] ?: '—') . '</code></td>';
                echo '<td>' . esc_html($ev['message']) . '</td></tr>';
            }
        } else {
            echo '<tr><td colspan="8">Noch keine XDR Events vorhanden — deine Sensoren sind aktiv!</td></tr>';
        }
        echo '</tbody></table></div></div>';

        UiHelper::render_footer();
    }
}
