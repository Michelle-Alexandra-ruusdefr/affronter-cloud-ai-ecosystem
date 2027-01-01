<?php

namespace AffronterXDR\Admin;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\SecurityScore\SecurityScoreEngine;

defined('ABSPATH') || exit;

/**
 * Threat Analytics, Identity Intelligence & Exposure Management (afxdr-threat-analytics).
 */
final class ThreatAnalyticsPage
{
    public function __construct()
    {
        add_action('admin_menu', array($this, 'register_page'));
    }

    public function register_page()
    {
        add_submenu_page(
            'afxdr-dashboard',
            'Threat Analytics & Exposure',
            '📊 Threat Analytics',
            'manage_options',
            'afxdr-threat-analytics',
            array($this, 'render')
        );
    }

    public function render()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        global $wpdb;
        $events_t  = $wpdb->prefix . 'afxdr_events';
        $traffic_t = $wpdb->prefix . 'afxdr_traffic';

        $score_data = SecurityScoreEngine::calculate();

        $mitre_rows = IpHelper::table_exists($events_t) ? $wpdb->get_results(
            "SELECT mitre_id, COUNT(*) AS cnt FROM {$events_t}
             WHERE mitre_id IS NOT NULL AND mitre_id <> '' AND severity IN ('medium','high','critical')
             GROUP BY mitre_id ORDER BY cnt DESC LIMIT 12",
            ARRAY_A
        ) : array();

        $human_cnt  = IpHelper::table_exists($traffic_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$traffic_t} WHERE visitor_type = 'human'") : 0;
        $sbot_cnt   = IpHelper::table_exists($traffic_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$traffic_t} WHERE visitor_type = 'search_bot'") : 0;
        $bot_cnt    = IpHelper::table_exists($traffic_t) ? (int) $wpdb->get_var("SELECT COUNT(*) FROM {$traffic_t} WHERE visitor_type = 'bot'") : 0;

