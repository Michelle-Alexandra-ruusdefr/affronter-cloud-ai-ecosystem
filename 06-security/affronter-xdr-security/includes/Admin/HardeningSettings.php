<?php

namespace AffronterXDR\Admin;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\Incidents\IncidentEngine;

defined('ABSPATH') || exit;

/**
 * Attack Surface Reduction (12 Hardening Controls) & Zero-Trust Webhook/Email Incident Alerts (afxdr-hardening).
 * Fixes v1.0.0 broken <form> tag & unbooted HardeningEngine!
 */
final class HardeningSettings
{
    private $controls = array(
        'afxdr_waf_enabled'              => array('Real-Time WAF Engine', 'Blockiert SQLi, XSS, LFI, RCE & offensive Scanner in Echtzeit (HTTP 403).'),
        'afxdr_disable_xmlrpc'           => array('XML-RPC & system.multicall Hard-Kill', 'Schaltet XML-RPC komplett ab — eliminiert den häufigsten Brute-Force-Verstärker.'),
        'afxdr_block_rest_users'         => array('REST-API User-Enumeration blocken', 'Verhindert anonymes Auslesen aller Benutzernamen über /wp-json/wp/v2/users.'),
        'afxdr_block_author_enum'        => array('Author-ID Enumeration (?author=1) blocken', 'Leitet ?author=1-Abfragen sofort um und protokolliert den Aufklärungsversuch.'),
        'afxdr_generic_login_errors'     => array('Generische Login-Fehlermeldungen', 'Verrät Angreifern niemals, ob der Benutzername oder das Passwort falsch war.'),
        'afxdr_hide_wp_version'          => array('WordPress-Version verbergen', 'Entfernt den wp_generator Meta-Tag aus dem HTML-Quellcode.'),
        'afxdr_security_headers'         => array('OWASP HTTP Security Headers + HSTS', 'Sendet nosniff, SAMEORIGIN, Referrer-Policy, Permissions-Policy & HSTS.'),
        'afxdr_disable_pingbacks'        => array('X-Pingback & SSRF-Schutz', 'Entfernt den X-Pingback Header und blockiert Pingback-Missbrauch.'),
        'afxdr_block_php_uploads'        => array('Uploads Webshell-Überwachung', 'Prüft wp-content/uploads/ auf unerwünschte .php-Dateien & Webshell-Muster.'),
        'afxdr_disable_file_editor'      => array('Theme-/Plugin-Dateieditor im Backend sperren', 'Setzt DISALLOW_FILE_EDIT (nur aktivieren, wenn du den WP-Editor nicht brauchst).'),
    );

    public function __construct()
    {
        add_action('admin_menu', array($this, 'register_page'));
        add_action('admin_post_afxdr_save_hardening', array($this, 'save'));
        add_action('admin_post_afxdr_apply_fortress_preset', array($this, 'apply_fortress_preset'));
        add_action('admin_post_afxdr_test_alert', array($this, 'send_test_alert'));
    }

    public function register_page()
    {
        add_submenu_page(
            'afxdr-dashboard',
            'Hardening, ASR & Alerting',
            '⚙️ Hardening & Alerts',
            'manage_options',
            'afxdr-hardening',
            array($this, 'render')
        );
    }

    public function save()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_save_hardening');

        foreach ($this->controls as $key => $info) {
            update_option($key, !empty($_POST[$key]) ? '1' : '0');
        }

        update_option('afxdr_alert_webhook_url', esc_url_raw(wp_unslash($_POST['afxdr_alert_webhook_url'] ?? '')));
        update_option('afxdr_alert_email_enabled', !empty($_POST['afxdr_alert_email_enabled']) ? '1' : '0');
        update_option('afxdr_alert_email_to', sanitize_email(wp_unslash($_POST['afxdr_alert_email_to'] ?? get_option('admin_email'))));
        update_option('afxdr_gdpr_mask_alerts', !empty($_POST['afxdr_gdpr_mask_alerts']) ? '1' : '0');
        update_option('afxdr_retention_days', max(7, min(365, intval($_POST['afxdr_retention_days'] ?? 30))));

