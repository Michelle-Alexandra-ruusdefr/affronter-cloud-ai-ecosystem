<?php
/**
 * Interactive MCP JSON-RPC 2.0 Playground & Live Tool Inspector
 */

if (!defined('ABSPATH')) {
    exit;
}

$theme       = $ctx['theme'];
$selected_id = isset($_GET['connector_id']) ? intval($_GET['connector_id']) : 0;
?>

<div class="wrap mcp-connector-wrap" data-mcp-theme="<?php echo esc_attr($theme); ?>">
    <?php include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/partials/header-banner.php'; ?>

    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>🧪 Live MCP JSON-RPC 2.0 Playground &amp; Tool-Inspector</h2>
            <span class="mcp-chip mcp-chip-mars">Spec 2025-03-26 · Auto-Logs &amp; Telemetry</span>
        </div>

        <div class="mcp-playground-grid">
            <!-- Left: Request Builder -->
            <div class="mcp-playground-panel">
                <div class="mcp-field">
                    <label for="mcp-pg-connector">Ziel-MCP-Server auswählen</label>
                    <select id="mcp-pg-connector" onchange="mcpPlaygroundConnectorChanged()">
                        <option value="0" <?php selected($selected_id, 0); ?>>
                            🏠 Built-in Affronter WordPress MCP Server (<?php echo esc_html(rest_url('mcp-connector/v1/mcp')); ?>)
                        </option>
                        <?php foreach ($connectors as $c) : ?>
                            <option value="<?php echo intval($c->id); ?>"
                                    data-tools="<?php echo esc_attr($c->discovered_tools ?: '[]'); ?>"
                                    <?php selected($selected_id, intval($c->id)); ?>>
                                <?php echo esc_html($c->name . ' [' . $c->transport . '] — ' . $c->endpoint); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mcp-field">
                    <label>Schnell-Presets (MCP JSON-RPC 2.0 Methoden)</label>
                    <div class="mcp-preset-btn-row">
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpPlaygroundPreset('initialize')">initialize</button>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpPlaygroundPreset('ping')">ping</button>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-mars" onclick="mcpPlaygroundPreset('tools/list')">tools/list</button>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-ochre" onclick="mcpPlaygroundPreset('tools/call')">tools/call</button>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-info" onclick="mcpPlaygroundPreset('resources/list')">resources/list</button>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-info" onclick="mcpPlaygroundPreset('prompts/list')">prompts/list</button>
                    </div>
                </div>

                <div class="mcp-field">
                    <label for="mcp-pg-method">JSON-RPC Method</label>
                    <input type="text" id="mcp-pg-method" value="tools/list" placeholder="tools/list, tools/call, resources/list..." />
                </div>

                <div class="mcp-field">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <label for="mcp-pg-params">JSON Params</label>
                        <button type="button" class="mcp-link-btn" onclick="mcpFormatJsonField('mcp-pg-params')">✨ JSON formatieren</button>
                    </div>
                    <textarea id="mcp-pg-params" rows="9" class="mcp-code-input">{}</textarea>
                </div>

                <div id="mcp-pg-discovered-tools" class="mcp-pg-tools-box"></div>

                <div class="mcp-btn-row" style="margin-top:14px;">
                    <button type="button" class="mcp-pill mcp-pill-mars" id="mcp-pg-run-btn" onclick="mcpRunPlayground()">
                        ▶ JSON-RPC Request ausführen
                    </button>
                    <button type="button" class="mcp-pill mcp-pill-navy" onclick="mcpCopyText('mcp-pg-curl')">
                        📋 Als cURL kopieren
                    </button>
                </div>
            </div>

            <!-- Right: Live Response Inspector -->
            <div class="mcp-playground-panel">
                <div class="mcp-pg-status-bar">
                    <span id="mcp-pg-http-badge" class="mcp-chip mcp-chip-navy">Bereit</span>
                    <span id="mcp-pg-latency-badge" class="mcp-chip mcp-chip-ochre">— ms</span>
                    <button type="button" class="mcp-pill mcp-pill-small mcp-pill-info" onclick="mcpCopyText('mcp-pg-output')">📋 Response kopieren</button>
                </div>

                <label for="mcp-pg-output">Antwort-Payload (JSON-RPC 2.0)</label>
                <textarea id="mcp-pg-output" rows="13" readonly class="mcp-code-input mcp-terminal-output">// Wähle links einen MCP-Server (z. B. den Built-in WordPress MCP Server) und klicke auf „JSON-RPC Request ausführen“.</textarea>

                <label for="mcp-pg-curl" style="margin-top:12px;display:block;">Generierter cURL-Befehl (Secrets maskiert)</label>
                <textarea id="mcp-pg-curl" rows="4" readonly class="mcp-code-input"></textarea>
            </div>
        </div>
    </section>
</div>
