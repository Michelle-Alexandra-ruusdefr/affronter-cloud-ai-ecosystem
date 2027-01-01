<?php

namespace AffronterXDR\Admin;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\Firewall\WafEngine;

defined('ABSPATH') || exit;

/**
 * WAF Control, IP/CIDR Blocklist & Allowlist Manager + Microsoft Defender-style Advanced Hunting & CSV/JSON Export.
 */
final class FirewallHuntingPage
{
    public function __construct()
    {
        add_action('admin_menu', array($this, 'register_page'));
        add_action('admin_post_afxdr_add_ip_rule', array($this, 'handle_add_rule'));
        add_action('admin_post_afxdr_remove_ip_rule', array($this, 'handle_remove_rule'));
        add_action('admin_post_afxdr_export_hunting', array($this, 'handle_export'));
    }

    public function register_page()
    {
        add_submenu_page(
            'afxdr-dashboard',
            'WAF, Blocklist & Advanced Hunting',
            '🔥 WAF & Hunting',
            'manage_options',
            'afxdr-firewall',
            array($this, 'render')
        );
    }

    public function handle_add_rule()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_add_ip_rule');

        $ip     = trim(sanitize_text_field(wp_unslash($_POST['ip_or_cidr'] ?? '')));
        $type   = sanitize_key($_POST['list_type'] ?? 'block');
        $reason = sanitize_text_field(wp_unslash($_POST['reason'] ?? 'Manual Firewall Rule'));
        $hours  = max(0, intval($_POST['hours'] ?? 0));

