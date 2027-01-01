<?php

namespace AffronterXDR\Admin;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\Firewall\WafEngine;
use AffronterXDR\LoginProtection\LoginShield;

defined('ABSPATH') || exit;

/**
 * Login Shield, Brute-Force Protection, Ghost-User Instant Trap & Active Admin Session Kill-Switch (afxdr-login-shield).
 */
final class LoginShieldPage
{
    public function __construct()
    {
        add_action('admin_menu', array($this, 'register_page'));
        add_action('admin_post_afxdr_save_login_shield', array($this, 'handle_save'));
        add_action('admin_post_afxdr_whitelist_my_ip', array($this, 'handle_whitelist_my_ip'));
        add_action('admin_post_afxdr_unlock_ip', array($this, 'handle_unlock_ip'));
        add_action('admin_post_afxdr_kill_sessions', array($this, 'handle_kill_sessions'));
    }

    public function register_page()
    {
        add_submenu_page(
            'afxdr-dashboard',
            'Login Shield & Brute-Force Defense',
            '🔐 Login Shield',
            'manage_options',
            'afxdr-login-shield',
            array($this, 'render')
        );
    }

    public function handle_save()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_save_login_shield');

        update_option('afxdr_login_max_attempts', max(1, min(20, intval($_POST['afxdr_login_max_attempts'] ?? 3))));
        update_option('afxdr_login_lockout_minutes', max(5, min(1440, intval($_POST['afxdr_login_lockout_minutes'] ?? 30))));
        update_option('afxdr_unknown_user_ban_hours', max(1, min(720, intval($_POST['afxdr_unknown_user_ban_hours'] ?? 24))));
        update_option('afxdr_instant_ban_unknown_user', !empty($_POST['afxdr_instant_ban_unknown_user']) ? '1' : '0');
        update_option('afxdr_login_honeypot', !empty($_POST['afxdr_login_honeypot']) ? '1' : '0');
        update_option('afxdr_auto_attack_disruption', !empty($_POST['afxdr_auto_attack_disruption']) ? '1' : '0');
        update_option('afxdr_trust_cloudflare', !empty($_POST['afxdr_trust_cloudflare']) ? '1' : '0');
        update_option('afxdr_honeypot_usernames', sanitize_textarea_field(wp_unslash($_POST['afxdr_honeypot_usernames'] ?? '')));
        update_option('afxdr_login_ip_whitelist', sanitize_textarea_field(wp_unslash($_POST['afxdr_login_ip_whitelist'] ?? '')));

