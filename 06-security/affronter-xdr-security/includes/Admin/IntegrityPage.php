<?php

namespace AffronterXDR\Admin;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\Integrity\FileIntegrityMonitor;

defined('ABSPATH') || exit;

/**
 * File Integrity Monitoring (SHA-256 Baseline) & Uploads Webshell Radar (afxdr-integrity).
 * Fixes v1.0.0 broken <form> tag!
 */
final class IntegrityPage
{
    public function __construct()
    {
        add_action('admin_menu', array($this, 'register_page'));
        add_action('admin_post_afxdr_run_integrity_scan', array($this, 'run_scan'));
    }

    public function register_page()
    {
        add_submenu_page(
            'afxdr-dashboard',
            'File Integrity & Webshell Radar',
            '🧬 FIM & Webshell',
            'manage_options',
            'afxdr-integrity',
            array($this, 'render')
        );
    }

    public function run_scan()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_run_integrity_scan');
        FileIntegrityMonitor::run_now();
        wp_safe_redirect(admin_url('admin.php?page=afxdr-integrity&scan=completed'));
        exit;
    }

    public function render()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        global $wpdb;
        $table    = $wpdb->prefix . 'afxdr_integrity';
        $rows     = IpHelper::table_exists($table) ? $wpdb->get_results("SELECT * FROM {$table} ORDER BY status DESC, id DESC LIMIT 200", ARRAY_A) : array();
        $last_fim = get_option('afxdr_last_fim_scan', array());
        $shells   = is_array($last_fim) && !empty($last_fim['webshells']) ? $last_fim['webshells'] : array();

        UiHelper::render_header('afxdr-integrity', 'SHA-256 File Integrity Monitoring (FIM) & wp-content/uploads Webshell Heuristic Radar', false);

        if (isset($_GET['scan']) && $_GET['scan'] === 'completed') {
            echo '<div class="afxdr-notice-ok">✅ Vollständiger SHA-256 Integritäts- &amp; Uploads-Webshell-Scan abgeschlossen!</div>';
        }

        echo '<div class="afxdr-grid-4">';
        echo '<div class="afxdr-magiccard is-green"><div class="afxdr-kpi-lbl">Überwachte Dateien</div><div class="afxdr-kpi-val">' . count($rows) . '</div><div class="afxdr-kpi-sub">SHA-256 Hash-Baseline</div></div>';
        echo '<div class="afxdr-magiccard is-ochre"><div class="afxdr-kpi-lbl">Letzter Scan</div><div class="afxdr-kpi-val" style="font-size:17px;padding-top:6px;">' . esc_html($last_fim['time'] ?? 'Noch nie') . '</div><div class="afxdr-kpi-sub">Automatisch 2× täglich + manuell</div></div>';
        echo '<div class="afxdr-magiccard ' . (empty($shells) ? 'is-green' : 'is-mars') . '"><div class="afxdr-kpi-lbl">Verdächtige Uploads PHP</div><div class="afxdr-kpi-val">' . count($shells) . '</div><div class="afxdr-kpi-sub">Webshell-Heuristik in uploads/</div></div>';
        echo '<div class="afxdr-magiccard is-navy"><div class="afxdr-kpi-lbl">Sofort-Scan</div><div style="margin-top:8px;">';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:0;">';
        wp_nonce_field('afxdr_run_integrity_scan');
        echo '<input type="hidden" name="action" value="afxdr_run_integrity_scan">';
        echo '<button type="submit" class="afxdr-btn afxdr-btn-mars">🧬 FIM &amp; Webshell Scan starten</button></form></div></div>';
        echo '</div>';

        if (!empty($shells)) {
            echo '<div class="afxdr-panel" style="border-left:5px solid #C1272D;">';
            echo '<h2 style="color:#991B1B;margin-top:0;">🚨 Verdächtige PHP-Dateien in wp-content/uploads/ erkannt!</h2>';
            echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · Pfad</th><th>B · Erkennung</th><th>C · Größe</th></tr></thead><tbody>';
            foreach ($shells as $i => $sh) {
                echo '<tr><th class="rn">' . intval($i + 1) . '</th><td><code>' . esc_html($sh['path']) . '</code></td><td><span class="afxdr-chip afxdr-chip-critical">' . esc_html($sh['reason']) . '</span></td><td>' . esc_html(size_format((int) $sh['size'])) . '</td></tr>';
            }
            echo '</tbody></table></div></div>';
        }

        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>📄 Überwachte System- &amp; Konfigurationsdateien (SHA-256)</h2></div>';
        echo '<div class="afxdr-excel-wrap"><table class="afxdr-excel"><thead><tr><th>#</th><th>A · Status</th><th>B · Dateipfad</th><th>C · SHA-256 (gekürzt)</th><th>D · Größe</th><th>E · Zuletzt geprüft</th><th>F · Geändert</th></tr></thead><tbody>';
        if (!empty($rows)) {
            foreach ($rows as $i => $r) {
                $chip = $r['status'] === 'active' ? '<span class="afxdr-chip afxdr-chip-ok">OK</span>' : '<span class="afxdr-chip afxdr-chip-critical">' . esc_html(strtoupper($r['status'])) . '</span>';
                echo '<tr><th class="rn">' . intval($i + 1) . '</th><td>' . $chip . '</td><td><code>' . esc_html($r['file_path']) . '</code></td><td><code>' . esc_html(substr($r['file_hash'], 0, 16)) . '…</code></td><td>' . esc_html(size_format((int) $r['file_size'])) . '</td><td>' . esc_html($r['last_seen']) . '</td><td>' . esc_html($r['last_changed'] ?: '—') . '</td></tr>';
            }
        } else {
            echo '<tr><td colspan="7">Noch keine Baseline erstellt — klicke oben auf <strong>🧬 FIM &amp; Webshell Scan starten</strong>.</td></tr>';
        }
        echo '</tbody></table></div></div>';

        UiHelper::render_footer();
    }
}