        if ($ip !== '') {
            WafEngine::add_rule($ip, $type, $reason, 'manual', $hours);
        }
        wp_safe_redirect(admin_url('admin.php?page=afxdr-firewall&rule_added=1'));
        exit;
    }

    public function handle_remove_rule()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_remove_ip_rule');
        WafEngine::remove_rule(absint($_POST['rule_id'] ?? 0));
        wp_safe_redirect(admin_url('admin.php?page=afxdr-firewall&rule_removed=1'));
        exit;
    }

    public function handle_export()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_export_hunting');

        $format = sanitize_key($_POST['format'] ?? 'csv');
        $rows   = $this->query_hunting_events($_POST, 1000);

        nocache_headers();
        if ($format === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="affronter-xdr-hunting-' . gmdate('Y-m-d-His') . '.json"');
            echo wp_json_encode(array(
                'source'   => 'Affronter XDR Security Suite v' . AFXDR_VERSION,
                'site'     => home_url('/'),
                'exported' => gmdate('c'),
                'count'    => count($rows),
                'events'   => $rows,
            ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="affronter-xdr-hunting-' . gmdate('Y-m-d-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, array('id', 'created_at', 'severity', 'event_type', 'mitre_id', 'ip_address', 'username', 'request_uri', 'message'));
        foreach ($rows as $r) {
            fputcsv($out, array(
                $r['id'], $r['created_at'], $r['severity'], $r['event_type'], $r['mitre_id'] ?? '',
                $r['ip_address'] ?? '', $r['username'] ?? '', $r['request_uri'] ?? '', $r['message'] ?? '',
            ));
        }
        fclose($out);
        exit;
    }

    private function query_hunting_events($src, $limit = 150)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'afxdr_events';
        if (!IpHelper::table_exists($table)) {
            return array();
        }

        $where  = array('1=1');
        $params = array();

        $sev   = sanitize_key($src['h_sev'] ?? '');
        $mitre = sanitize_text_field(wp_unslash($src['h_mitre'] ?? ''));
        $ip    = sanitize_text_field(wp_unslash($src['h_ip'] ?? ''));
        $q     = sanitize_text_field(wp_unslash($src['h_q'] ?? ''));
        $days  = max(1, min(365, intval($src['h_days'] ?? 7)));

        $where[]  = 'created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)';
        $params[] = $days;

        if (in_array($sev, array('critical', 'high', 'medium', 'low'), true)) {
            $where[]  = 'severity = %s';
            $params[] = $sev;
        }
        if ($mitre !== '') {
            $where[]  = 'mitre_id LIKE %s';
            $params[] = '%' . $wpdb->esc_like($mitre) . '%';
        }
        if ($ip !== '') {
            $where[]  = 'ip_address LIKE %s';
            $params[] = '%' . $wpdb->esc_like($ip) . '%';
        }
        if ($q !== '') {
            $like     = '%' . $wpdb->esc_like($q) . '%';
            $where[]  = '(event_type LIKE %s OR username LIKE %s OR message LIKE %s OR request_uri LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $params[] = (int) $limit;
        $sql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT %d';
        return $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A) ?: array();
    }

    public function render()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        global $wpdb;
        $bl_t  = $wpdb->prefix . 'afxdr_blocklist';
        $rules = IpHelper::table_exists($bl_t) ? $wpdb->get_results("SELECT * FROM {$bl_t} ORDER BY id DESC LIMIT 150", ARRAY_A) : array();
        $hits  = $this->query_hunting_events($_GET, 150);

        UiHelper::render_header('afxdr-firewall', 'Real-Time WAF, IP/CIDR Firewall Blocklist & Microsoft Defender-Style Advanced Hunting', false);

        if (!empty($_GET['rule_added'])) {
            echo '<div class="afxdr-notice-ok">✅ Firewall-Regel (IP/CIDR) sofort aktiviert!</div>';
        }
        if (!empty($_GET['rule_removed'])) {
            echo '<div class="afxdr-notice-ok">✅ Firewall-Regel entfernt.</div>';
        }

        // WAF Active Signatures Magiccards
        echo '<div class="afxdr-grid-4">';
        echo '<div class="afxdr-magiccard is-mars"><div class="afxdr-kpi-lbl">WAF · SQL Injection (T1190)</div><div class="afxdr-kpi-val" style="font-size:18px;">🟢 Aktiv · 48h Auto-Ban</div><div class="afxdr-kpi-sub">UNION SELECT, SLEEP(), INFORMATION_SCHEMA</div></div>';
        echo '<div class="afxdr-magiccard is-ochre"><div class="afxdr-kpi-lbl">WAF · XSS &amp; RCE (T1059)</div><div class="afxdr-kpi-val" style="font-size:18px;">🟢 Aktiv · 72h Auto-Ban</div><div class="afxdr-kpi-sub">&lt;script&gt;, php://input, base64_decode, eval()</div></div>';
        echo '<div class="afxdr-magiccard is-cyan"><div class="afxdr-kpi-lbl">WAF · LFI &amp; Secret Probes (T1083)</div><div class="afxdr-kpi-val" style="font-size:18px;">🟢 Aktiv · HTTP 403</div><div class="afxdr-kpi-sub">.env, /.git/, wp-config.php, ../, xmlrpc.php</div></div>';
        echo '<div class="afxdr-magiccard is-green"><div class="afxdr-kpi-lbl">WAF · Scanner Shield (T1595)</div><div class="afxdr-kpi-val" style="font-size:18px;">🟢 Aktiv · 24h Auto-Ban</div><div class="afxdr-kpi-sub">sqlmap, nikto, wpscan, nuclei, hydra, masscan</div></div>';
        echo '</div>';

        // Manual IP / CIDR Firewall Blocklist Manager
        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>🔥 Firewall IP/CIDR Blocklist &amp; Allowlist (' . count($rules) . ' Regeln)</h2></div>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin-bottom:16px;">';
        wp_nonce_field('afxdr_add_ip_rule');
        echo '<input type="hidden" name="action" value="afxdr_add_ip_rule">';
        echo '<div class="afxdr-form-grid">';
        echo '<div class="afxdr-field"><label>IP-Adresse oder IPv4/CIDR-Bereich</label><input type="text" name="ip_or_cidr" placeholder="z. B. 198.51.100.42 oder 198.51.100.0/24" required></div>';
        echo '<div class="afxdr-field"><label>Regeltyp</label><select name="list_type"><option value="block">🚫 Blocklist (HTTP 403)</option><option value="allow">✅ Allowlist (Niemals sperren)</option></select></div>';
        echo '<div class="afxdr-field"><label>Dauer (Stunden · 0 = dauerhaft)</label><input type="number" name="hours" min="0" max="8760" value="0"></div>';
        echo '<div class="afxdr-field"><label>Grund / Notiz</label><input type="text" name="reason" placeholder="Brute-Force Angreifer"></div>';
        echo '</div><p style="margin:12px 0 0;"><button type="submit" class="afxdr-btn afxdr-btn-mars">+ Regel sofort aktivieren</button></p></form>';

        echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · IP / CIDR</th><th>B · Typ</th><th>C · Quelle</th><th>D · Grund</th><th>E · Ablauf (UTC)</th><th>F · Blocks</th><th>G · Entfernen</th></tr></thead><tbody>';
        if (!empty($rules)) {
            foreach ($rules as $i => $r) {
                echo '<tr><th class="rn">' . intval($i + 1) . '</th>';
                echo '<td><code>' . esc_html($r['ip_or_cidr']) . '</code></td>';
                echo '<td>' . ($r['list_type'] === 'allow' ? '<span class="afxdr-chip afxdr-chip-ok">ALLOW</span>' : '<span class="afxdr-chip afxdr-chip-critical">BLOCK</span>') . '</td>';
                echo '<td><span class="afxdr-chip afxdr-chip-navy">' . esc_html($r['source']) . '</span></td>';
                echo '<td>' . esc_html($r['reason']) . '</td>';
                echo '<td>' . ($r['expires_at'] ? esc_html($r['expires_at']) : '<strong>Permanent</strong>') . '</td>';
                echo '<td><strong>' . intval($r['hits']) . '</strong></td>';
                echo '<td><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:0;">';
                wp_nonce_field('afxdr_remove_ip_rule');
                echo '<input type="hidden" name="action" value="afxdr_remove_ip_rule"><input type="hidden" name="rule_id" value="' . intval($r['id']) . '">';
                echo '<button type="submit" class="afxdr-btn afxdr-btn-ghost afxdr-btn-sm">✕ Entfernen</button></form></td></tr>';
            }
        } else {
            echo '<tr><td colspan="8">Noch keine manuellen oder automatischen Firewall-Regeln eingetragen.</td></tr>';
        }
        echo '</tbody></table></div></div>';

        // Advanced Hunting (KQL-Style Filter + CSV / JSON Evidence Export)
        $h_sev   = sanitize_key($_GET['h_sev'] ?? '');
        $h_mitre = sanitize_text_field(wp_unslash($_GET['h_mitre'] ?? ''));
        $h_ip    = sanitize_text_field(wp_unslash($_GET['h_ip'] ?? ''));
        $h_q     = sanitize_text_field(wp_unslash($_GET['h_q'] ?? ''));
        $h_days  = max(1, min(365, intval($_GET['h_days'] ?? 7)));

        echo '<div class="afxdr-panel" id="hunting">';
        echo '<div class="afxdr-panel-head"><h2>🔎 Advanced Hunting Console (' . count($hits) . ' Treffer)</h2>';
        echo '<div style="display:flex;gap:8px;flex-wrap:wrap;">';
        foreach (array('csv' => '⬇ CSV Export', 'json' => '⬇ JSON Evidence Export') as $fmt => $lbl) {
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:0;">';
            wp_nonce_field('afxdr_export_hunting');
            echo '<input type="hidden" name="action" value="afxdr_export_hunting"><input type="hidden" name="format" value="' . esc_attr($fmt) . '">';
            echo '<input type="hidden" name="h_sev" value="' . esc_attr($h_sev) . '"><input type="hidden" name="h_mitre" value="' . esc_attr($h_mitre) . '"><input type="hidden" name="h_ip" value="' . esc_attr($h_ip) . '"><input type="hidden" name="h_q" value="' . esc_attr($h_q) . '"><input type="hidden" name="h_days" value="' . intval($h_days) . '">';
            echo '<button type="submit" class="afxdr-btn afxdr-btn-ochre afxdr-btn-sm">' . esc_html($lbl) . '</button></form>';
        }
        echo '</div></div>';

        echo '<form method="get" action="' . esc_url(admin_url('admin.php')) . '" style="margin-bottom:14px;">';
        echo '<input type="hidden" name="page" value="afxdr-firewall">';
        echo '<div class="afxdr-form-grid">';
        echo '<div class="afxdr-field"><label>Volltext (Event, User, URI, Nachricht)</label><input type="text" name="h_q" value="' . esc_attr($h_q) . '" placeholder="z. B. ghost_user, admin, xmlrpc"></div>';
        echo '<div class="afxdr-field"><label>IP-Adresse</label><input type="text" name="h_ip" value="' . esc_attr($h_ip) . '" placeholder="IP-Filter"></div>';
        echo '<div class="afxdr-field"><label>MITRE ID</label><input type="text" name="h_mitre" value="' . esc_attr($h_mitre) . '" placeholder="z. B. T1110, T1190"></div>';
        echo '<div class="afxdr-field"><label>Severity</label><select name="h_sev"><option value="">Alle</option><option value="critical" ' . selected($h_sev, 'critical', false) . '>Critical</option><option value="high" ' . selected($h_sev, 'high', false) . '>High</option><option value="medium" ' . selected($h_sev, 'medium', false) . '>Medium</option><option value="low" ' . selected($h_sev, 'low', false) . '>Low</option></select></div>';
        echo '<div class="afxdr-field"><label>Zeitraum (Tage)</label><input type="number" name="h_days" min="1" max="365" value="' . intval($h_days) . '"></div>';
        echo '</div><p style="margin:10px 0 0;"><button type="submit" class="afxdr-btn afxdr-btn-navy afxdr-btn-sm">🔎 Hunting-Abfrage ausführen</button></p></form>';

        echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · Zeit</th><th>B · Sev</th><th>C · Event</th><th>D · MITRE</th><th>E · IP</th><th>F · User</th><th>G · Nachricht</th></tr></thead><tbody>';
        if (!empty($hits)) {
            foreach ($hits as $i => $ev) {
                echo '<tr><th class="rn">' . intval($i + 1) . '</th><td>' . esc_html($ev['created_at']) . '</td><td>' . UiHelper::severity_chip($ev['severity']) . '</td><td><code>' . esc_html($ev['event_type']) . '</code></td><td>' . UiHelper::mitre_chip($ev['mitre_id'] ?? '') . '</td><td><code>' . esc_html($ev['ip_address'] ?: '—') . '</code></td><td>' . esc_html($ev['username'] ?: '—') . '</td><td>' . esc_html($ev['message']) . '</td></tr>';
            }
        } else {
            echo '<tr><td colspan="8">Keine Events passen zur aktuellen Hunting-Abfrage.</td></tr>';
        }
        echo '</tbody></table></div></div>';

        UiHelper::render_footer();
    }
}
