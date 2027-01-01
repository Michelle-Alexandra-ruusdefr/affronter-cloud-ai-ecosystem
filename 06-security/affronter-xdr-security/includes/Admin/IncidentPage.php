<?php

namespace AffronterXDR\Admin;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\Firewall\WafEngine;
use AffronterXDR\Incidents\IncidentEngine;

defined('ABSPATH') || exit;

/**
 * Microsoft Defender XDR Incident Center with MITRE ATT&CK Mapping & 1-Click Containment (afxdr-incidents).
 */
final class IncidentPage
{
    public function __construct()
    {
        add_action('admin_menu', array($this, 'register_page'));
        add_action('admin_post_afxdr_incident_action', array($this, 'handle_action'));
    }

    public function register_page()
    {
        add_submenu_page(
            'afxdr-dashboard',
            'XDR Incident Center (MITRE)',
            '🚨 Incidents',
            'manage_options',
            'afxdr-incidents',
            array($this, 'render')
        );
    }

    public function handle_action()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_incident_action');

        $act = sanitize_key($_POST['inc_action'] ?? '');
        $id  = absint($_POST['incident_id'] ?? 0);
        $ip  = sanitize_text_field(wp_unslash($_POST['ip_address'] ?? ''));

        if ($act === 'scan') {
            IncidentEngine::run_now();
        } elseif ($act === 'contain' && $id > 0) {
            if ($ip !== '') {
                WafEngine::add_rule($ip, 'block', 'Contained via XDR Incident #' . $id, 'manual', 0);
            }
            IncidentEngine::set_status($id, 'mitigated');
        } elseif (in_array($act, array('open', 'investigating', 'mitigated', 'resolved'), true) && $id > 0) {
            IncidentEngine::set_status($id, $act);
        }

