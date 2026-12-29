<?php
/**
 * Connectors Fleet Manager + 20+ Geek Blueprint Gallery + JSON/mcpServers Importer
 */

if (!defined('ABSPATH')) {
    exit;
}

$theme = $ctx['theme'];
$categories = array_values(array_unique(array_map(function($b) { return $b['category']; }, $blueprints)));
?>

<div class="wrap mcp-connector-wrap" data-mcp-theme="<?php echo esc_attr($theme); ?>">
    <?php include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/partials/header-banner.php'; ?>

    <!-- FLEET TOOLBAR -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>🔌 Konfigurierte MCP-Connectors (<?php echo count($connectors); ?>)</h2>
            <div class="mcp-btn-row">
                <button type="button" class="mcp-pill mcp-pill-mars" onclick="mcpOpenAddConnector()">+ Neuer Connector</button>
                <button type="button" class="mcp-pill mcp-pill-ochre" onclick="mcpTestAllConnectors()">⚡ Alle testen</button>
                <button type="button" class="mcp-pill mcp-pill-navy" onclick="mcpExportBundle()">⬇ Export JSON</button>
                <button type="button" class="mcp-pill mcp-pill-info" onclick="mcpToggleImportBox()">⬆ Import JSON / mcpServers</button>
            </div>
        </div>

        <!-- Collapsible JSON / Claude / Cursor / VS Code Importer -->
        <div id="mcp-import-box" class="mcp-import-panel" hidden>
            <h3>📦 Import aus Affronter Bundle JSON, <code>claude_desktop_config.json</code>, <code>.cursor/mcp.json</code> oder <code>.vscode/mcp.json</code></h3>
            <textarea id="mcp-import-textarea" rows="6" class="mcp-code-input" placeholder='{"mcpServers": {"cloudflare-docs": {"url": "https://docs.mcp.cloudflare.com/mcp"}}}'></textarea>
            <div class="mcp-btn-row" style="margin-top:10px;">
                <button type="button" class="mcp-pill mcp-pill-mars mcp-pill-small" onclick="mcpRunImportBundle()">Import starten</button>
                <button type="button" class="mcp-pill mcp-pill-ghost mcp-pill-small" onclick="mcpToggleImportBox()">Schließen</button>
            </div>
        </div>

        <!-- Filter & Bulk Bar -->
        <div class="mcp-filter-bar">
            <input type="search" id="mcp-fleet-search" placeholder="Suche nach Name, Endpoint, Tag, Typ..." oninput="mcpFilterFleet()" />
            <select id="mcp-fleet-transport" onchange="mcpFilterFleet()">
                <option value="all">Alle Transports</option>
                <option value="streamable-http">Streamable HTTP</option>
                <option value="sse">SSE</option>
                <option value="rest">REST</option>
                <option value="stdio-bridge">STDIO Bridge</option>
                <option value="webhook">Webhook</option>
            </select>
            <select id="mcp-fleet-status" onchange="mcpFilterFleet()">
                <option value="all">Alle Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="pending">Pending</option>
                <option value="maintenance">Maintenance</option>
            </select>

            <div class="mcp-bulk-controls">
                <select id="mcp-bulk-select">
                    <option value="">Bulk-Aktion wählen…</option>
                    <option value="activate">Aktivieren</option>
                    <option value="deactivate">Deaktivieren</option>
                    <option value="reset_circuit">Circuit Breaker zurücksetzen</option>
                    <option value="delete">Dauerhaft löschen</option>
                </select>
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpApplyBulkAction()">Anwenden</button>
            </div>
        </div>

        <div id="mcp-batch-probe-bar" class="mcp-batch-result" hidden></div>

        <!-- Connectors List -->
        <div class="mcp-connectors-list" id="mcp-connectors-list">
            <?php if (!empty($connectors)) : ?>
                <?php foreach ($connectors as $c) :
                    $tools = json_decode($c->discovered_tools ?? '[]', true) ?: array();
                    $resources = json_decode($c->discovered_resources ?? '[]', true) ?: array();
                    $prompts = json_decode($c->discovered_prompts ?? '[]', true) ?: array();
                    $masked_key = MCP_Connector_Database::mask_secret($c->api_key ?? '');
                    $search_blob = strtolower($c->name . ' ' . $c->type . ' ' . $c->endpoint . ' ' . $c->tags . ' ' . $c->description);
                ?>
                <article class="mcp-connector-item"
                         data-id="<?php echo intval($c->id); ?>"
                         data-transport="<?php echo esc_attr($c->transport); ?>"
                         data-status="<?php echo esc_attr($c->status); ?>"
                         data-search="<?php echo esc_attr($search_blob); ?>">
                    <div class="mcp-connector-select">
                        <input type="checkbox" class="mcp-bulk-checkbox" value="<?php echo intval($c->id); ?>" aria-label="Connector <?php echo esc_attr($c->name); ?> auswählen" />
                    </div>
                    <div class="mcp-connector-info">
                        <div class="mcp-connector-title-row">
                            <h4><?php echo esc_html($c->name); ?></h4>
                            <span class="mcp-chip mcp-chip-mars"><?php echo esc_html($c->type); ?></span>
                            <span class="mcp-chip mcp-chip-navy"><?php echo esc_html($c->transport); ?></span>
                            <span class="mcp-chip mcp-chip-info"><?php echo esc_html($c->environment); ?></span>
                            <?php if (!empty($c->is_public)) : ?>
                                <span class="mcp-chip mcp-chip-ochre">Public</span>
                            <?php endif; ?>
                        </div>

                        <div class="mcp-endpoint-line">
                            <code><?php echo esc_html($c->endpoint); ?></code>
                            <?php if ($masked_key !== '') : ?>
                                <span class="mcp-key-pill" title="Verschlüsselt gespeichert (AES-256-CBC)">🔐 <?php echo esc_html($masked_key); ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($c->description)) : ?>
                            <p class="mcp-connector-desc"><?php echo esc_html($c->description); ?></p>
                        <?php endif; ?>

                        <div class="mcp-meta-line">
                            <span>Health: <strong class="mcp-health-text-<?php echo esc_attr($c->health_status); ?>"><?php echo esc_html($c->health_status); ?></strong></span>
                            <?php if ($c->last_latency_ms > 0) : ?>
                                <span>· Latenz: <strong><?php echo esc_html(round($c->last_latency_ms)); ?> ms</strong></span>
                            <?php endif; ?>
                            <span>· Tools: <strong><?php echo count($tools); ?></strong> · Res: <strong><?php echo count($resources); ?></strong> · Prompts: <strong><?php echo count($prompts); ?></strong></span>
                            <?php if (!empty($c->last_sync)) : ?>
                                <span>· Zuletzt geprüft: <?php echo esc_html($c->last_sync); ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($tools)) : ?>
                            <details class="mcp-tools-disclosure">
                                <summary>🔧 Entdeckte MCP-Tools anzeigen (<?php echo count($tools); ?>)</summary>
                                <div class="mcp-tool-chips">
                                    <?php foreach ($tools as $tool) : ?>
                                        <span class="mcp-tool-pill" title="<?php echo esc_attr($tool['description'] ?? ''); ?>">
                                            <?php echo esc_html($tool['name'] ?? 'tool'); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        <?php endif; ?>
                    </div>

                    <div class="mcp-connector-status">
                        <span class="mcp-status-badge mcp-status-<?php echo esc_attr($c->status); ?>">
                            <?php echo esc_html(ucfirst($c->status)); ?>
                        </span>
                    </div>

                    <div class="mcp-connector-actions">
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-ochre" onclick="mcpProbeConnector(<?php echo intval($c->id); ?>, this)">
                            Probe &amp; Discover
                        </button>
                        <a class="mcp-pill mcp-pill-small mcp-pill-info" href="<?php echo esc_url(admin_url('admin.php?page=mcp-connector-playground&connector_id=' . intval($c->id))); ?>">
                            Playground
                        </a>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-<?php echo $c->status === 'active' ? 'warning' : 'success'; ?>"
                                onclick="mcpToggleStatus(<?php echo intval($c->id); ?>, '<?php echo esc_attr($c->status); ?>')">
                            <?php echo $c->status === 'active' ? 'Deaktivieren' : 'Aktivieren'; ?>
                        </button>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpEditConnector(<?php echo intval($c->id); ?>)">
                            Edit
                        </button>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-danger" onclick="mcpDeleteConnector(<?php echo intval($c->id); ?>)">
                            Delete
                        </button>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="mcp-empty-state">
                    Noch keine Connectors eingerichtet. Wähle unten einen der 20+ Power-User Blueprints oder klicke auf <strong>+ Neuer Connector</strong>!
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 20+ POWER-USER BLUEPRINT MARKETPLACE -->
    <section class="mcp-section" id="blueprints">
        <div class="mcp-section-head">
            <h2>🚀 Geek MCP Blueprint-Galerie (20+ Ein-Klick-Templates)</h2>
            <span class="mcp-muted">Sofort startklare MCP-Server-Profile für deinen AI-Stack</span>
        </div>

        <div class="mcp-category-pills" role="group" aria-label="Blueprint Kategorien">
            <button type="button" class="mcp-cat-pill is-active" onclick="mcpFilterBlueprints('all', this)">Alle (<?php echo count($blueprints); ?>)</button>
            <?php foreach ($categories as $cat) : ?>
                <button type="button" class="mcp-cat-pill" onclick="mcpFilterBlueprints('<?php echo esc_js($cat); ?>', this)"><?php echo esc_html($cat); ?></button>
            <?php endforeach; ?>
        </div>

        <div class="mcp-blueprint-grid" id="mcp-blueprint-grid">
            <?php foreach ($blueprints as $bp) : ?>
                <div class="mcp-blueprint-card" data-category="<?php echo esc_attr($bp['category']); ?>">
                    <div class="mcp-bp-top">
                        <span class="mcp-chip mcp-chip-ochre"><?php echo esc_html($bp['category']); ?></span>
                        <span class="mcp-chip mcp-chip-navy"><?php echo esc_html($bp['transport']); ?></span>
                    </div>
                    <h3><?php echo esc_html($bp['name']); ?></h3>
                    <p><?php echo esc_html($bp['description']); ?></p>
                    <code class="mcp-bp-endpoint"><?php echo esc_html($bp['endpoint']); ?></code>
                    <div class="mcp-bp-footer">
                        <span class="mcp-muted">Auth: <?php echo esc_html($bp['auth_type']); ?></span>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-mars" onclick="mcpInstallBlueprint('<?php echo esc_js($bp['id']); ?>', this)">
                            + 1-Klick installieren
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
