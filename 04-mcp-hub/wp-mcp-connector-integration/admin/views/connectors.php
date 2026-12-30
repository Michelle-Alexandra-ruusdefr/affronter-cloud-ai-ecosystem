<?php
/**
 * Connectors Fleet Manager (Server-Side Paginated for 30,000+ Connectors & 401 Token Quick-Setup)
 * + 30,000 Curated MCP Connectors & Cloud Productivity Integrations (30 Shards x 1,000, Chunked Bulk SQL Install)
 */

if (!defined('ABSPATH')) {
    exit;
}

$theme   = $ctx['theme'];
$cat_sum = $ctx['catalog_summary'];
?>

<div class="wrap mcp-connector-wrap" data-mcp-theme="<?php echo esc_attr($theme); ?>">
    <?php include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/partials/header-banner.php'; ?>

    <!-- FLEET TOOLBAR (Server-Side Paginated up to 30,000+ Connectors) -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>🔌 Installierte MCP-Connectors (<span id="mcp-fleet-count"><?php echo number_format_i18n(intval($total_fleet ?? count($connectors))); ?></span>)</h2>
            <div class="mcp-btn-row">
                <button type="button" class="mcp-pill mcp-pill-mars" onclick="mcpOpenAddConnector()">+ Neuer Connector</button>
                <button type="button" class="mcp-pill mcp-pill-ochre" onclick="mcpTestAllConnectors()">⚡ Aktive testen (Chunked)</button>
                <button type="button" class="mcp-pill mcp-pill-navy" onclick="mcpExportBundle()">⬇ Export JSON</button>
                <button type="button" class="mcp-pill mcp-pill-info" onclick="mcpToggleImportBox()">⬆ Import JSON / mcpServers</button>
            </div>
        </div>

        <div id="mcp-import-box" class="mcp-import-panel" hidden>
            <h3>📦 Import aus Affronter Bundle JSON, <code>claude_desktop_config.json</code>, <code>.cursor/mcp.json</code> oder <code>.vscode/mcp.json</code></h3>
            <textarea id="mcp-import-textarea" rows="6" class="mcp-code-input" placeholder='{"mcpServers": {"cloudflare-docs": {"url": "https://docs.mcp.cloudflare.com/mcp"}}}'></textarea>
            <div class="mcp-btn-row" style="margin-top:10px;">
                <button type="button" class="mcp-pill mcp-pill-mars mcp-pill-small" onclick="mcpRunImportBundle()">Import starten</button>
                <button type="button" class="mcp-pill mcp-pill-ghost mcp-pill-small" onclick="mcpToggleImportBox()">Schließen</button>
            </div>
        </div>

        <!-- Server-Side Filter, Pagination & Bulk Bar -->
        <div class="mcp-filter-bar">
            <label class="mcp-inline-check" style="margin-right:4px;">
                <input type="checkbox" id="mcp-select-all-visible" onchange="mcpToggleSelectAllVisible(this.checked)" />
                Seite markieren
            </label>
            <input type="search" id="mcp-fleet-search" placeholder="Alle 30.000+ installierten Connectors durchsuchen…" oninput="mcpDebouncedFleet()" />
            <select id="mcp-fleet-transport" onchange="mcpLoadFleet(1)">
                <option value="all">Alle Transports</option>
                <option value="streamable-http">Streamable HTTP</option>
                <option value="sse">SSE</option>
                <option value="rest">REST</option>
                <option value="stdio-bridge">STDIO Bridge</option>
                <option value="webhook">Webhook</option>
            </select>
            <select id="mcp-fleet-status" onchange="mcpLoadFleet(1)">
                <option value="all">Alle Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="pending">Pending</option>
                <option value="maintenance">Maintenance</option>
            </select>
            <select id="mcp-fleet-auth" onchange="mcpLoadFleet(1)">
                <option value="all">Alle Auth-Zustände</option>
                <option value="missing">🔑 Token fehlt (401)</option>
                <option value="configured">🔐 Token gesetzt</option>
                <option value="none">No-Auth (Free)</option>
            </select>
            <select id="mcp-fleet-pagesize" onchange="mcpLoadFleet(1)">
                <option value="25" selected>25 / Seite</option>
                <option value="50">50 / Seite</option>
                <option value="100">100 / Seite</option>
                <option value="250">250 / Seite</option>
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

        <!-- Installed Connectors List (Server-Side Paginated Page 1 rendered initially) -->
        <div class="mcp-connectors-list" id="mcp-connectors-list">
            <?php if (!empty($connectors)) : ?>
                <?php foreach ($connectors as $c) :
                    $tools       = json_decode($c->discovered_tools ?? '[]', true) ?: array();
                    $resources   = json_decode($c->discovered_resources ?? '[]', true) ?: array();
                    $prompts     = json_decode($c->discovered_prompts ?? '[]', true) ?: array();
                    $masked_key  = MCP_Connector_Database::mask_secret($c->api_key ?? '');
                    $has_key     = ($masked_key !== '');
                    $needs_token = (($c->auth_type ?? 'none') !== 'none') && !$has_key;
                ?>
                <article class="mcp-connector-item <?php echo $needs_token ? 'mcp-needs-token' : ''; ?>" data-id="<?php echo intval($c->id); ?>">
                    <div class="mcp-connector-select">
                        <input type="checkbox" class="mcp-bulk-checkbox" value="<?php echo intval($c->id); ?>" aria-label="Connector <?php echo esc_attr($c->name); ?> auswählen" />
                    </div>
                    <div class="mcp-connector-info">
                        <div class="mcp-connector-title-row">
                            <h4><?php echo esc_html($c->name); ?></h4>
                            <span class="mcp-chip mcp-chip-mars"><?php echo esc_html($c->type); ?></span>
                            <span class="mcp-chip mcp-chip-navy"><?php echo esc_html($c->transport); ?></span>
                            <span class="mcp-chip mcp-chip-info"><?php echo esc_html($c->environment); ?></span>
                            <?php if ($needs_token) : ?>
                                <button type="button" class="mcp-chip mcp-chip-warning mcp-token-cta"
                                        onclick="mcpOpenQuickToken(<?php echo intval($c->id); ?>, '<?php echo esc_js($c->name); ?>', '<?php echo esc_js($c->auth_type); ?>', '<?php echo esc_js($c->auth_header ?: 'Authorization'); ?>', '<?php echo esc_js($c->endpoint); ?>')">
                                    ⚠️ Token fehlt (401) — jetzt setzen
                                </button>
                            <?php endif; ?>
                            <?php if (!empty($c->is_public)) : ?>
                                <span class="mcp-chip mcp-chip-ochre">Public</span>
                            <?php endif; ?>
                        </div>

                        <div class="mcp-endpoint-line">
                            <code><?php echo esc_html($c->endpoint); ?></code>
                            <?php if ($has_key) : ?>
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
                    </div>

                    <div class="mcp-connector-status">
                        <span class="mcp-status-badge mcp-status-<?php echo esc_attr($c->status); ?>">
                            <?php echo esc_html(ucfirst($c->status)); ?>
                        </span>
                    </div>

                    <div class="mcp-connector-actions">
                        <?php if (($c->auth_type ?? 'none') !== 'none') : ?>
                            <button type="button" class="mcp-pill mcp-pill-small <?php echo $needs_token ? 'mcp-pill-warning' : 'mcp-pill-ghost'; ?>"
                                    onclick="mcpOpenQuickToken(<?php echo intval($c->id); ?>, '<?php echo esc_js($c->name); ?>', '<?php echo esc_js($c->auth_type); ?>', '<?php echo esc_js($c->auth_header ?: 'Authorization'); ?>', '<?php echo esc_js($c->endpoint); ?>')">
                                🔑 <?php echo $needs_token ? 'Token setzen' : 'Token ändern'; ?>
                            </button>
                        <?php endif; ?>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-ochre" onclick="mcpProbeConnector(<?php echo intval($c->id); ?>, this)">Probe &amp; Discover</button>
                        <a class="mcp-pill mcp-pill-small mcp-pill-info" href="<?php echo esc_url(admin_url('admin.php?page=mcp-connector-playground&connector_id=' . intval($c->id))); ?>">Playground</a>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-<?php echo $c->status === 'active' ? 'warning' : 'success'; ?>"
                                onclick="mcpToggleStatus(<?php echo intval($c->id); ?>, '<?php echo esc_attr($c->status); ?>')">
                            <?php echo $c->status === 'active' ? 'Deaktivieren' : 'Aktivieren'; ?>
                        </button>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpEditConnector(<?php echo intval($c->id); ?>)">Edit</button>
                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-danger" onclick="mcpDeleteConnector(<?php echo intval($c->id); ?>)">Delete</button>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="mcp-empty-state">
                    Noch keine Connectors eingerichtet. Wähle unten aus dem <strong><?php echo number_format_i18n(intval($cat_sum['total'])); ?> MCP-Connectors &amp; Integrationen Mega-Katalog</strong>!
                </div>
            <?php endif; ?>
        </div>
        <div id="mcp-fleet-pagination" class="mcp-pagination-bar"
             data-total="<?php echo intval($total_fleet ?? 0); ?>"
             data-pages="<?php echo intval($fleet_page['total_pages'] ?? 1); ?>"></div>
    </section>

    <!-- 30,000 CURATED MCP CONNECTORS & CLOUD PRODUCTIVITY SHARDED CATALOG (Server-Side Queried!) -->
    <section class="mcp-section" id="blueprints">
        <div class="mcp-section-head">
            <h2>🌌 <?php echo number_format_i18n(intval($cat_sum['total'])); ?> MCP-Connectors &amp; Cloud-Integrationen Hyper-Scale Katalog (<?php echo count($cat_sum['categories']); ?> Shards)</h2>
            <div class="mcp-btn-row">
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-ochre" onclick="mcpInstallBatch('cloud_productivity', '', this)">
                    ☁️ 7 Cloud-Suites (7.000)
                </button>
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-success" onclick="mcpInstallBatch('zero_auth', '', this)">
                    ⚡ <?php echo number_format_i18n(intval($cat_sum['zero_auth'])); ?> Zero-Auth
                </button>
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-mars" onclick="mcpInstallBatch('all_30000', '', this)">
                    🚀 Alle <?php echo number_format_i18n(intval($cat_sum['total'])); ?> installieren
                </button>
            </div>
        </div>

        <div id="mcp-install-progress-bar" class="mcp-batch-result" hidden></div>

        <!-- Server-Side Catalog Search, Auth Filter, Per-Page & Category Batch Install -->
        <div class="mcp-filter-bar">
            <input type="search" id="mcp-cat-search" placeholder="Alle 30.000 MCP-Server &amp; Cloud-Integrationen durchsuchen (z. B. aws, bedrock, copilot, gemini, slack, jira, claude, chatgpt, mars)…" oninput="mcpDebouncedCatalog()" />
            <select id="mcp-cat-auth-filter" onchange="mcpQueryCatalog(1)">
                <option value="all">Alle Auth-Arten (<?php echo number_format_i18n(intval($cat_sum['total'])); ?>)</option>
                <option value="none">✅ Ohne Auth / Sofort testbar (<?php echo number_format_i18n(intval($cat_sum['zero_auth'])); ?>)</option>
                <option value="auth">🔑 Mit Auth-Token / API-Key (<?php echo number_format_i18n(intval($cat_sum['total'] - $cat_sum['zero_auth'])); ?>)</option>
            </select>
            <select id="mcp-cat-transport-filter" onchange="mcpQueryCatalog(1)">
                <option value="all">Alle Transports</option>
                <option value="streamable-http">Streamable HTTP (MCP)</option>
                <option value="sse">SSE (MCP)</option>
                <option value="stdio-bridge">STDIO Bridge (Local/IDE)</option>
                <option value="rest">REST API</option>
                <option value="webhook">Webhook</option>
            </select>
            <select id="mcp-cat-pagesize" onchange="mcpQueryCatalog(1)">
                <option value="24" selected>24 / Seite</option>
                <option value="60">60 / Seite</option>
                <option value="120">120 / Seite</option>
                <option value="250">250 / Seite</option>
            </select>
            <button type="button" id="mcp-cat-install-category-btn" class="mcp-pill mcp-pill-small mcp-pill-ochre" hidden onclick="mcpInstallCurrentCategory(this)">
                📦 Ganzen Shard installieren (1.000)
            </button>
            <button type="button" id="mcp-cat-install-selected-btn" class="mcp-pill mcp-pill-small mcp-pill-navy" hidden onclick="mcpInstallSelectedCatalog(this)">
                ✓ Ausgewählte installieren (<span id="mcp-cat-sel-count">0</span>)
            </button>
        </div>

        <!-- 30 Sharded Category Pills (1,000 Connectors Each = 30,000!) + 7 Flagship Cloud Suites Meta-Pill -->
        <div class="mcp-category-pills" id="mcp-catalog-cat-pills" role="group" aria-label="30 Katalog-Shards">
            <button type="button" class="mcp-cat-pill is-active" data-cat="all" onclick="mcpSelectCatalogCategory('all', this)">
                Alle (<?php echo number_format_i18n(intval($cat_sum['total'])); ?>)
            </button>
            <button type="button" class="mcp-cat-pill" data-cat="cloud_productivity" onclick="mcpSelectCatalogCategory('cloud_productivity', this)">
                ☁️ 7 Flagship Cloud-Suites (7.000)
            </button>
            <?php foreach ($cat_sum['categories'] as $cname => $ccount) : ?>
                <button type="button" class="mcp-cat-pill" data-cat="<?php echo esc_attr($cname); ?>" onclick="mcpSelectCatalogCategory('<?php echo esc_js($cname); ?>', this)">
                    <?php echo esc_html($cname); ?> (<?php echo number_format_i18n(intval($ccount)); ?>)
                </button>
            <?php endforeach; ?>
        </div>

        <div id="mcp-catalog-status-line" class="mcp-muted" style="margin-bottom:12px;">Lade 30.000-Connector Sharded Katalog…</div>
        <div class="mcp-blueprint-grid" id="mcp-blueprint-grid"></div>
        <div id="mcp-catalog-pagination" class="mcp-pagination-bar"></div>
    </section>
</div>