        wp_safe_redirect(admin_url('admin.php?page=afxdr-incidents&done=1'));
        exit;
    }

    public function render()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        global $wpdb;
        $table  = $wpdb->prefix . 'afxdr_incidents';
        $filter = sanitize_key($_GET['status_filter'] ?? 'all');

        $open_cnt      = IpHelper::table_exists($table) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status IN ('open','investigating')") : 0;
        $crit_cnt      = IpHelper::table_exists($table) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE severity = 'critical' AND status <> 'resolved'") : 0;
        $disrupted_cnt = IpHelper::table_exists($table) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE auto_disrupted = 1") : 0;
        $resolved_cnt  = IpHelper::table_exists($table) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status IN ('mitigated','resolved')") : 0;

        $where = '';
        if (in_array($filter, array('open', 'investigating', 'mitigated', 'resolved'), true)) {
            $where = $wpdb->prepare(' WHERE status = %s ', $filter);
        } elseif ($filter === 'critical') {
            $where = " WHERE severity = 'critical' ";
        }

        $incidents = IpHelper::table_exists($table) ? $wpdb->get_results("SELECT * FROM {$table} {$where} ORDER BY updated_at DESC, id DESC LIMIT 150", ARRAY_A) : array();

        UiHelper::render_header('afxdr-incidents', 'XDR Incident Queue — Korrelierte Bedrohungen mit MITRE ATT&CK Taktiken & 1-Klick Containment', false);

        if (!empty($_GET['done'])) {
            echo '<div class="afxdr-notice-ok">✅ Incident-Aktion erfolgreich ausgeführt.</div>';
        }

        echo '<div class="afxdr-grid-4">';
        echo '<div class="afxdr-magiccard is-mars"><div class="afxdr-kpi-lbl">Offene Incidents</div><div class="afxdr-kpi-val" style="color:#C1272D;">' . intval($open_cnt) . '</div><div class="afxdr-kpi-sub">Prüfung oder Containment empfohlen</div></div>';
        echo '<div class="afxdr-magiccard is-ochre"><div class="afxdr-kpi-lbl">Aktive Critical Incidents</div><div class="afxdr-kpi-val" style="color:#D97706;">' . intval($crit_cnt) . '</div><div class="afxdr-kpi-sub">Höchste Priorität</div></div>';
        echo '<div class="afxdr-magiccard is-cyan"><div class="afxdr-kpi-lbl">⚡ Auto-Disrupted</div><div class="afxdr-kpi-val" style="color:#0284C7;">' . intval($disrupted_cnt) . '</div><div class="afxdr-kpi-sub">Automatisch durch XDR gestoppt</div></div>';
        echo '<div class="afxdr-magiccard is-green"><div class="afxdr-kpi-lbl">Mitigated / Resolved</div><div class="afxdr-kpi-val" style="color:#16A34A;">' . intval($resolved_cnt) . '</div><div class="afxdr-kpi-sub">Erfolgreich eingedämmt</div></div>';
        echo '</div>';

        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>🚨 Korrelierte Security Incidents (' . count($incidents) . ')</h2>';
        echo '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">';
        foreach (array('all' => 'Alle', 'open' => 'Open', 'critical' => 'Critical', 'mitigated' => 'Mitigated', 'resolved' => 'Resolved') as $fk => $fl) {
            $cls = ($filter === $fk) ? 'afxdr-btn afxdr-btn-mars afxdr-btn-sm' : 'afxdr-btn afxdr-btn-ghost afxdr-btn-sm';
            echo '<a class="' . esc_attr($cls) . '" href="' . esc_url(admin_url('admin.php?page=afxdr-incidents&status_filter=' . $fk)) . '">' . esc_html($fl) . '</a>';
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:0;">';
        wp_nonce_field('afxdr_incident_action');
        echo '<input type="hidden" name="action" value="afxdr_incident_action"><input type="hidden" name="inc_action" value="scan">';
        echo '<button type="submit" class="afxdr-btn afxdr-btn-navy afxdr-btn-sm">🔄 Jetzt korrelieren</button></form>';
        echo '</div></div>';

        echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · Severity</th><th>B · Titel &amp; Zusammenfassung</th><th>C · MITRE ATT&amp;CK</th><th>D · IP / User</th><th>E · Hits</th><th>F · Status</th><th>G · Containment</th></tr></thead><tbody>';
        if (!empty($incidents)) {
            foreach ($incidents as $inc) {
                echo '<tr><th class="rn">' . intval($inc['id']) . '</th>';
                echo '<td>' . UiHelper::severity_chip($inc['severity']) . (!empty($inc['auto_disrupted']) ? '<div style="margin-top:4px;"><span class="afxdr-chip afxdr-chip-low">⚡ Auto</span></div>' : '') . '</td>';
                echo '<td><strong>' . esc_html($inc['title']) . '</strong><div style="font-size:11.5px;color:#475569;margin-top:2px;">' . esc_html($inc['summary']) . '</div></td>';
                echo '<td>' . UiHelper::mitre_chip($inc['mitre_technique'] ?? '') . '<div style="font-size:11px;color:#64748B;margin-top:2px;">' . esc_html($inc['mitre_tactic'] ?? '') . '</div></td>';
                echo '<td><code>' . esc_html($inc['ip_address'] ?: '—') . '</code><div style="font-size:11.5px;">' . esc_html($inc['username'] ?: '—') . '</div></td>';
                echo '<td><strong>' . intval($inc['attack_count'] ?? 1) . '×</strong></td>';
                echo '<td><span class="afxdr-chip ' . ($inc['status'] === 'resolved' || $inc['status'] === 'mitigated' ? 'afxdr-chip-ok' : 'afxdr-chip-high') . '">' . esc_html(strtoupper($inc['status'])) . '</span></td>';
                echo '<td style="white-space:nowrap;">';
                if (!empty($inc['ip_address']) && !IpHelper::is_whitelisted($inc['ip_address'])) {
                    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline;margin-right:4px;">';
                    wp_nonce_field('afxdr_incident_action');
                    echo '<input type="hidden" name="action" value="afxdr_incident_action"><input type="hidden" name="inc_action" value="contain"><input type="hidden" name="incident_id" value="' . intval($inc['id']) . '"><input type="hidden" name="ip_address" value="' . esc_attr($inc['ip_address']) . '">';
                    echo '<button type="submit" class="afxdr-btn afxdr-btn-mars afxdr-btn-sm">🚫 Contain &amp; Ban</button></form>';
                }
                if ($inc['status'] !== 'resolved') {
                    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline;">';
                    wp_nonce_field('afxdr_incident_action');
                    echo '<input type="hidden" name="action" value="afxdr_incident_action"><input type="hidden" name="inc_action" value="resolved"><input type="hidden" name="incident_id" value="' . intval($inc['id']) . '">';
                    echo '<button type="submit" class="afxdr-btn afxdr-btn-green afxdr-btn-sm">✓ Resolve</button></form>';
                }
                echo '</td></tr>';
            }
        } else {
            echo '<tr><td colspan="8">Keine Incidents für diesen Filter vorhanden.</td></tr>';
        }
        echo '</tbody></table></div></div>';

        UiHelper::render_footer();
    }
}
