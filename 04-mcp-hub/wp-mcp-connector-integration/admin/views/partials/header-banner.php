<?php
/**
 * Shared Affronter Top Ecosystem Bar + Full-Width 1400×650 Computing-Planet Hero Banner
 * + Navigation Tabs + Native <dialog> Modals (Connector Studio, Gemini Prompt Pack, ⌘K Command Palette)
 */

if (!defined('ABSPATH')) {
    exit;
}

$settings     = $ctx['settings'];
$lang         = $ctx['lang'];
$theme        = $ctx['theme'];
$page_slug    = $ctx['page_slug'];
$banner_url   = $ctx['banner_url'];
$banner_w     = $ctx['banner_width'];
$banner_h     = $ctx['banner_height'];
$show_banner  = ($page_slug === 'dashboard') || !empty($settings['banner_show_on_all_pages']);
$show_overlay = !empty($settings['banner_show_overlay']);
$opacity_css  = round(intval($settings['banner_overlay_opacity'] ?? 35) / 100, 2);
$gemini_pack  = $ctx['gemini_pack'];
$languages    = MCP_Connector_I18n::get_languages();
$nav_items    = array(
    'dashboard'  => array('label' => 'Command Center',      'icon' => 'dashicons-dashboard',      'url' => admin_url('admin.php?page=mcp-connector')),
    'connectors' => array('label' => 'Connectors & Blueprints', 'icon' => 'dashicons-admin-plugins', 'url' => admin_url('admin.php?page=mcp-connector-list')),
    'playground' => array('label' => 'JSON-RPC Playground', 'icon' => 'dashicons-editor-code',    'url' => admin_url('admin.php?page=mcp-connector-playground')),
    'configs'    => array('label' => 'Client Configs & Server', 'icon' => 'dashicons-media-code', 'url' => admin_url('admin.php?page=mcp-connector-configs')),
    'stats'      => array('label' => 'Telemetry & Logs',    'icon' => 'dashicons-chart-area',     'url' => admin_url('admin.php?page=mcp-connector-stats')),
    'settings'   => array('label' => 'Banner & Settings',   'icon' => 'dashicons-admin-settings', 'url' => admin_url('admin.php?page=mcp-connector-settings')),
);
?>

