<?php
/**
 * Command Center Dashboard View v2.0.0
 * Features: Full-Width 1400×650 Computing-Planet Banner, Affronter Mars Sol Dashboard (Row 1: 5 Mars Cards,
 * Row 2: 5 Live MCP Telemetry Cards), 10 Live World Clocks, Mars-Palette Excel Connector Matrix, Quick Actions & Live Feed.
 */

if (!defined('ABSPATH')) {
    exit;
}

$lang  = $ctx['lang'];
$theme = $ctx['theme'];
?>

<div class="wrap mcp-connector-wrap" data-mcp-theme="<?php echo esc_attr($theme); ?>">
    <?php include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/partials/header-banner.php'; ?>

    <!-- ROW 1: Affronter Signature Mars & Solar System Magic Cards (5-column grid) -->
    <section class="mcp-mars-row" aria-label="Mars Sol Astronomie Telemetrie">
        <div class="mcp-mars-card">
            <div class="mcp-mars-card-kicker">MARS SOL DATE &amp; MTC</div>
            <div class="mcp-mars-card-value" id="mcp-msd-live">MSD —</div>
            <div class="mcp-mars-card-sub" id="mcp-mtc-live">--:--:-- MTC</div>
        </div>
        <div class="mcp-mars-card">
            <div class="mcp-mars-card-kicker">PLANET MARS</div>
            <div class="mcp-mars-card-value">24h 39m 35s</div>
            <div class="mcp-mars-card-sub">1 Sol · −63 °C Avg</div>
        </div>
        <div class="mcp-mars-card">
            <div class="mcp-mars-card-kicker">ORBIT &amp; GRAVITY</div>
            <div class="mcp-mars-card-value">1.524 AU · 0.38g</div>
            <div class="mcp-mars-card-sub">3.1–22.4 Light-Min · 668.6 Sols/Yr</div>
        </div>
        <div class="mcp-mars-card">
            <div class="mcp-mars-card-kicker">SOLAR SYSTEM (8 PLANETS)</div>
            <div class="mcp-mars-card-value">0.39 → 30.07 AU</div>
            <div class="mcp-mars-card-sub">Mercury · Earth 1.00 · Mars 1.52 · Neptune</div>
        </div>
        <div class="mcp-mars-card mcp-mars-card-vision">
            <div class="mcp-mars-card-kicker">AFFRONTER VISION</div>
            <div class="mcp-mars-card-value">Computing Planet Mars</div>
            <div class="mcp-mars-card-sub">3.721 m/s² · Olympus Mons 21.9 km</div>
        </div>
    </section>

    <!-- ROW 2: 5 Live MCP Operational & Zero-Trust Telemetry Magic Cards -->
    <section class="mcp-dashboard-grid mcp-grid-5" aria-label="Live MCP Telemetrie">
        <div class="mcp-magic-card mcp-card-mars" onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=mcp-connector-list')); ?>'">
            <div class="mcp-card-icon"><span class="dashicons dashicons-admin-plugins"></span></div>
            <div class="mcp-card-content">
                <h3 id="mcp-active-connectors"><?php echo intval($stats['active_connectors']); ?> / <?php echo intval($stats['total_connectors']); ?></h3>
                <p><?php echo esc_html(MCP_Connector_I18n::t('active_connectors', $lang)); ?></p>
            </div>
            <div class="mcp-card-footer">
                <span class="mcp-chip mcp-chip-mars"><?php echo intval($stats['healthy_connectors']); ?> Healthy</span>
            </div>
        </div>

        <div class="mcp-magic-card mcp-card-navy" onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=mcp-connector-playground')); ?>'">
            <div class="mcp-card-icon"><span class="dashicons dashicons-hammer"></span></div>
            <div class="mcp-card-content">
                <h3 id="mcp-discovered-tools"><?php echo intval($stats['discovered_tools']); ?></h3>
                <p><?php echo esc_html(MCP_Connector_I18n::t('discovered_tools', $lang)); ?></p>
            </div>
            <div class="mcp-card-footer">
                <span class="mcp-chip mcp-chip-navy"><?php echo intval($stats['discovered_resources']); ?> Res · <?php echo intval($stats['discovered_prompts']); ?> Prompts</span>
            </div>
        </div>

        <div class="mcp-magic-card mcp-card-ochre" onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=mcp-connector-stats')); ?>'">
            <div class="mcp-card-icon"><span class="dashicons dashicons-chart-line"></span></div>
            <div class="mcp-card-content">
                <h3 id="mcp-today-requests"><?php echo intval($stats['total_requests']); ?></h3>
                <p><?php echo esc_html(MCP_Connector_I18n::t('requests_today', $lang)); ?></p>
            </div>
            <div class="mcp-card-footer">
                <span class="mcp-chip mcp-chip-ochre" id="mcp-avg-latency"><?php echo esc_html($stats['avg_response_time']); ?> ms Avg</span>
            </div>
        </div>

        <div class="mcp-magic-card mcp-card-success">
            <div class="mcp-card-icon"><span class="dashicons dashicons-yes-alt"></span></div>
            <div class="mcp-card-content">
                <h3 id="mcp-success-rate"><?php echo esc_html($stats['success_rate']); ?>%</h3>
                <p><?php echo esc_html(MCP_Connector_I18n::t('success_rate', $lang)); ?></p>
            </div>
            <div class="mcp-card-footer">
                <span class="mcp-chip mcp-chip-success" id="mcp-status-chip">
                    <?php echo esc_html(MCP_Connector_I18n::t('healthy', $lang)); ?>
                </span>
            </div>
        </div>

        <div class="mcp-magic-card mcp-card-cyan" onclick="location.href='<?php echo esc_url(admin_url('admin.php?page=mcp-connector-configs')); ?>'">
            <div class="mcp-card-icon"><span class="dashicons dashicons-shield"></span></div>
            <div class="mcp-card-content">
                <h3><?php echo !empty($ctx['settings']['enable_wp_mcp_server']) ? 'ONLINE' : 'OFF'; ?></h3>
                <p>Zero-Trust WP MCP Server</p>
            </div>
            <div class="mcp-card-footer">
                <span class="mcp-chip mcp-chip-info">
                    <?php echo empty($ctx['settings']['allow_local_endpoints']) ? 'SSRF Guard ON' : 'Local Dev Mode'; ?>
                </span>
            </div>
        </div>
    </section>

    <!-- 10 LIVE WORLD CLOCKS STRIP (Affronter Signature) -->
    <section class="mcp-section mcp-clocks-section" aria-label="10 Live Weltuhren">
        <div class="mcp-section-head">
            <h2>🌍 <?php echo esc_html(MCP_Connector_I18n::t('world_clocks_title', $lang)); ?></h2>
            <span class="mcp-chip mcp-chip-ochre">Live 1s Sync · IANA Timezones</span>
        </div>
        <div id="mcp-world-clocks" class="mcp-clocks-grid"></div>
    </section>

    <!-- QUICK POWER-USER ACTIONS -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>⚡ <?php echo esc_html(MCP_Connector_I18n::t('quick_actions', $lang)); ?></h2>
            <span class="mcp-muted">Tipp: Drücke <kbd>⌘K</kbd> oder <kbd>Ctrl+K</kbd> für die Geek-Befehlspalette</span>
        </div>
        <div class="mcp-actions-grid">
            <button type="button" class="mcp-action-button mcp-action-mars" onclick="mcpOpenAddConnector()">
                <span class="dashicons dashicons-plus-alt"></span>
                <?php echo esc_html(MCP_Connector_I18n::t('add_connector', $lang)); ?>
            </button>
            <button type="button" class="mcp-action-button mcp-action-ochre" id="mcp-btn-test-all" onclick="mcpTestAllConnectors()">
                <span class="dashicons dashicons-update-alt"></span>
                <?php echo esc_html(MCP_Connector_I18n::t('test_all', $lang)); ?>
            </button>
            <a href="<?php echo esc_url(admin_url('admin.php?page=mcp-connector-playground')); ?>" class="mcp-action-button mcp-action-navy">
                <span class="dashicons dashicons-editor-code"></span>
                <?php echo esc_html(MCP_Connector_I18n::t('open_playground', $lang)); ?>
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=mcp-connector-configs')); ?>" class="mcp-action-button mcp-action-info">
                <span class="dashicons dashicons-media-code"></span>
                <?php echo esc_html(MCP_Connector_I18n::t('export_configs', $lang)); ?>
            </a>
            <button type="button" class="mcp-action-button mcp-action-success" onclick="mcpRefreshStats(true)">
                <span class="dashicons dashicons-chart-bar"></span>
                <?php echo esc_html(MCP_Connector_I18n::t('refresh_stats', $lang)); ?>
            </button>
            <button type="button" class="mcp-action-button mcp-action-mars" onclick="mcpOpenGeminiModal()">
                <span class="dashicons dashicons-format-image"></span>
                1400×650 Gemini Banner
            </button>
        </div>
        <div id="mcp-batch-probe-bar" class="mcp-batch-result" hidden></div>
    </section>

    <!-- 30,000 MCP CONNECTORS & CLOUD PRODUCTIVITY SHARDED HYPER-SCALE LAUNCHPAD -->
    <?php $cat_sum = $ctx['catalog_summary']; ?>
    <section class="mcp-section mcp-catalog-launchpad">
        <div class="mcp-section-head">
            <h2>🌌 <?php echo number_format_i18n(intval($cat_sum['total'])); ?> MCP-Connectors &amp; Cloud-Integrationen — Hyper-Scale Katalog (<?php echo count($cat_sum['categories']); ?> Shards)</h2>
            <span class="mcp-chip mcp-chip-mars"><?php echo number_format_i18n(intval($cat_sum['zero_auth'])); ?> Zero-Auth · 30 Shards</span>
        </div>
        <p class="mcp-muted" style="margin-top:0;">
            Premiere für deinen AI-Workspace auf <strong>affronter-group.com</strong>: <strong>30-Shard Streaming-Engine (&lt; 4 MB RAM)</strong> + High-Speed Bulk-SQL für <strong><?php echo number_format_i18n(intval($cat_sum['total'])); ?> kuratierte MCP-Server &amp; Cloud-Integrationen</strong> — inkl. <strong>7.000 Flagship Cloud-Productivity Connectors</strong> (AWS, Microsoft 365/Azure/Copilot, Google Cloud/Workspace/Gemini, Slack, Atlassian, Claude.ai, ChatGPT), <?php echo number_format_i18n(intval($cat_sum['zero_auth'])); ?> Zero-Auth-Integrationen &amp; <?php echo number_format_i18n(intval($cat_sum['mcp_native'] ?? 0)); ?> nativen MCP-Modulen.
        </p>
        <div class="mcp-btn-row" style="margin-top:12px;">
            <a href="<?php echo esc_url(admin_url('admin.php?page=mcp-connector-list#blueprints')); ?>" class="mcp-pill mcp-pill-mars">
                🔎 Alle <?php echo number_format_i18n(intval($cat_sum['total'])); ?> Connectors durchsuchen
            </a>
            <button type="button" class="mcp-pill mcp-pill-ochre" onclick="mcpInstallBatch('cloud_productivity', '', this)">
                ☁️ 7 Cloud-Suites installieren (7.000)
            </button>
            <button type="button" class="mcp-pill mcp-pill-success" onclick="mcpInstallBatch('zero_auth', '', this)">
                ⚡ <?php echo number_format_i18n(intval($cat_sum['zero_auth'])); ?> Zero-Auth installieren
            </button>
            <button type="button" class="mcp-pill mcp-pill-navy" onclick="mcpInstallBatch('all_30000', '', this)">
                🚀 Alle <?php echo number_format_i18n(intval($cat_sum['total'])); ?> installieren
            </button>
        </div>
        <div id="mcp-install-progress-bar" class="mcp-batch-result" hidden></div>
    </section>

    <!-- MARS-PALETTE EXCEL-STYLE CONNECTOR MATRIX (Server-Side Paginated for 30,000+ Connectors) -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>📊 MCP-Flotten-Matrix (<span id="mcp-dash-total-count"><?php echo number_format_i18n(intval($total_fleet ?? count($connectors))); ?></span> installiert · Mars-Ocker Excel-Ansicht)</h2>
            <div class="mcp-btn-row">
                <input type="search" id="mcp-dash-search" placeholder="Alle 30.000+ durchsuchen…" oninput="mcpDebouncedDashMatrix()" style="padding:6px 12px;border-radius:999px;border:1px solid var(--mcp-border);background:var(--mcp-surface-alt);color:var(--mcp-text);font-size:12px;min-width:210px;" />
                <select id="mcp-dash-pagesize" onchange="mcpLoadDashMatrix(1)" style="padding:6px 10px;border-radius:999px;border:1px solid var(--mcp-border);background:var(--mcp-surface-alt);color:var(--mcp-text);font-size:12px;">
                    <option value="25" selected>25 / Seite</option>
                    <option value="50">50 / Seite</option>
                    <option value="100">100 / Seite</option>
                    <option value="250">250 / Seite</option>
                </select>
                <a href="<?php echo esc_url(admin_url('admin.php?page=mcp-connector-list')); ?>" class="mcp-pill mcp-pill-small mcp-pill-navy">Flotten-Manager &amp; 30.000-Katalog →</a>
            </div>
        </div>

        <div class="mcp-excel-wrapper" tabindex="0" role="region" aria-labelledby="mcp-fleet-caption">
            <table class="mcp-excel-table" id="mcp-dash-matrix-table">
                <caption id="mcp-fleet-caption" class="mcp-sr-only">Übersicht konfigurierter MCP Connectors</caption>
                <thead>
                    <tr class="mcp-excel-colbar">
                        <th>#</th><th>A · Connector</th><th>B · Transport</th><th>C · Auth &amp; Env</th><th>D · Health &amp; Latenz</th><th>E · MCP Capabilities</th><th>F · Aktionen</th>
                    </tr>
                </thead>
                <tbody id="mcp-dash-matrix-body">
                    <?php if (!empty($connectors)) : ?>
                        <?php foreach ($connectors as $idx => $c) :
                            $tools = json_decode($c->discovered_tools ?? '[]', true);
                            $tcnt  = is_array($tools) ? count($tools) : 0;
                            $has_key = trim(MCP_Connector_Database::decrypt_secret($c->api_key ?? '')) !== '';
                            $needs_token = (($c->auth_type ?? 'none') !== 'none') && !$has_key;
                        ?>
                        <tr class="mcp-dash-row" data-id="<?php echo intval($c->id); ?>">
                            <th scope="row" class="mcp-excel-rownum"><?php echo intval($idx + 1); ?></th>
                            <td>
                                <strong><?php echo esc_html($c->name); ?></strong>
                                <div class="mcp-mono-small"><?php echo esc_html($c->endpoint); ?></div>
                            </td>
                            <td>
                                <span class="mcp-chip mcp-chip-navy"><?php echo esc_html($c->transport); ?></span>
                                <span class="mcp-chip mcp-chip-ochre"><?php echo esc_html($c->type); ?></span>
                            </td>
                            <td>
                                <span class="mcp-chip mcp-chip-info"><?php echo esc_html($c->environment); ?></span>
                                <?php if ($needs_token) : ?>
                                    <button type="button" class="mcp-chip mcp-chip-warning mcp-token-cta"
                                            onclick="mcpOpenQuickToken(<?php echo intval($c->id); ?>, '<?php echo esc_js($c->name); ?>', '<?php echo esc_js($c->auth_type); ?>', '<?php echo esc_js($c->auth_header ?: 'Authorization'); ?>', '<?php echo esc_js($c->endpoint); ?>')">
                                        🔑 Token fehlt
                                    </button>
                                <?php elseif (($c->auth_type ?? 'none') === 'none') : ?>
                                    <span class="mcp-chip mcp-chip-success">No-Auth</span>
                                <?php else : ?>
                                    <span class="mcp-chip mcp-chip-success">🔐 Auth OK</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="mcp-status-badge mcp-health-<?php echo esc_attr($c->health_status); ?>"><?php echo esc_html($c->health_status); ?></span>
                                <?php if ($c->last_latency_ms > 0) : ?>
                                    <span class="mcp-latency-tag"><?php echo esc_html(round($c->last_latency_ms)); ?> ms</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo intval($tcnt); ?></strong> Tools ·
                                <span class="mcp-status-badge mcp-status-<?php echo esc_attr($c->status); ?>"><?php echo esc_html($c->status); ?></span>
                            </td>
                            <td>
                                <div class="mcp-btn-row">
                                    <?php if ($needs_token) : ?>
                                        <button type="button" class="mcp-pill mcp-pill-small mcp-pill-warning"
                                                onclick="mcpOpenQuickToken(<?php echo intval($c->id); ?>, '<?php echo esc_js($c->name); ?>', '<?php echo esc_js($c->auth_type); ?>', '<?php echo esc_js($c->auth_header ?: 'Authorization'); ?>', '<?php echo esc_js($c->endpoint); ?>')">
                                            🔑 Token
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="mcp-pill mcp-pill-small mcp-pill-ochre" onclick="mcpProbeConnector(<?php echo intval($c->id); ?>, this)">Probe</button>
                                    <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpEditConnector(<?php echo intval($c->id); ?>)">Edit</button>
                                    <a class="mcp-pill mcp-pill-small mcp-pill-mars" href="<?php echo esc_url(admin_url('admin.php?page=mcp-connector-playground&connector_id=' . intval($c->id))); ?>">Run</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr><td colspan="7" style="text-align:center;padding:28px;">Noch keine Connectors installiert — klicke oben auf <strong>☁️ 7 Cloud-Suites (7.000)</strong>, <strong>⚡ Zero-Auth (6.000)</strong> oder <strong>🚀 Alle 30.000 installieren</strong>!</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div id="mcp-dash-pagination" class="mcp-pagination-bar"
             data-total="<?php echo intval($total_fleet ?? 0); ?>"
             data-pages="<?php echo intval($fleet_page['total_pages'] ?? 1); ?>"></div>
    </section>

    <!-- RECENT LIVE AUDIT STREAM -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>🛰️ Live-Protokoll (Letzte MCP-Aufrufe)</h2>
            <a href="<?php echo esc_url(admin_url('admin.php?page=mcp-connector-stats')); ?>" class="mcp-pill mcp-pill-small mcp-pill-info">Vollständige Telemetrie &amp; Logs →</a>
        </div>
        <?php if (!empty($logs)) : ?>
            <div class="mcp-log-mini-list">
                <?php foreach ($logs as $log) : ?>
                    <div class="mcp-log-mini-item <?php echo $log->success ? 'is-ok' : 'is-err'; ?>">
                        <span class="mcp-chip <?php echo $log->direction === 'inbound' ? 'mcp-chip-mars' : 'mcp-chip-navy'; ?>"><?php echo esc_html(strtoupper($log->direction)); ?></span>
                        <strong><?php echo esc_html($log->connector_name ?: 'MCP'); ?></strong>
                        <code><?php echo esc_html($log->method); ?></code>
                        <span>HTTP <?php echo intval($log->http_status); ?> · <?php echo esc_html($log->latency_ms); ?> ms</span>
                        <span class="mcp-muted"><?php echo esc_html($log->created_at); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <p class="mcp-muted">Noch keine Requests protokolliert. Teste einen Connector oder nutze den JSON-RPC Playground!</p>
        <?php endif; ?>
    </section>
</div>
