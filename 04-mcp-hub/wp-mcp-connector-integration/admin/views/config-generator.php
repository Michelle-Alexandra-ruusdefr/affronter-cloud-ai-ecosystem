<?php
/**
 * Universal AI IDE / MCP Client Config Generator + Built-in WordPress MCP Server & Token Vault
 */

if (!defined('ABSPATH')) {
    exit;
}

$theme       = $ctx['theme'];
$settings    = $ctx['settings'];
$wp_endpoint = rest_url('mcp-connector/v1/mcp');
$initial_cfg = MCP_Connector_Presets::generate_client_config('claude', array(
    'only_active'     => true,
    'include_wp_self' => true,
    'mask_secrets'    => true,
));
?>

<div class="wrap mcp-connector-wrap" data-mcp-theme="<?php echo esc_attr($theme); ?>">
    <?php include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/partials/header-banner.php'; ?>

    <!-- SECTION 1: UNIVERSAL MCP CLIENT CONFIG GENERATOR -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>⚡ Universal MCP Client Config Generator (1-Klick für alle AI-IDEs)</h2>
            <span class="mcp-chip mcp-chip-mars">Zero-Secret-Leak Default: ${ENV_VAR}</span>
        </div>

        <div class="mcp-config-targets" role="tablist" aria-label="Ziel-IDE auswählen">
            <button type="button" class="mcp-cat-pill is-active" data-target="claude" onclick="mcpSelectConfigTarget('claude', this)">Claude Desktop</button>
            <button type="button" class="mcp-cat-pill" data-target="cursor" onclick="mcpSelectConfigTarget('cursor', this)">Cursor (.cursor/mcp.json)</button>
            <button type="button" class="mcp-cat-pill" data-target="vscode" onclick="mcpSelectConfigTarget('vscode', this)">VS Code / GitHub Copilot</button>
            <button type="button" class="mcp-cat-pill" data-target="antigravity" onclick="mcpSelectConfigTarget('antigravity', this)">Google Antigravity / Gemini</button>
            <button type="button" class="mcp-cat-pill" data-target="windsurf" onclick="mcpSelectConfigTarget('windsurf', this)">Windsurf / Cline / Generic</button>
            <button type="button" class="mcp-cat-pill" data-target="docker-env" onclick="mcpSelectConfigTarget('docker-env', this)">Docker / .env Snippet</button>
        </div>

        <div class="mcp-config-options-row">
            <label class="mcp-inline-check">
                <input type="checkbox" id="mcp-cfg-only-active" checked onchange="mcpRefreshGeneratedConfig()" />
                Nur aktive Connectors einschließen
            </label>
            <label class="mcp-inline-check">
                <input type="checkbox" id="mcp-cfg-include-wp" checked onchange="mcpRefreshGeneratedConfig()" />
                Diesen WordPress MCP-Server automatisch mit einbinden
            </label>
            <label class="mcp-inline-check">
                <input type="checkbox" id="mcp-cfg-mask-secrets" checked onchange="mcpRefreshGeneratedConfig()" />
                Secrets als <code>${ENV_VAR}</code> Platzhalter maskieren (empfohlen)
            </label>
        </div>

        <div class="mcp-prompt-card">
            <div class="mcp-prompt-head">
                <strong id="mcp-cfg-filename-label">claude_desktop_config.json</strong>
                <div class="mcp-btn-row">
                    <button type="button" class="mcp-pill mcp-pill-small mcp-pill-mars" onclick="mcpCopyText('mcp-cfg-output')">📋 Kopieren</button>
                    <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpDownloadGeneratedConfig()">⬇ Datei herunterladen</button>
                </div>
            </div>
            <textarea id="mcp-cfg-output" rows="15" readonly class="mcp-code-input mcp-terminal-output"><?php echo esc_textarea($initial_cfg); ?></textarea>
        </div>
    </section>

    <!-- SECTION 2: BUILT-IN WORDPRESS MCP SERVER + SCOPED TOKEN VAULT -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>🏠 Built-in WordPress MCP Server (Streamable HTTP JSON-RPC 2.0)</h2>
            <span class="mcp-status-badge <?php echo !empty($settings['enable_wp_mcp_server']) ? 'mcp-status-active' : 'mcp-status-inactive'; ?>">
                <?php echo !empty($settings['enable_wp_mcp_server']) ? 'SERVER ONLINE' : 'DEAKTIVIERT'; ?>
            </span>
        </div>

        <div class="mcp-endpoint-highlight">
            <div>
                <span class="mcp-muted">Live MCP Server Endpoint URL:</span><br />
                <code id="mcp-self-endpoint"><?php echo esc_html($wp_endpoint); ?></code>
            </div>
            <div class="mcp-btn-row">
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpCopyRaw('<?php echo esc_js($wp_endpoint); ?>')">📋 URL kopieren</button>
                <a class="mcp-pill mcp-pill-small mcp-pill-mars" href="<?php echo esc_url(admin_url('admin.php?page=mcp-connector-playground&connector_id=0')); ?>">🧪 Im Playground testen</a>
            </div>
        </div>

        <h3 style="margin-top:20px;">Verfügbare WordPress MCP-Tools (Draft-Only Safe by Design)</h3>
        <div class="mcp-wp-tools-grid">
            <?php foreach ($wp_tools as $t) : ?>
                <div class="mcp-wp-tool-card">
                    <code><?php echo esc_html($t['name']); ?></code>
                    <p><?php echo esc_html($t['description']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Scoped Bearer Token Vault -->
        <h3 style="margin-top:26px;">🔐 Scoped Bearer Token Vault (SHA-256 gehasht)</h3>
        <p class="mcp-muted">Erzeuge dedizierte Tokens für Claude, Cursor, Antigravity oder n8n mit minimalen Rechten (<code>read</code>, <code>draft</code> oder <code>admin</code>). Der Klartext-Token wird aus Sicherheitsgründen nur einmalig angezeigt.</p>

        <div class="mcp-token-create-row">
            <input type="text" id="mcp-token-label" placeholder="Token-Name (z. B. Cursor MacBook Pro)" />
            <select id="mcp-token-scope">
                <option value="read">Scope: read (Nur Lesen &amp; Telemetrie)</option>
                <option value="draft" selected>Scope: draft (Lesen + sichere Entwürfe anlegen)</option>
                <option value="admin">Scope: admin (Vollzugriff inkl. Entwürfe lesen)</option>
            </select>
            <select id="mcp-token-days">
                <option value="30">Läuft ab in 30 Tagen</option>
                <option value="90" selected>Läuft ab in 90 Tagen</option>
                <option value="365">Läuft ab in 365 Tagen</option>
                <option value="0">Kein Ablaufdatum</option>
            </select>
            <button type="button" class="mcp-pill mcp-pill-mars" onclick="mcpCreateServerToken()">🔑 Token erzeugen</button>
        </div>

        <div id="mcp-new-token-banner" class="mcp-secret-reveal" hidden>
            <strong>⚠️ Einmalige Anzeige — jetzt sicher kopieren &amp; speichern:</strong>
            <div style="display:flex;gap:10px;align-items:center;margin-top:8px;flex-wrap:wrap;">
                <code id="mcp-new-token-value" style="font-size:14px;"></code>
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-mars" onclick="mcpCopyElementText('mcp-new-token-value')">📋 Token kopieren</button>
            </div>
        </div>

        <?php if (!empty($tokens)) : ?>
        <div class="mcp-excel-wrapper" style="margin-top:16px;" tabindex="0" role="region" aria-label="MCP Server Tokens">
            <table class="mcp-excel-table">
                <thead>
                    <tr class="mcp-excel-colbar">
                        <th>#</th><th>A · Label</th><th>B · Präfix</th><th>C · Scope</th><th>D · Aufrufe</th><th>E · Ablauf</th><th>F · Aktion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tokens as $i => $tk) : ?>
                    <tr>
                        <th scope="row" class="mcp-excel-rownum"><?php echo intval($i + 1); ?></th>
                        <td><strong><?php echo esc_html($tk->label); ?></strong></td>
                        <td><code><?php echo esc_html($tk->token_prefix); ?></code></td>
                        <td><span class="mcp-chip mcp-chip-navy"><?php echo esc_html(strtoupper($tk->scope)); ?></span></td>
                        <td><?php echo intval($tk->usage_count); ?> <?php if ($tk->last_used_at) echo '<small>(' . esc_html($tk->last_used_at) . ')</small>'; ?></td>
                        <td><?php echo $tk->expires_at ? esc_html($tk->expires_at) : 'Unbegrenzt'; ?></td>
                        <td>
                            <button type="button" class="mcp-pill mcp-pill-small mcp-pill-danger" onclick="mcpRevokeServerToken(<?php echo intval($tk->id); ?>)">Widerrufen</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Windows PowerShell & CLI Bearer-Token Cheatsheet -->
        <div class="mcp-prompt-card" style="margin-top:24px;">
            <div class="mcp-prompt-head">
                <strong>💻 Windows PowerShell / CLI — Bearer-Tokens erstellen &amp; direkt testen</strong>
                <span class="mcp-chip mcp-chip-navy">Copy-Ready für Windows 11</span>
            </div>
            <p class="mcp-muted" style="margin-top:0;">
                <strong>1) Frischen GitHub MCP Bearer-Token per Windows PowerShell (via GitHub CLI):</strong>
            </p>
            <textarea id="mcp-ps-github-cmd" rows="3" readonly class="mcp-code-input">gh auth login --web
gh auth token | Set-Clipboard
Write-Host "Frischer GitHub Bearer-Token liegt in der Zwischenablage!"</textarea>
            <div class="mcp-btn-row" style="margin:6px 0 14px;">
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpCopyText('mcp-ps-github-cmd')">📋 GitHub-CLI-Befehl kopieren</button>
            </div>

            <p class="mcp-muted" style="margin-top:0;">
                <strong>2) Eigenen 256-Bit Bearer-Token für deinen Affronter AI-Workspace per Windows PowerShell erzeugen:</strong>
            </p>
            <textarea id="mcp-ps-gen-cmd" rows="2" readonly class="mcp-code-input">$b = New-Object byte[] 32; [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($b); ("aff_mcp_" + ([BitConverter]::ToString($b) -replace '-','').ToLower()) | Set-Clipboard; Write-Host "Neuer 256-Bit Bearer-Token in Zwischenablage!"</textarea>
            <div class="mcp-btn-row" style="margin-top:6px;">
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-mars" onclick="mcpCopyText('mcp-ps-gen-cmd')">📋 PowerShell-Generator kopieren</button>
            </div>
        </div>
    </section>
</div>