<div class="mcp-ecosystem-topbar" role="banner">
    <div class="mcp-ecosystem-brand-line">
        <span class="mcp-mars-dot" aria-hidden="true"></span>
        <strong class="mcp-ecosystem-title">
            Affronter Cloud AI-Ecosystem &amp; Affronter II | AI-Development and Digital Services &amp; Affronter II | Mars Cosmetics and Perfumes
        </strong>
    </div>
    <div class="mcp-topbar-controls">
        <button type="button" class="mcp-top-btn mcp-cmd-trigger" onclick="mcpOpenCommandPalette()" title="<?php echo esc_attr(MCP_Connector_I18n::t('command_palette_hint', $lang)); ?>">
            <span class="dashicons dashicons-search" aria-hidden="true"></span>
            <span>⌘K</span>
        </button>

        <button type="button" class="mcp-top-btn" onclick="mcpToggleTheme()" title="Mars Light / Mars Night">
            <span class="dashicons <?php echo $theme === 'mars-night' ? 'dashicons-visibility' : 'dashicons-star-filled'; ?>" aria-hidden="true"></span>
            <span><?php echo $theme === 'mars-night' ? 'Mars Night' : 'Mars Light'; ?></span>
        </button>

        <label class="mcp-lang-select-wrap" aria-label="Language Switcher">
            <select id="mcp-lang-switcher" class="mcp-lang-select" onchange="mcpSwitchLanguage(this.value)">
                <?php foreach ($languages as $lcode => $linfo) : ?>
                    <option value="<?php echo esc_attr($lcode); ?>" <?php selected($lang, $lcode); ?>>
                        <?php echo esc_html($linfo['label'] . ' · ' . $linfo['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
</div>

<?php if ($show_banner) : ?>
<section class="mcp-computing-planet-hero" aria-label="Computing Planet Banner 1400×650">
    <div class="mcp-hero-media-frame">
        <img
            id="mcp-hero-banner-img"
            src="<?php echo esc_url($banner_url); ?>"
            alt="<?php echo esc_attr($settings['banner_alt']); ?>"
            width="1400"
            height="650"
            style="object-fit: <?php echo esc_attr($settings['banner_fit']); ?>; object-position: <?php echo esc_attr($settings['banner_position']); ?>;"
        />
        <?php if ($show_overlay) : ?>
            <div class="mcp-hero-scrim" style="--mcp-scrim-alpha: <?php echo esc_attr($opacity_css); ?>;"></div>
            <div class="mcp-hero-overlay-content">
                <div class="mcp-hero-badges">
                    <span class="mcp-mars-badge">🔴 <?php echo esc_html(MCP_Connector_I18n::t('mars_sol_badge', $lang)); ?></span>
                    <span class="mcp-spec-badge" id="mcp-banner-dim-badge">
                        Computing-Planet Banner · <?php echo intval($banner_w); ?> × <?php echo intval($banner_h); ?> px
                        <?php echo ($banner_w === 1400 && $banner_h === 650) ? '✓ 1400×650' : '(Ziel: 1400×650)'; ?>
                    </span>
                    <span class="mcp-spec-badge mcp-badge-version">v<?php echo esc_html(MCP_CONNECTOR_VERSION); ?> · MCP 2025-03-26</span>
                </div>
                <h1 class="mcp-hero-headline">
                    <?php echo esc_html(MCP_Connector_I18n::t($page_slug === 'dashboard' ? 'dashboard_title' : ($page_slug . '_title'), $lang)); ?>
                </h1>
                <p class="mcp-hero-subtitle"><?php echo esc_html($settings['banner_subtitle']); ?></p>
            </div>
        <?php endif; ?>

        <!-- Quick Banner Action Floating Bar -->
        <div class="mcp-hero-toolbar">
            <button type="button" class="mcp-pill mcp-pill-mars mcp-pill-small" onclick="mcpOpenBannerMediaPicker()">
                <span class="dashicons dashicons-format-image" aria-hidden="true"></span>
                <?php echo esc_html(MCP_Connector_I18n::t('upload_banner', $lang)); ?>
            </button>
            <label class="mcp-pill mcp-pill-navy mcp-pill-small mcp-direct-upload-label" title="Direkt-Upload PNG/WebP/JPG (1400×650)">
                <span class="dashicons dashicons-upload" aria-hidden="true"></span>
                <span>Direkt-Upload</span>
                <input type="file" accept="image/png,image/jpeg,image/webp,image/avif" class="mcp-sr-only" onchange="mcpDirectUploadBanner(this)" />
            </label>
            <button type="button" class="mcp-pill mcp-pill-ochre mcp-pill-small" onclick="mcpOpenGeminiModal()">
                <span class="dashicons dashicons-superhero" aria-hidden="true"></span>
                <?php echo esc_html(MCP_Connector_I18n::t('gemini_prompt_btn', $lang)); ?>
            </button>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Multi-View Navigation Bar -->
<nav class="mcp-subnav" aria-label="MCP Plugin Navigation">
    <?php foreach ($nav_items as $slug => $item) : ?>
        <a href="<?php echo esc_url($item['url']); ?>"
           class="mcp-subnav-link <?php echo $page_slug === $slug ? 'is-active' : ''; ?>"
           <?php echo $page_slug === $slug ? 'aria-current="page"' : ''; ?>>
            <span class="dashicons <?php echo esc_attr($item['icon']); ?>" aria-hidden="true"></span>
            <span><?php echo esc_html($item['label']); ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<!-- Accessible Toast Notification Region (Modern Web Guidance) -->
<div id="mcp-toast-region" role="region" aria-label="Benachrichtigungen" class="mcp-toast-stack"></div>
<p class="mcp-sr-only">Statusmeldungen</p>
<div id="mcp-live-announcer" class="mcp-sr-only" aria-live="polite"></div>

<!-- NATIVE <dialog> #1: Connector Studio (Add / Edit) -->
<dialog id="mcp-connector-dialog" class="mcp-dialog" closedby="any" aria-labelledby="mcp-connector-dialog-title">
    <div class="mcp-dialog-header">
        <h1 id="mcp-connector-dialog-title">MCP Connector Studio</h1>
        <button type="button" class="mcp-dialog-close" onclick="mcpCloseDialog('mcp-connector-dialog')" aria-label="Schließen">✕</button>
    </div>
    <form id="mcp-connector-form" onsubmit="mcpSubmitConnectorForm(event)">
        <input type="hidden" id="mcp-field-id" name="id" value="" />
        <div class="mcp-form-grid">
            <div class="mcp-field">
                <label for="mcp-field-name">Connector Name *</label>
                <input type="text" id="mcp-field-name" name="name" required autofocus placeholder="z. B. GitHub Official MCP Server" />
            </div>
            <div class="mcp-field">
                <label for="mcp-field-type">Kategorie / Typ *</label>
                <input type="text" id="mcp-field-type" name="type" required list="mcp-type-presets" placeholder="mcp, github, gemini, n8n, cloudflare..." />
                <datalist id="mcp-type-presets">
                    <option value="affronter"/><option value="mcp"/><option value="github"/><option value="cloudflare"/>
                    <option value="gemini"/><option value="anthropic"/><option value="openai"/><option value="firebase"/>
                    <option value="docker"/><option value="n8n"/><option value="supabase"/><option value="databricks"/>
                    <option value="stripe"/><option value="notion"/><option value="slack"/><option value="ollama"/>
                </datalist>
            </div>
            <div class="mcp-field">
                <label for="mcp-field-transport">MCP Transport-Protokoll</label>
                <select id="mcp-field-transport" name="transport">
                    <option value="streamable-http">Streamable HTTP (MCP 2025-03-26 JSON-RPC 2.0)</option>
                    <option value="sse">SSE (Server-Sent Events Legacy MCP)</option>
                    <option value="rest">REST API / HTTP Endpoint</option>
                    <option value="stdio-bridge">STDIO CLI Bridge (npx / docker für IDE-Export)</option>
                    <option value="webhook">Webhook Target</option>
                </select>
            </div>
            <div class="mcp-field">
                <label for="mcp-field-environment">Umgebung</label>
                <select id="mcp-field-environment" name="environment">
                    <option value="production">Production</option>
                    <option value="staging">Staging</option>
                    <option value="development">Development</option>
                    <option value="local">Local / Homelab</option>
                </select>
            </div>
            <div class="mcp-field mcp-field-full">
                <label for="mcp-field-endpoint">Endpoint URL oder CLI-Befehl (bei STDIO) *</label>
                <input type="text" id="mcp-field-endpoint" name="endpoint" required placeholder="https://api.githubcopilot.com/mcp/ oder npx -y ..." />
            </div>
            <div class="mcp-field">
                <label for="mcp-field-auth-type">Authentifizierung</label>
                <select id="mcp-field-auth-type" name="auth_type">
                    <option value="bearer">Bearer Token (Authorization: Bearer ...)</option>
                    <option value="api_key_header">Custom Header (z. B. x-api-key / x-goog-api-key)</option>
                    <option value="basic">Basic Auth (user:pass)</option>
                    <option value="none">Keine Auth (Public / Local)</option>
                </select>
            </div>
            <div class="mcp-field">
                <label for="mcp-field-auth-header">Header-Name (bei Custom Header)</label>
                <input type="text" id="mcp-field-auth-header" name="auth_header" value="Authorization" placeholder="X-API-Key" />
            </div>
            <div class="mcp-field mcp-field-full">
                <label for="mcp-field-api-key">API Key / Secret Token <small id="mcp-key-vault-hint" class="mcp-muted">(AES-256-CBC verschlüsselt gespeichert)</small></label>
                <input type="password" id="mcp-field-api-key" name="api_key" autocomplete="new-password" placeholder="Leer lassen, um gespeicherten Schlüssel beizubehalten" />
                <label class="mcp-inline-check" id="mcp-clear-key-wrap" style="display:none;margin-top:6px;">
                    <input type="checkbox" id="mcp-field-clear-key" name="clear_api_key" value="1" /> Gespeicherten API Key entfernen
                </label>
            </div>
            <div class="mcp-field">
                <label for="mcp-field-status">Status</label>
                <select id="mcp-field-status" name="status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="pending">Pending</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>
            <div class="mcp-field">
                <label for="mcp-field-tags">Tags (Komma-getrennt)</label>
                <input type="text" id="mcp-field-tags" name="tags" placeholder="ai, devops, mars, prod" />
            </div>
            <div class="mcp-field">
                <label for="mcp-field-timeout">Timeout (Sekunden)</label>
                <input type="number" id="mcp-field-timeout" name="timeout_sec" min="2" max="120" value="15" />
            </div>
            <div class="mcp-field">
                <label for="mcp-field-rpm">Rate Limit (Req/Min) &amp; Priorität</label>
                <div style="display:flex;gap:8px;">
                    <input type="number" id="mcp-field-rpm" name="rate_limit_rpm" min="1" max="10000" value="60" title="Rate Limit RPM" />
                    <input type="number" id="mcp-field-priority" name="priority" min="1" max="999" value="10" title="Sortier-Priorität" />
                </div>
            </div>
            <div class="mcp-field mcp-field-full">
                <label for="mcp-field-description">Beschreibung</label>
                <textarea id="mcp-field-description" name="description" rows="2" placeholder="Wofür nutzt dein AI-Stack diesen MCP-Connector?"></textarea>
            </div>
            <div class="mcp-field mcp-field-full">
                <label for="mcp-field-config">Erweiterte Config / Custom Headers (JSON)</label>
                <textarea id="mcp-field-config" name="config" rows="3" class="mcp-code-input" placeholder='{"headers": {"X-Custom-Client": "Affronter-Mars"}}'>{}</textarea>
            </div>
            <div class="mcp-field mcp-field-full">
                <label class="mcp-inline-check">
                    <input type="checkbox" id="mcp-field-public" name="is_public" value="1" />
                    Öffentlich im Frontend-Shortcode <code>[mcp_connector_status]</code> anzeigen (Secrets bleiben immer verborgen)
                </label>
            </div>
        </div>
        <div class="mcp-dialog-footer">
            <button type="button" class="mcp-pill mcp-pill-ghost" onclick="mcpCloseDialog('mcp-connector-dialog')">Abbrechen</button>
            <button type="submit" class="mcp-pill mcp-pill-mars">💾 Connector speichern</button>
        </div>
    </form>
</dialog>

<!-- NATIVE <dialog> #2: Gemini 1400×650 Banner Prompt & Metadata Modal -->
<dialog id="mcp-gemini-dialog" class="mcp-dialog mcp-dialog-wide" closedby="any" aria-labelledby="mcp-gemini-dialog-title">
    <div class="mcp-dialog-header">
        <h1 id="mcp-gemini-dialog-title">🪐 Gemini Computing-Planet Banner Studio (1400 × 650 px)</h1>
        <button type="button" class="mcp-dialog-close" onclick="mcpCloseDialog('mcp-gemini-dialog')" aria-label="Schließen">✕</button>
    </div>
    <div class="mcp-dialog-body">
        <div class="mcp-meta-spec-grid">
            <div class="mcp-meta-box"><span>Format</span><strong><?php echo esc_html($gemini_pack['dimensions']); ?></strong></div>
            <div class="mcp-meta-box"><span>Aspect Ratio</span><strong><?php echo esc_html($gemini_pack['aspect_ratio']); ?></strong></div>
            <div class="mcp-meta-box"><span>Dateiname</span><code><?php echo esc_html($gemini_pack['filename']); ?></code></div>
            <div class="mcp-meta-box"><span>Export</span><strong><?php echo esc_html($gemini_pack['format']); ?></strong></div>
            <div class="mcp-meta-box mcp-meta-wide"><span>Farbpalette</span><strong><?php echo esc_html($gemini_pack['palette']); ?></strong></div>
            <div class="mcp-meta-box mcp-meta-wide"><span>Safe Zone</span><strong><?php echo esc_html($gemini_pack['safe_zone']); ?></strong></div>
            <div class="mcp-meta-box mcp-meta-wide"><span>Alt-Text (DE)</span><code><?php echo esc_html($gemini_pack['alt_de']); ?></code></div>
        </div>

        <div class="mcp-prompt-card">
            <div class="mcp-prompt-head">
                <strong>Gemini Image Prompt (Englisch — optimal für höchste Detailtreue)</strong>
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-mars" onclick="mcpCopyText('mcp-gemini-prompt-en')">📋 Prompt kopieren</button>
            </div>
            <textarea id="mcp-gemini-prompt-en" rows="5" readonly class="mcp-code-input"><?php echo esc_textarea($gemini_pack['prompt_en']); ?></textarea>
        </div>

        <div class="mcp-prompt-card">
            <div class="mcp-prompt-head">
                <strong>Gemini Prompt (Deutsch)</strong>
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpCopyText('mcp-gemini-prompt-de')">📋 Kopieren</button>
            </div>
            <textarea id="mcp-gemini-prompt-de" rows="4" readonly class="mcp-code-input"><?php echo esc_textarea($gemini_pack['prompt_de']); ?></textarea>
        </div>

        <div class="mcp-dialog-footer">
            <button type="button" class="mcp-pill mcp-pill-ochre" onclick="mcpCloseDialog('mcp-gemini-dialog'); mcpOpenBannerMediaPicker();">🖼️ Banner jetzt aus Mediathek wählen</button>
            <button type="button" class="mcp-pill mcp-pill-ghost" onclick="mcpCloseDialog('mcp-gemini-dialog')">Schließen</button>
        </div>
    </div>
</dialog>

<!-- NATIVE <dialog> #3: Geek Command Palette (⌘K / Ctrl+K) -->
<dialog id="mcp-cmd-dialog" class="mcp-dialog mcp-dialog-cmd" closedby="any" aria-labelledby="mcp-cmd-title">
    <div class="mcp-cmd-top">
        <span class="dashicons dashicons-search" aria-hidden="true"></span>
        <h1 id="mcp-cmd-title" class="mcp-sr-only">Command Palette</h1>
        <input type="search" id="mcp-cmd-input" placeholder="Befehl suchen... (z. B. 500, playground, banner, claude, probe, token)" autofocus oninput="mcpFilterCommands(this.value)" />
        <kbd>ESC</kbd>
    </div>
    <ul id="mcp-cmd-list" class="mcp-cmd-list" role="listbox"></ul>
</dialog>

<!-- NATIVE <dialog> #4: 401 Authorization Header Quick-Setup Assistant -->
<dialog id="mcp-quick-token-dialog" class="mcp-dialog" closedby="any" aria-labelledby="mcp-qt-title">
    <div class="mcp-dialog-header">
        <h1 id="mcp-qt-title">🔑 Authorization-Header &amp; Token setzen</h1>
        <button type="button" class="mcp-dialog-close" onclick="mcpCloseDialog('mcp-quick-token-dialog')" aria-label="Schließen">✕</button>
    </div>
    <form id="mcp-quick-token-form" onsubmit="mcpSubmitQuickToken(event)" style="padding:20px 22px;">
        <input type="hidden" id="mcp-qt-id" value="" />
        <div id="mcp-qt-hint-box" class="mcp-auth-hint-box"></div>
        <div class="mcp-form-grid" style="margin-top:14px;">
            <div class="mcp-field">
                <label for="mcp-qt-auth-type">Auth-Typ</label>
                <select id="mcp-qt-auth-type">
                    <option value="bearer">Bearer Token (Authorization: Bearer …)</option>
                    <option value="api_key_header">Custom Header (z. B. x-api-key)</option>
                    <option value="basic">Basic Auth (user:pass)</option>
                </select>
            </div>
            <div class="mcp-field">
                <label for="mcp-qt-auth-header">Header-Name</label>
                <input type="text" id="mcp-qt-auth-header" value="Authorization" />
            </div>
            <div class="mcp-field mcp-field-full">
                <label for="mcp-qt-token">Secret Token / Personal Access Token (z. B. GitHub PAT <code>ghp_…</code> oder <code>github_pat_…</code>)</label>
                <input type="password" id="mcp-qt-token" required autofocus autocomplete="new-password" placeholder="Token hier einfügen (führendes 'Bearer ' wird automatisch bereinigt)" />
                <small class="mcp-muted">Wird mit AES-256-CBC verschlüsselt in WordPress gespeichert und niemals im Klartext im HTML ausgegeben.</small>
            </div>
            <div class="mcp-field mcp-field-full">
                <label class="mcp-inline-check">
                    <input type="checkbox" id="mcp-qt-autoprobing" checked />
                    Connector aktivieren &amp; sofort testen (MCP Handshake + Tool Discovery)
                </label>
            </div>
        </div>
        <div class="mcp-dialog-footer">
            <button type="button" class="mcp-pill mcp-pill-ghost" onclick="mcpCloseDialog('mcp-quick-token-dialog')">Abbrechen</button>
            <button type="submit" class="mcp-pill mcp-pill-mars" id="mcp-qt-submit-btn">🔐 Token speichern &amp; testen</button>
        </div>
    </form>
</dialog>
