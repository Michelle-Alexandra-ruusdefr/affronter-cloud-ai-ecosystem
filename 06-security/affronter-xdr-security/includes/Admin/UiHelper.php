<?php

namespace AffronterXDR\Admin;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\SecurityScore\SecurityScoreEngine;

defined('ABSPATH') || exit;

/**
 * Shared Mars-Design SOC Shell: Corporate Header, Nav Pills, Mars Sol Dashboard A, SVG Secure Score Ring & Chips.
 */
final class UiHelper
{
    public static function enqueue_assets()
    {
        add_action('admin_enqueue_scripts', function ($hook) {
            if (strpos((string) $hook, 'afxdr') === false) {
                return;
            }
            wp_enqueue_style('afxdr-admin-css', AFXDR_URL . 'assets/afxdr-admin.css', array(), AFXDR_VERSION);
            wp_enqueue_script('afxdr-admin-js', AFXDR_URL . 'assets/afxdr-admin.js', array(), AFXDR_VERSION, true);
        });
    }

    /**
     * Render SOC Top Banner + Navigation Pills + Mars Sol Dashboard A (optional toggle per page).
     */
    public static function render_header($active_slug, $subtitle = '', $show_mars = true)
    {
        $host    = wp_parse_url(home_url('/'), PHP_URL_HOST) ?: 'WordPress';
        $my_ip   = IpHelper::get_client_ip();
        $waf_on  = get_option('afxdr_waf_enabled', '1') === '1';
        $disrupt = get_option('afxdr_auto_attack_disruption', '1') === '1';
        $ghost   = get_option('afxdr_instant_ban_unknown_user', '1') === '1';

        $tabs = array(
            'afxdr-dashboard'        => '🛡️ XDR Command Center',
            'afxdr-threat-analytics' => '📊 Threat Analytics & Exposure',
            'afxdr-login-shield'     => '🔐 Login Shield & Sessions',
            'afxdr-incidents'        => '🚨 Incidents (MITRE)',
            'afxdr-firewall'         => '🔥 WAF, Blocklist & Hunting',
            'afxdr-integrity'        => '🧬 FIM & Webshell Radar',
            'afxdr-hardening'        => '⚙️ Hardening & Alerts',
        );

        echo '<div class="wrap afxdr-wrap">';
        echo '<div class="afxdr-hero">';
        echo '<div class="afxdr-hero-top">';
        echo '<div>';
        echo '<h1>🛡️ Affronter XDR Security Suite <span class="afxdr-chip afxdr-chip-navy">v' . esc_html(AFXDR_VERSION) . ' · Defender XDR Parity</span></h1>';
        echo '<p class="afxdr-hero-sub"><strong>' . esc_html($host) . '</strong> · Affronter Cloud AI-Ecosystem · Affronter II | AI-Development and Digital Services GmbH (Leopoldstraße 2–8, 32051 Herford)';
        if ($subtitle !== '') {
            echo '<br>' . esc_html($subtitle);
        }
        echo '</p>';
        echo '</div>';
        echo '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">';
        echo '<span class="afxdr-badge-live">' . ($waf_on ? '🟢 WAF Echtzeit AKTIV' : '⚠ WAF Pausiert') . '</span>';
        echo '<span class="afxdr-badge-live">' . ($ghost ? '🟢 Ghost-User Trap AKTIV' : '⚠ Ghost-Trap Aus') . '</span>';
        echo '<span class="afxdr-badge-live">' . ($disrupt ? '⚡ Attack Disruption AKTIV' : '⚠ Disruption Aus') . '</span>';
        echo '<span class="afxdr-chip afxdr-chip-navy">Deine IP: ' . esc_html($my_ip) . '</span>';
        echo '</div>';
        echo '</div>';

        echo '<nav class="afxdr-nav-pills" aria-label="Affronter XDR Navigation">';
        foreach ($tabs as $slug => $label) {
            $cls = ($slug === $active_slug) ? 'afxdr-nav-pill is-active' : 'afxdr-nav-pill';
            echo '<a class="' . esc_attr($cls) . '" href="' . esc_url(admin_url('admin.php?page=' . $slug)) . '">' . esc_html($label) . '</a>';
        }
        echo '</nav>';
        echo '</div>';

        if ($show_mars) {
            self::render_mars_sol_bar();
        }
    }

    public static function render_footer()
    {
        echo '<p style="font-size:12px;color:#64748B;margin-top:20px;">Affronter XDR Security Suite v' . esc_html(AFXDR_VERSION) . ' · Zero-Trust Fortress · Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Deutschland · <em>Created with AI by Affronter Cloud AI-Ecosystem</em></p>';
        echo '</div>';
    }