        $sev_counts = array('critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0);
        if (IpHelper::table_exists($events_t)) {
            $rows = $wpdb->get_results("SELECT severity, COUNT(*) AS cnt FROM {$events_t} GROUP BY severity", ARRAY_A);
            if (is_array($rows)) {
                foreach ($rows as $r) {
                    if (isset($sev_counts[$r['severity']])) {
                        $sev_counts[$r['severity']] = (int) $r['cnt'];
                    }
                }
            }
        }

        UiHelper::render_header('afxdr-threat-analytics', 'Threat Analytics, MITRE ATT&CK Heatmap, Exposure Management & Traffic Intelligence', false);

        // Severity Breakdown Magiccards
        echo '<div class="afxdr-grid-4">';
        echo '<div class="afxdr-magiccard is-mars"><div class="afxdr-kpi-lbl">Critical Alerts</div><div class="afxdr-kpi-val" style="color:#C1272D;">' . intval($sev_counts['critical']) . '</div><div class="afxdr-kpi-sub">Ghost-Traps, SQLi, RCE, Password Spray</div></div>';
        echo '<div class="afxdr-magiccard is-ochre"><div class="afxdr-kpi-lbl">High Alerts</div><div class="afxdr-kpi-val" style="color:#D97706;">' . intval($sev_counts['high']) . '</div><div class="afxdr-kpi-sub">Lockouts, XSS, LFI, XML-RPC, FIM</div></div>';
        echo '<div class="afxdr-magiccard is-cyan"><div class="afxdr-kpi-lbl">Medium Alerts</div><div class="afxdr-kpi-val" style="color:#0284C7;">' . intval($sev_counts['medium']) . '</div><div class="afxdr-kpi-sub">Einzelne fehlgeschlagene Logins &amp; Enum</div></div>';
        echo '<div class="afxdr-magiccard is-green"><div class="afxdr-kpi-lbl">Low / Info</div><div class="afxdr-kpi-val" style="color:#16A34A;">' . intval($sev_counts['low']) . '</div><div class="afxdr-kpi-sub">Erfolgreiche Logins &amp; saubere Scans</div></div>';
        echo '</div>';

        // MITRE ATT&CK Heatmap Pills
        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>🎯 MITRE ATT&amp;CK Enterprise Heatmap (Erkannte Angriffstechniken)</h2></div>';
        if (!empty($mitre_rows)) {
            echo '<div style="display:flex;flex-wrap:wrap;gap:10px;">';
            foreach ($mitre_rows as $mr) {
                echo '<div class="afxdr-magiccard is-mars" style="min-width:170px;padding:12px 14px;">';
                echo '<div>' . UiHelper::mitre_chip($mr['mitre_id']) . '</div>';
                echo '<div style="font-size:24px;font-weight:800;margin-top:6px;">' . intval($mr['cnt']) . '</div>';
                echo '<div style="font-size:11px;color:#64748B;">erfasste Signale</div></div>';
            }
            echo '</div>';
        } else {
            echo '<p>Aktuell keine MITRE ATT&amp;CK Bedrohungssignale im Speicher.</p>';
        }
        echo '</div>';

        // Exposure Management: All 12 Security Controls Matrix
        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>🛡️ Exposure Management &amp; Attack Surface Controls (' . intval($score_data['score']) . ' / 100)</h2><a class="afxdr-btn afxdr-btn-mars afxdr-btn-sm" href="' . esc_url(admin_url('admin.php?page=afxdr-hardening')) . '">Hardening öffnen →</a></div>';
        echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · Säule</th><th>B · Sicherheitskontrolle</th><th>C · Punkte</th><th>D · Status</th><th>E · Hinweis</th></tr></thead><tbody>';
        foreach ($score_data['controls'] as $i => $ctrl) {
            echo '<tr><th class="rn">' . intval($i + 1) . '</th>';
            echo '<td><span class="afxdr-chip afxdr-chip-navy">' . esc_html($ctrl['pillar']) . '</span></td>';
            echo '<td><strong>' . esc_html($ctrl['label']) . '</strong></td>';
            echo '<td>' . intval($ctrl['points']) . ' Pkt.</td>';
            echo '<td>' . ($ctrl['passed'] ? '<span class="afxdr-chip afxdr-chip-ok">✅ Geschützt</span>' : '<span class="afxdr-chip afxdr-chip-critical">⚠ Offen</span>') . '</td>';
            echo '<td>' . esc_html($ctrl['hint']) . '</td></tr>';
        }
        echo '</tbody></table></div></div>';

        // Traffic Classification Magiccards
        echo '<div class="afxdr-grid-3">';
        echo '<div class="afxdr-magiccard is-green"><div class="afxdr-kpi-lbl">👤 Menschliche Besucher (Humans)</div><div class="afxdr-kpi-val" style="color:#16A34A;">' . esc_html(number_format_i18n($human_cnt)) . '</div><div class="afxdr-kpi-sub">Reguläre Browser-Zugriffe auf Frontend-Seiten</div></div>';
        echo '<div class="afxdr-magiccard is-cyan"><div class="afxdr-kpi-lbl">🔎 Such- &amp; KI-Crawler (Search/AI Bots)</div><div class="afxdr-kpi-val" style="color:#0284C7;">' . esc_html(number_format_i18n($sbot_cnt)) . '</div><div class="afxdr-kpi-sub">Googlebot, Bingbot, GPTBot, ClaudeBot, PerplexityBot</div></div>';
        echo '<div class="afxdr-magiccard is-mars"><div class="afxdr-kpi-lbl">🤖 Automatisierte Bots &amp; Scanner</div><div class="afxdr-kpi-val" style="color:#C1272D;">' . esc_html(number_format_i18n($bot_cnt)) . '</div><div class="afxdr-kpi-sub">Scraper, Skripte, curl/python-Clients &amp; Scanner</div></div>';
        echo '</div>';

        UiHelper::render_footer();
    }
}
