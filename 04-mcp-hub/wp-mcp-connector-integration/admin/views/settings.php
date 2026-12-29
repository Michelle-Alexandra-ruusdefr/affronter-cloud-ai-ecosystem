<?php
/**
 * Computing-Planet 1400×650 Banner Studio + Zero-Trust Security + Cron Watchdog + Webhooks + Corporate About
 */

if (!defined('ABSPATH')) {
    exit;
}

$settings    = $ctx['settings'];
$theme       = $ctx['theme'];
$banner_url  = $ctx['banner_url'];
$banner_w    = $ctx['banner_width'];
$banner_h    = $ctx['banner_height'];
$gemini_pack = $ctx['gemini_pack'];
$languages   = MCP_Connector_I18n::get_languages();
?>

<div class="wrap mcp-connector-wrap" data-mcp-theme="<?php echo esc_attr($theme); ?>">
    <?php include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/partials/header-banner.php'; ?>

    <!-- SECTION 1: COMPUTING-PLANET 1400x650 BANNER STUDIO -->
    <section class="mcp-section mcp-banner-studio-section">
        <div class="mcp-section-head">
            <h2>🪐 Computing-Planet Hero-Banner Studio (1400 × 650 px · Volle Pageview-Breite)</h2>
            <span class="mcp-chip mcp-chip-mars">Zielformat: 1400 × 650 px (28:13)</span>
        </div>

        <p class="mcp-muted">Lade dein mit <strong>Gemini</strong> erzeugtes Computing-Planet-Banner direkt per Drag &amp; Drop oder über die WordPress-Mediathek hoch. Es wird zuoberst über die gesamte Pageview-Breite im Plugin-Dashboard platziert.</p>

        <!-- Drag & Drop Direct Upload Zone -->
        <div id="mcp-banner-dropzone" class="mcp-dropzone" tabindex="0" role="button" aria-label="1400x650 Banner hier ablegen oder klicken">
            <div class="mcp-dropzone-inner">
                <span class="dashicons dashicons-cloud-upload" style="font-size:42px;width:42px;height:42px;color:#c1272d;"></span>
                <h3>Computing-Planet Banner (1400 × 650 px) hier ablegen</h3>
                <p>PNG, WebP, JPG oder AVIF · Direkter Upload in die WordPress-Mediathek mit automatischer Auflösungsprüfung</p>
                <div class="mcp-btn-row" style="justify-content:center;margin-top:12px;">
                    <label class="mcp-pill mcp-pill-mars">
                        📁 Datei vom Computer wählen
                        <input type="file" accept="image/png,image/jpeg,image/webp,image/avif" class="mcp-sr-only" onchange="mcpDirectUploadBanner(this)" />
                    </label>
                    <button type="button" class="mcp-pill mcp-pill-navy" onclick="mcpOpenBannerMediaPicker()">🖼️ Aus WordPress-Mediathek wählen</button>
                    <button type="button" class="mcp-pill mcp-pill-ochre" onclick="mcpOpenGeminiModal()">✨ Gemini Prompt &amp; Metadaten</button>
                    <button type="button" class="mcp-pill mcp-pill-ghost" onclick="mcpResetBanner()">↺ Standard-Mars-SVG wiederherstellen</button>
                </div>
            </div>
        </div>

        <!-- Live 1400x650 Ratio Preview + Display Controls -->
        <form id="mcp-banner-settings-form" onsubmit="mcpSaveBannerSettings(event)" style="margin-top:20px;">
            <input type="hidden" id="mcp-banner-attach-id" name="banner_attachment_id" value="<?php echo intval($settings['banner_attachment_id']); ?>" />
            <div class="mcp-form-grid">
                <div class="mcp-field mcp-field-full">
                    <label for="mcp-banner-url-input">Aktive Banner-Bild-URL (oder leer für integriertes 1400×650 Mars-SVG)</label>
                    <input type="url" id="mcp-banner-url-input" name="banner_url" value="<?php echo esc_attr($settings['banner_url']); ?>" placeholder="https://.../affronter-computing-planet-mars-banner-1400x650.webp" />
                    <small class="mcp-muted" id="mcp-banner-resolution-info">
                        Aktuelle Auflösung: <strong><?php echo intval($banner_w); ?> × <?php echo intval($banner_h); ?> px</strong>
                        <?php echo ($banner_w === 1400 && $banner_h === 650) ? '— ✅ Exaktes 1400×650-Format!' : '— Responsiv im 1400:650-Seitenverhältnis skaliert.'; ?>
                    </small>
                </div>
                <div class="mcp-field">
                    <label for="mcp-banner-alt">Alt-Text (Barrierefreiheit &amp; SEO)</label>
                    <input type="text" id="mcp-banner-alt" name="banner_alt" value="<?php echo esc_attr($settings['banner_alt']); ?>" />
                </div>
                <div class="mcp-field">
                    <label for="mcp-banner-subtitle">Untertitel im Banner-Overlay</label>
                    <input type="text" id="mcp-banner-subtitle" name="banner_subtitle" value="<?php echo esc_attr($settings['banner_subtitle']); ?>" />
                </div>
                <div class="mcp-field">
                    <label for="mcp-banner-fit">Einpassung (object-fit)</label>
                    <select id="mcp-banner-fit" name="banner_fit">
                        <option value="cover" <?php selected($settings['banner_fit'], 'cover'); ?>>Cover (Vollflächig 100% Breite, empfohlen)</option>
                        <option value="contain" <?php selected($settings['banner_fit'], 'contain'); ?>>Contain (Unbeschnitten einpassen)</option>
                    </select>
                </div>
                <div class="mcp-field">
                    <label for="mcp-banner-pos">Fokuspunkt (object-position)</label>
                    <select id="mcp-banner-pos" name="banner_position">
                        <option value="center center" <?php selected($settings['banner_position'], 'center center'); ?>>Mitte / Mitte (Standard)</option>
                        <option value="center top" <?php selected($settings['banner_position'], 'center top'); ?>>Oben / Mitte</option>
                        <option value="center bottom" <?php selected($settings['banner_position'], 'center bottom'); ?>>Unten / Mitte</option>
                        <option value="left center" <?php selected($settings['banner_position'], 'left center'); ?>>Links / Mitte</option>
                        <option value="right center" <?php selected($settings['banner_position'], 'right center'); ?>>Rechts / Mitte</option>
                    </select>
                </div>
                <div class="mcp-field">
                    <label for="mcp-banner-opacity">Kontrast-Scrim Deckkraft (<span id="mcp-opacity-val"><?php echo intval($settings['banner_overlay_opacity']); ?></span>%)</label>
                    <input type="range" id="mcp-banner-opacity" name="banner_overlay_opacity" min="0" max="85" value="<?php echo intval($settings['banner_overlay_opacity']); ?>" oninput="document.getElementById('mcp-opacity-val').textContent=this.value" />
                </div>
                <div class="mcp-field">
                    <label>Platzierung &amp; Overlay</label>
                    <label class="mcp-inline-check" style="margin-bottom:6px;">
                        <input type="checkbox" name="banner_show_on_all_pages" value="1" <?php checked($settings['banner_show_on_all_pages'], 1); ?> />
                        Auf allen MCP-Plugin-Unterseiten anzeigen (nicht nur Dashboard)
                    </label>
                    <label class="mcp-inline-check">
                        <input type="checkbox" name="banner_show_overlay" value="1" <?php checked($settings['banner_show_overlay'], 1); ?> />
                        Titel- &amp; Mars-Sol-Badge-Overlay auf dem Banner anzeigen
                    </label>
                </div>
            </div>
            <div class="mcp-btn-row" style="margin-top:16px;">
                <button type="submit" class="mcp-pill mcp-pill-mars">💾 Banner-Platzierung speichern</button>
            </div>
        </form>
    </section>

    <!-- SECTION 2: CORE, SECURITY (ZERO-TRUST SSRF), CIRCUIT BREAKER & CRON WATCHDOG -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>🛡️ Power-User Engine, Zero-Trust Security, Watchdog &amp; Alerts</h2>
        </div>

        <form id="mcp-general-settings-form" onsubmit="mcpSaveGeneralSettings(event)">
            <div class="mcp-form-grid">
                <div class="mcp-field">
                    <label for="mcp-set-refresh">Live-Auto-Refresh Intervall (Sekunden)</label>
                    <input type="number" id="mcp-set-refresh" name="refresh_interval" min="5" max="600" value="<?php echo intval($settings['refresh_interval']); ?>" />
                </div>
                <div class="mcp-field">
                    <label for="mcp-set-timeout">Standard Request-Timeout (Sekunden)</label>
                    <input type="number" id="mcp-set-timeout" name="request_timeout" min="2" max="120" value="<?php echo intval($settings['request_timeout']); ?>" />
                </div>
                <div class="mcp-field">
                    <label for="mcp-set-cb-thresh">Circuit Breaker Schwellwert (Fehler in Folge)</label>
                    <input type="number" id="mcp-set-cb-thresh" name="circuit_breaker_threshold" min="1" max="20" value="<?php echo intval($settings['circuit_breaker_threshold']); ?>" />
                </div>
                <div class="mcp-field">
                    <label for="mcp-set-cb-cool">Circuit Breaker Cooldown (Minuten)</label>
                    <input type="number" id="mcp-set-cb-cool" name="circuit_cooldown_min" min="1" max="1440" value="<?php echo intval($settings['circuit_cooldown_min']); ?>" />
                </div>
                <div class="mcp-field">
                    <label for="mcp-set-maxlogs">Maximale Audit-Log-Einträge</label>
                    <input type="number" id="mcp-set-maxlogs" name="max_log_rows" min="50" max="5000" value="<?php echo intval($settings['max_log_rows']); ?>" />
                </div>
                <div class="mcp-field">
                    <label for="mcp-set-lang">Standard Dashboard-Sprache (9 Sprachen)</label>
                    <select id="mcp-set-lang" name="default_language">
                        <?php foreach ($languages as $lcode => $linfo) : ?>
                            <option value="<?php echo esc_attr($lcode); ?>" <?php selected($settings['default_language'], $lcode); ?>>
                                <?php echo esc_html($linfo['label'] . ' — ' . $linfo['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mcp-field">
                    <label for="mcp-set-theme">Standard-Theme</label>
                    <select id="mcp-set-theme" name="theme_mode">
                        <option value="mars-light" <?php selected($settings['theme_mode'], 'mars-light'); ?>>Mars Light (Mars-Rot × Tiefblau × Sand)</option>
                        <option value="mars-night" <?php selected($settings['theme_mode'], 'mars-night'); ?>>Mars Night (Orbital Dark Mode)</option>
                    </select>
                </div>
                <div class="mcp-field">
                    <label for="mcp-set-cron-int">WP-Cron Watchdog Intervall</label>
                    <select id="mcp-set-cron-int" name="cron_watchdog_interval">
                        <option value="mcp_every_15min" <?php selected($settings['cron_watchdog_interval'], 'mcp_every_15min'); ?>>Alle 15 Minuten</option>
                        <option value="hourly" <?php selected($settings['cron_watchdog_interval'], 'hourly'); ?>>Stündlich</option>
                        <option value="twicedaily" <?php selected($settings['cron_watchdog_interval'], 'twicedaily'); ?>>2× täglich</option>
                        <option value="daily" <?php selected($settings['cron_watchdog_interval'], 'daily'); ?>>Täglich</option>
                    </select>
                </div>
                <div class="mcp-field">
                    <label for="mcp-set-webhook">Outage Alert Webhook URL (Slack / Discord / n8n)</label>
                    <input type="url" id="mcp-set-webhook" name="alert_webhook_url" value="<?php echo esc_attr($settings['alert_webhook_url']); ?>" placeholder="https://hooks.slack.com/services/..." />
                </div>
                <div class="mcp-field">
                    <label for="mcp-set-email">Outage Alert E-Mail</label>
                    <input type="email" id="mcp-set-email" name="alert_email" value="<?php echo esc_attr($settings['alert_email']); ?>" placeholder="ops@example.com" />
                </div>
                <div class="mcp-field mcp-field-full">
                    <label for="mcp-set-wpname">Built-in WordPress MCP Server Name</label>
                    <input type="text" id="mcp-set-wpname" name="wp_mcp_server_name" value="<?php echo esc_attr($settings['wp_mcp_server_name']); ?>" />
                </div>
                <div class="mcp-field mcp-field-full">
                    <label class="mcp-inline-check" style="margin-bottom:8px;">
                        <input type="checkbox" name="enable_logging" value="1" <?php checked($settings['enable_logging'], 1); ?> />
                        Audit-Logging aktivieren (Requests/Responses mit automatischer Secret-Schwärzung)
                    </label>
                    <label class="mcp-inline-check" style="margin-bottom:8px;">
                        <input type="checkbox" name="enable_wp_mcp_server" value="1" <?php checked($settings['enable_wp_mcp_server'], 1); ?> />
                        Built-in WordPress MCP JSON-RPC 2.0 Server unter <code>/wp-json/mcp-connector/v1/mcp</code> aktivieren
                    </label>
                    <label class="mcp-inline-check" style="margin-bottom:8px;">
                        <input type="checkbox" name="cron_watchdog_enabled" value="1" <?php checked($settings['cron_watchdog_enabled'], 1); ?> />
                        Automatischen WP-Cron Health-Watchdog aktivieren (pingt aktive Connectors zyklisch)
                    </label>
                    <label class="mcp-inline-check">
                        <input type="checkbox" name="allow_local_endpoints" value="1" <?php checked($settings['allow_local_endpoints'], 1); ?> />
                        Lokale Dev-/Homelab-Endpunkte erlauben (z. B. <code>127.0.0.1:11434</code> für Ollama — Cloud-Metadata-IPs bleiben immer blockiert)
                    </label>
                </div>
            </div>
            <div class="mcp-btn-row" style="margin-top:16px;">
                <button type="submit" class="mcp-pill mcp-pill-mars">💾 Alle Einstellungen speichern</button>
            </div>
        </form>
    </section>

    <!-- SECTION 3: SHORTCODES CHEATSHEET + CORPORATE IDENTITY -->
    <div class="mcp-two-col-grid">
        <section class="mcp-section">
            <h2>🧩 WordPress Frontend-Shortcodes</h2>
            <p class="mcp-muted">Bette Live-MCP-Status oder die Affronter Mars Sol Uhr auf jeder WordPress-Seite ein:</p>
            <ul class="mcp-shortcode-list">
                <li><code>[mcp_connector_status]</code> — Öffentliche aktive MCP-Connectors mit Health &amp; Latenz (keine Secrets!)</li>
                <li><code>[mcp_mars_sol_clock]</code> — Live Mars Sol Date (MSD/MTC) + 10 Weltuhren Widget</li>
                <li><code>[mcp_connector_directory limit="12"]</code> — Öffentlicher MCP-Katalog im Mars-Card-Design</li>
            </ul>
        </section>

        <section class="mcp-section">
            <h2>🏢 Über dieses Plugin &amp; Unternehmensangaben</h2>
            <p><strong>Affronter MCP Connector Integration — Computing Planet Edition</strong> <code>v<?php echo esc_html(MCP_CONNECTOR_VERSION); ?></code></p>
            <p><strong>Ökosystem:</strong> Affronter Cloud AI-Ecosystem</p>
            <p><strong>Unternehmen:</strong> Affronter II | AI-Development and Digital Services GmbH<br />
               <strong>Head Office:</strong> Leopoldstraße 2–8, 32051 Herford, Deutschland<br />
               <strong>Gründerin:</strong> Michelle-Sandra Affronter II</p>
            <p class="mcp-muted">Verbundene Marke im Ökosystem: Affronter II | Mars Cosmetics and Perfumes</p>
            <div class="mcp-btn-row" style="margin-top:12px;">
                <a href="https://affronter-group.com" target="_blank" rel="noopener noreferrer" class="mcp-pill mcp-pill-small mcp-pill-navy">affronter-group.com ↗</a>
            </div>
        </section>
    </div>
</div>