    /**
     * Render compact Mars Sol Dashboard A (5 Astronomy Magiccards + 10 World Clocks).
     */
    public static function render_mars_sol_bar()
    {
        $clocks = array(
            array('🇺🇸 New York', 'America/New_York'),
            array('🇩🇪 Berlin', 'Europe/Berlin'),
            array('🇨🇭 Zürich', 'Europe/Zurich'),
            array('🇿🇦 Johannesburg', 'Africa/Johannesburg'),
            array('🇲🇽 Mexiko-Stadt', 'America/Mexico_City'),
            array('🇦🇺 Sydney', 'Australia/Sydney'),
            array('🇷🇺 Moskau', 'Europe/Moscow'),
            array('🌏 Wladiwostok', 'Asia/Vladivostok'),
            array('🇦🇶 Südpol', 'Antarctica/McMurdo'),
            array('🧭 Nordpol (UTC)', 'UTC'),
        );
        echo '<section class="afxdr-mars-bar" aria-label="Mars Sol Dashboard">';
        echo '<div class="afxdr-mars-head"><span class="afxdr-chip afxdr-chip-critical" style="background:#C1272D;color:#fff;border:none;">🪐 Mars Sol Dashboard</span><span>SOC Global Telemetry · Computing Planet Mars</span></div>';
        echo '<div class="afxdr-mars-5">';
        echo '<div class="afxdr-mars-card"><div class="k">Mars Sol Date &amp; MTC</div><div class="v afxdr-js-mtc">--:--:-- MTC</div><div class="s">MSD <span class="afxdr-js-msd">-----.--</span></div></div>';
        echo '<div class="afxdr-mars-card"><div class="k">Planet Mars</div><div class="v">24h 39m 35s</div><div class="s">1 Sol · −63 °C Avg</div></div>';
        echo '<div class="afxdr-mars-card"><div class="k">Orbit &amp; Gravity</div><div class="v">1.524 AU · 0.38g</div><div class="s">3.1–22.4 Light-Min · 668.6 Sols/Yr</div></div>';
        echo '<div class="afxdr-mars-card"><div class="k">Solar System (8)</div><div class="v">0.39 → 30.07 AU</div><div class="s">Merkur → Erde → Mars → Neptun</div></div>';
        echo '<div class="afxdr-mars-card" style="border-top-color:#C1272D;"><div class="k">Fortress Vision</div><div class="v">Zero-Trust XDR</div><div class="s">Olympus Mons 21.9 km · 3.721 m/s²</div></div>';
        echo '</div>';
        echo '<div class="afxdr-clocks">';
        foreach ($clocks as $c) {
            echo '<div class="afxdr-clock"><span>' . esc_html($c[0]) . '</span><strong class="afxdr-js-clock" data-tz="' . esc_attr($c[1]) . '">--:--:--</strong></div>';
        }
        echo '</div>';
        echo '</section>';
    }

    /**
     * Render Microsoft Secure Score SVG Ring (0-100).
     */
    public static function render_score_ring($score_data)
    {
        $score  = (int) ($score_data['score'] ?? 0);
        $rating = (string) ($score_data['rating'] ?? '');
        $color  = (string) ($score_data['grade_color'] ?? '#16A34A');
        $circ   = 2 * M_PI * 52;
        $offset = $circ * (1 - ($score / 100));

        ob_start();
        ?>
        <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
            <svg width="128" height="128" viewBox="0 0 128 128" role="img" aria-label="Secure Score <?php echo intval($score); ?> von 100">
                <circle cx="64" cy="64" r="52" fill="none" stroke="#E2E8F0" stroke-width="11" />
                <circle cx="64" cy="64" r="52" fill="none" stroke="<?php echo esc_attr($color); ?>" stroke-width="11"
                        stroke-linecap="round"
                        stroke-dasharray="<?php echo esc_attr(round($circ, 2)); ?>"
                        stroke-dashoffset="<?php echo esc_attr(round($offset, 2)); ?>"
                        transform="rotate(-90 64 64)" />
                <text x="64" y="62" text-anchor="middle" font-size="28" font-weight="800" fill="#0B1530"><?php echo intval($score); ?></text>
                <text x="64" y="81" text-anchor="middle" font-size="11" font-weight="700" fill="#64748B">/ 100</text>
            </svg>
            <div>
                <div class="afxdr-kpi-lbl">Microsoft-Style Secure Score</div>
                <div style="font-size:20px;font-weight:800;color:<?php echo esc_attr($color); ?>;margin:4px 0;"><?php echo esc_html($rating); ?></div>
                <div style="font-size:12.5px;color:#475569;max-width:300px;">Gewichtet über Identity &amp; Brute-Force (30), Attack Surface Reduction (30), WAF &amp; TLS (20) sowie FIM &amp; Incidents (20).</div>
            </div>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    public static function severity_chip($sev)
    {
        $s = strtolower((string) $sev);
        $cls = in_array($s, array('critical', 'high', 'medium', 'low'), true) ? 'afxdr-chip-' . $s : 'afxdr-chip-low';
        return '<span class="afxdr-chip ' . esc_attr($cls) . '">' . esc_html(strtoupper($s)) . '</span>';
    }

    public static function mitre_chip($mitre)
    {
        if (empty($mitre)) {
            return '—';
        }
        return '<span class="afxdr-chip afxdr-chip-mitre">' . esc_html($mitre) . '</span>';
    }
}