        wp_safe_redirect(admin_url('admin.php?page=afxdr-hardening&updated=1'));
        exit;
    }

    public function apply_fortress_preset()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_apply_fortress_preset');

        foreach ($this->controls as $key => $info) {
            if ($key !== 'afxdr_disable_file_editor') {
                update_option($key, '1');
            }
        }
        update_option('afxdr_instant_ban_unknown_user', '1');
        update_option('afxdr_auto_attack_disruption', '1');
        update_option('afxdr_login_honeypot', '1');

        wp_safe_redirect(admin_url('admin.php?page=afxdr-hardening&preset=1'));
        exit;
    }

    public function send_test_alert()
    {
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied.');
        }
        check_admin_referer('afxdr_test_alert');
        IncidentEngine::dispatch_alerts(
            0,
            array(
                'severity'        => 'high',
                'title'           => 'Affronter XDR Test-Alert (Verbindungsprüfung)',
                'mitre_technique' => 'T1110 Test-Signal',
                'summary'         => 'Dies ist ein manuell ausgelöster Test-Alert aus deiner Affronter XDR Security Suite v' . AFXDR_VERSION . '.',
            ),
            IpHelper::get_client_ip(),
            wp_get_current_user()->user_login ?? 'admin',
            true
        );
        wp_safe_redirect(admin_url('admin.php?page=afxdr-hardening&tested=1'));
        exit;
    }

    public function render()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        UiHelper::render_header('afxdr-hardening', 'Attack Surface Reduction (ASR), OWASP Hardening & Zero-Trust Webhook/E-Mail Incident Alerts', false);

        if (!empty($_GET['updated'])) {
            echo '<div class="afxdr-notice-ok">✅ Hardening-, Retention- &amp; Alerting-Einstellungen gespeichert!</div>';
        }
        if (!empty($_GET['preset'])) {
            echo '<div class="afxdr-notice-ok">🛡️ Affronter Fortress Optimal Baseline aktiviert (alle Schutzmodule aktiv)!</div>';
        }
        if (!empty($_GET['tested'])) {
            echo '<div class="afxdr-notice-ok">🔔 Test-Alert an konfigurierte Webhook-/E-Mail-Kanäle gesendet!</div>';
        }

        echo '<div class="afxdr-panel">';
        echo '<div class="afxdr-panel-head"><h2>🛡️ Attack Surface Reduction (ASR) &amp; Hardening Controls</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:0;">';
        wp_nonce_field('afxdr_apply_fortress_preset');
        echo '<input type="hidden" name="action" value="afxdr_apply_fortress_preset">';
        echo '<button type="submit" class="afxdr-btn afxdr-btn-mars afxdr-btn-sm">⚡ 1-Klick Fortress Optimal Baseline aktivieren</button></form></div>';

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('afxdr_save_hardening');
        echo '<input type="hidden" name="action" value="afxdr_save_hardening">';

        echo '<div class="afxdr-grid-3">';
        foreach ($this->controls as $key => $info) {
            $default = ($key === 'afxdr_disable_file_editor') ? '0' : '1';
            $on      = get_option($key, $default) === '1';
            echo '<div class="afxdr-magiccard ' . ($on ? 'is-green' : 'is-ochre') . '">';
            echo '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">';
            echo '<label style="font-weight:800;font-size:14px;cursor:pointer;"><input type="checkbox" name="' . esc_attr($key) . '" value="1" ' . checked($on, true, false) . '> ' . esc_html($info[0]) . '</label>';
            echo $on ? '<span class="afxdr-chip afxdr-chip-ok">AKTIV</span>' : '<span class="afxdr-chip afxdr-chip-medium">AUS</span>';
            echo '</div>';
            echo '<p style="margin:0;font-size:12.5px;color:#475569;line-height:1.45;">' . esc_html($info[1]) . '</p>';
            echo '</div>';
        }
        echo '</div>';

        echo '<div class="afxdr-panel" style="background:#F8FAFC;margin-top:14px;">';
        echo '<h2 style="margin-top:0;">🔔 Zero-Trust Incident Alerting (Slack, Microsoft Teams, Discord &amp; E-Mail)</h2>';
        echo '<div class="afxdr-form-grid">';
        echo '<div class="afxdr-field"><label>HTTPS Webhook URL (Slack / Teams / Discord / n8n)</label><input type="url" name="afxdr_alert_webhook_url" value="' . esc_attr((string) get_option('afxdr_alert_webhook_url', '')) . '" placeholder="https://hooks.slack.com/services/..."></div>';
        echo '<div class="afxdr-field"><label>E-Mail Empfänger für Critical/High Alerts</label><input type="email" name="afxdr_alert_email_to" value="' . esc_attr((string) get_option('afxdr_alert_email_to', get_option('admin_email'))) . '"></div>';
        echo '<div class="afxdr-field"><label>Log-Aufbewahrung / DSGVO Retention (Tage, 7–365)</label><input type="number" name="afxdr_retention_days" min="7" max="365" value="' . intval(get_option('afxdr_retention_days', 30)) . '"></div>';
        echo '</div>';
        echo '<div style="display:flex;gap:18px;flex-wrap:wrap;margin-top:12px;font-size:13px;">';
        echo '<label><input type="checkbox" name="afxdr_alert_email_enabled" value="1" ' . checked(get_option('afxdr_alert_email_enabled', '0'), '1', false) . '> E-Mail-Benachrichtigung bei Critical/High Incidents aktivieren</label>';
        echo '<label><input type="checkbox" name="afxdr_gdpr_mask_alerts" value="1" ' . checked(get_option('afxdr_gdpr_mask_alerts', '0'), '1', false) . '> DSGVO-Modus: IP-Adressen in ausgehenden Webhook-/E-Mail-Alerts maskieren (.xxx)</label>';
        echo '</div></div>';

        echo '<button type="submit" class="afxdr-btn afxdr-btn-navy">💾 Alle Hardening- &amp; Alert-Einstellungen speichern</button>';
        echo '</form>';

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin-top:12px;">';
        wp_nonce_field('afxdr_test_alert');
        echo '<input type="hidden" name="action" value="afxdr_test_alert">';
        echo '<button type="submit" class="afxdr-btn afxdr-btn-ochre afxdr-btn-sm">🔔 Test-Alert senden</button></form>';
        echo '</div>';

        UiHelper::render_footer();
    }
}