        wp_safe_redirect(admin_url('admin.php?page=afxdr-login-shield&saved=1'));
        exit;
    }

    public function handle_whitelist_my_ip()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_whitelist_my_ip');
        $ip  = IpHelper::get_client_ip();
        $cur = trim((string) get_option('afxdr_login_ip_whitelist', ''));
        $lines = $cur !== '' ? array_map('trim', preg_split('/\r\n|\r|\n/', $cur)) : array();
        if (!in_array($ip, $lines, true)) {
            $lines[] = $ip;
            update_option('afxdr_login_ip_whitelist', implode("\n", $lines));
        }
        wp_safe_redirect(admin_url('admin.php?page=afxdr-login-shield&whitelisted=1'));
        exit;
    }

    public function handle_unlock_ip()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_unlock_ip');
        global $wpdb;
        $ip = sanitize_text_field(wp_unslash($_POST['ip_address'] ?? ''));
        $mode = sanitize_key($_POST['mode'] ?? 'unlock');
        if ($ip !== '') {
            if ($mode === 'ban') {
                WafEngine::add_rule($ip, 'block', 'Escalated from Login Shield to permanent ban', 'manual', 0);
            } else {
                $wpdb->delete($wpdb->prefix . 'afxdr_login_lockouts', array('ip_address' => $ip), array('%s'));
                $wpdb->delete($wpdb->prefix . 'afxdr_blocklist', array('ip_or_cidr' => $ip, 'list_type' => 'block'), array('%s', '%s'));
            }
        }
        wp_safe_redirect(admin_url('admin.php?page=afxdr-login-shield&updated_ip=1'));
        exit;
    }

    public function handle_kill_sessions()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_kill_sessions');
        $n = LoginShield::terminate_other_admin_sessions();
        wp_safe_redirect(admin_url('admin.php?page=afxdr-login-shield&killed=' . intval($n)));
        exit;
    }

    public function render()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        global $wpdb;
        $lockouts_t = $wpdb->prefix . 'afxdr_login_lockouts';
        $lockouts   = IpHelper::table_exists($lockouts_t) ? $wpdb->get_results("SELECT * FROM {$lockouts_t} ORDER BY last_attempt DESC LIMIT 100", ARRAY_A) : array();
        $my_ip      = IpHelper::get_client_ip();

        UiHelper::render_header('afxdr-login-shield', 'Brute-Force Terminator, Ghost-User Instant Trap, Password-Spray Attack Disruption & Admin Session Kill-Switch', false);

        if (!empty($_GET['saved'])) {
            echo '<div class="afxdr-notice-ok">✅ Login Shield &amp; Brute-Force-Regeln erfolgreich gespeichert!</div>';
        }
        if (!empty($_GET['whitelisted'])) {
            echo '<div class="afxdr-notice-ok">✅ Deine aktuelle IP (<code>' . esc_html($my_ip) . '</code>) wurde sicher zur Admin-Allowlist hinzugefügt!</div>';
        }
        if (!empty($_GET['updated_ip'])) {
            echo '<div class="afxdr-notice-ok">✅ IP-Sperrstatus aktualisiert.</div>';
        }
        if (isset($_GET['killed'])) {
            echo '<div class="afxdr-notice-ok">⚡ Emergency Kill-Switch ausgeführt: ' . intval($_GET['killed']) . ' andere Admin-Session(s) sofort beendet!</div>';
        }

        // Settings Form
        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>🔐 Brute-Force &amp; Identity Defense Konfiguration</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:0;">';
        wp_nonce_field('afxdr_whitelist_my_ip');
        echo '<input type="hidden" name="action" value="afxdr_whitelist_my_ip">';
        echo '<button type="submit" class="afxdr-btn afxdr-btn-green afxdr-btn-sm">🛡️ Meine IP (' . esc_html($my_ip) . ') auf Allowlist setzen</button></form></div>';

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('afxdr_save_login_shield');
        echo '<input type="hidden" name="action" value="afxdr_save_login_shield">';

        echo '<div class="afxdr-form-grid" style="margin-bottom:14px;">';
        echo '<div class="afxdr-field"><label>Max. Fehlversuche (echte Konten) vor Sperre</label><input type="number" name="afxdr_login_max_attempts" min="1" max="20" value="' . intval(get_option('afxdr_login_max_attempts', 3)) . '"></div>';
        echo '<div class="afxdr-field"><label>Basis-Lockout-Dauer (Minuten, eskaliert bis 7 Tage)</label><input type="number" name="afxdr_login_lockout_minutes" min="5" max="1440" value="' . intval(get_option('afxdr_login_lockout_minutes', 30)) . '"></div>';
        echo '<div class="afxdr-field"><label>Ghost-User Sofort-Ban Dauer (Stunden)</label><input type="number" name="afxdr_unknown_user_ban_hours" min="1" max="720" value="' . intval(get_option('afxdr_unknown_user_ban_hours', 24)) . '"></div>';
        echo '</div>';

        echo '<div style="display:flex;flex-wrap:wrap;gap:18px;margin-bottom:16px;font-size:13px;">';
        echo '<label><input type="checkbox" name="afxdr_instant_ban_unknown_user" value="1" ' . checked(get_option('afxdr_instant_ban_unknown_user', '1'), '1', false) . '> <strong>👻 Ghost-User Instant Trap:</strong> Unbekannte / nicht-existierende Loginnamen SOFORT sperren</label>';
        echo '<label><input type="checkbox" name="afxdr_auto_attack_disruption" value="1" ' . checked(get_option('afxdr_auto_attack_disruption', '1'), '1', false) . '> <strong>⚡ Automatic Attack Disruption:</strong> Password-Spray (&ge; 3 Usernamen/IP) 72h blocken</label>';
        echo '<label><input type="checkbox" name="afxdr_login_honeypot" value="1" ' . checked(get_option('afxdr_login_honeypot', '1'), '1', false) . '> <strong>🍯 Login-Formular Honeypot:</strong> Unsichtbare Bot-Falle in wp-login.php</label>';
        echo '<label><input type="checkbox" name="afxdr_trust_cloudflare" value="1" ' . checked(get_option('afxdr_trust_cloudflare', '0'), '1', false) . '> <strong>☁️ Cloudflare CF-Connecting-IP vertrauen</strong> (nur aktivieren, wenn Seite hinter Cloudflare steht)</label>';
        echo '</div>';

        echo '<div class="afxdr-form-grid" style="margin-bottom:14px;">';
        echo '<div class="afxdr-field"><label>Honeypot-Blacklist Loginnamen (1 pro Zeile — sofortige Falle)</label><textarea name="afxdr_honeypot_usernames" rows="5">' . esc_textarea((string) get_option('afxdr_honeypot_usernames', '')) . '</textarea></div>';
        echo '<div class="afxdr-field"><label>Safe Admin IP Allowlist (1 IP oder IPv4/CIDR pro Zeile — niemals gesperrt)</label><textarea name="afxdr_login_ip_whitelist" rows="5" placeholder="z. B. 203.0.113.10">' . esc_textarea((string) get_option('afxdr_login_ip_whitelist', '')) . '</textarea></div>';
        echo '</div>';

        echo '<button type="submit" class="afxdr-btn afxdr-btn-mars">💾 Login Shield Einstellungen speichern</button>';
        echo '</form></div>';

        // Active Lockouts Table
        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>🔒 Aktuelle Login-Lockouts &amp; Brute-Force-Zähler (' . count($lockouts) . ')</h2></div>';
        echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · IP-Adresse</th><th>B · Letzter Loginname</th><th>C · Versuche</th><th>D · Grund</th><th>E · Gesperrt bis (UTC)</th><th>F · Aktion</th></tr></thead><tbody>';
        if (!empty($lockouts)) {
            foreach ($lockouts as $i => $row) {
                $active = !empty($row['locked_until']) && strtotime($row['locked_until'] . ' UTC') > time();
                echo '<tr><th class="rn">' . intval($i + 1) . '</th>';
                echo '<td><code>' . esc_html($row['ip_address']) . '</code></td>';
                echo '<td><code>' . esc_html($row['username'] ?: '—') . '</code></td>';
                echo '<td><strong>' . intval($row['failed_count']) . '</strong> (Stufe ' . intval($row['ban_level'] ?? 1) . ')</td>';
                echo '<td>' . esc_html($row['reason'] ?: 'Failed login') . '</td>';
                echo '<td>' . ($active ? '<span class="afxdr-chip afxdr-chip-critical">' . esc_html($row['locked_until']) . '</span>' : '<span class="afxdr-chip afxdr-chip-low">Abgelaufen</span>') . '</td>';
                echo '<td style="white-space:nowrap;">';
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline;margin-right:5px;">';
                wp_nonce_field('afxdr_unlock_ip');
                echo '<input type="hidden" name="action" value="afxdr_unlock_ip"><input type="hidden" name="ip_address" value="' . esc_attr($row['ip_address']) . '"><input type="hidden" name="mode" value="unlock">';
                echo '<button type="submit" class="afxdr-btn afxdr-btn-ghost afxdr-btn-sm">🔓 Entsperren</button></form>';
                echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline;">';
                wp_nonce_field('afxdr_unlock_ip');
                echo '<input type="hidden" name="action" value="afxdr_unlock_ip"><input type="hidden" name="ip_address" value="' . esc_attr($row['ip_address']) . '"><input type="hidden" name="mode" value="ban">';
                echo '<button type="submit" class="afxdr-btn afxdr-btn-mars afxdr-btn-sm">🚫 Permanent</button></form>';
                echo '</td></tr>';
            }
        } else {
            echo '<tr><td colspan="7">Aktuell keine Login-Lockouts eingetragen.</td></tr>';
        }
        echo '</tbody></table></div></div>';

        // Active Administrator Sessions + Emergency Kill-Switch
        $admins = get_users(array('role' => 'administrator'));
        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>🪪 Aktive Administrator-Sessions &amp; Identity Kill-Switch</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:0;" onsubmit="return confirm(\'Alle anderen Admin-Sessions auf allen Geräten sofort beenden? Deine aktuelle Sitzung bleibt aktiv.\');">';
        wp_nonce_field('afxdr_kill_sessions');
        echo '<input type="hidden" name="action" value="afxdr_kill_sessions">';
        echo '<button type="submit" class="afxdr-btn afxdr-btn-mars afxdr-btn-sm">⚡ Alle anderen Admin-Sessions sofort beenden</button></form></div>';

        echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · Admin-User</th><th>B · Aktive Sessions</th><th>C · Letzte Login-IP</th><th>D · Ablauf</th></tr></thead><tbody>';
        foreach ($admins as $idx => $adm) {
            $mgr  = \WP_Session_Tokens::get_instance($adm->ID);
            $sess = $mgr->get_all();
            $last = !empty($sess) ? end($sess) : array();
            echo '<tr><th class="rn">' . intval($idx + 1) . '</th>';
            echo '<td><strong>' . esc_html($adm->user_login) . '</strong>' . ($adm->user_login === 'admin' ? ' <span class="afxdr-chip afxdr-chip-critical">⚠ Standard-Name</span>' : '') . '</td>';
            echo '<td><span class="afxdr-chip afxdr-chip-navy">' . count($sess) . ' Session(s)</span></td>';
            echo '<td><code>' . esc_html($last['ip'] ?? '—') . '</code></td>';
            echo '<td>' . (!empty($last['expiration']) ? esc_html(gmdate('Y-m-d H:i', (int) $last['expiration']) . ' UTC') : '—') . '</td></tr>';
        }
        echo '</tbody></table></div></div>';

        UiHelper::render_footer();
    }
}
