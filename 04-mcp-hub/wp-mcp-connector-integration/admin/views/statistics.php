<?php
/**
 * Live Telemetry, Interactive SVG Activity Charts, Mars-Excel Breakdown & Audit Log Inspector
 */

if (!defined('ABSPATH')) {
    exit;
}

$theme = $ctx['theme'];
?>

<div class="wrap mcp-connector-wrap" data-mcp-theme="<?php echo esc_attr($theme); ?>">
    <?php include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/partials/header-banner.php'; ?>

    <!-- KPI MAGIC CARDS -->
    <section class="mcp-dashboard-grid mcp-grid-4">
        <div class="mcp-magic-card mcp-card-mars">
            <div class="mcp-card-icon"><span class="dashicons dashicons-chart-bar"></span></div>
            <div class="mcp-card-content">
                <h3 id="stats-total-requests"><?php echo intval($stats['total_requests']); ?></h3>
                <p>Requests heute</p>
            </div>
        </div>
        <div class="mcp-magic-card mcp-card-success">
            <div class="mcp-card-icon"><span class="dashicons dashicons-yes-alt"></span></div>
            <div class="mcp-card-content">
                <h3 id="stats-success-count"><?php echo intval($stats['total_success']); ?></h3>
                <p>Erfolgreiche Calls</p>
            </div>
        </div>
        <div class="mcp-magic-card mcp-card-danger">
            <div class="mcp-card-icon"><span class="dashicons dashicons-dismiss"></span></div>
            <div class="mcp-card-content">
                <h3 id="stats-error-count"><?php echo intval($stats['total_errors']); ?></h3>
                <p>Fehlgeschlagene Calls</p>
            </div>
        </div>
        <div class="mcp-magic-card mcp-card-navy">
            <div class="mcp-card-icon"><span class="dashicons dashicons-clock"></span></div>
            <div class="mcp-card-content">
                <h3 id="stats-avg-response"><?php echo esc_html($stats['avg_response_time']); ?> ms</h3>
                <p>Ø Antwortzeit heute</p>
            </div>
        </div>
    </section>

    <!-- INTERACTIVE ZERO-DEPENDENCY SVG TELEMETRY CHART -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>📈 Request- &amp; Latenz-Telemetrie (Interaktiver SVG-Chart)</h2>
            <div class="mcp-btn-row">
                <select id="mcp-stats-days" onchange="mcpLoadTelemetryChart(this.value)">
                    <option value="7">Letzte 7 Tage</option>
                    <option value="14" selected>Letzte 14 Tage</option>
                    <option value="30">Letzte 30 Tage</option>
                </select>
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-mars" onclick="mcpLoadTelemetryChart(document.getElementById('mcp-stats-days').value)">↻ Aktualisieren</button>
                <button type="button" class="mcp-pill mcp-pill-small mcp-pill-navy" onclick="mcpExportStatsCsv()">⬇ CSV Export</button>
            </div>
        </div>

        <div id="mcp-telemetry-chart-container" class="mcp-chart-box"
             data-initial='<?php echo esc_attr(wp_json_encode($stats['last_7_days'])); ?>'>
        </div>
        <div class="mcp-chart-legend">
            <span><i class="mcp-dot-ok"></i> Erfolg</span>
            <span><i class="mcp-dot-err"></i> Fehler</span>
            <span><i class="mcp-dot-lat"></i> Ø Latenz (ms)</span>
        </div>
    </section>

    <!-- PER-CONNECTOR MARS-EXCEL BREAKDOWN -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>🏆 Connector-Performance Leaderboard (Mars-Palette Excel-Ansicht)</h2>
        </div>
        <?php if (!empty($stats['per_connector'])) : ?>
        <div class="mcp-excel-wrapper" tabindex="0" role="region" aria-label="Connector Performance">
            <table class="mcp-excel-table">
                <thead>
                    <tr class="mcp-excel-colbar">
                        <th>#</th><th>A · Connector</th><th>B · Transport</th><th>C · Requests (14d)</th><th>D · Erfolg / Fehler</th><th>E · Ø Latenz</th><th>F · Health</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats['per_connector'] as $i => $pc) : ?>
                    <tr>
                        <th scope="row" class="mcp-excel-rownum"><?php echo intval($i + 1); ?></th>
                        <td><strong><?php echo esc_html($pc->name); ?></strong></td>
                        <td><span class="mcp-chip mcp-chip-navy"><?php echo esc_html($pc->transport); ?></span></td>
                        <td><strong><?php echo intval($pc->requests); ?></strong></td>
                        <td>
                            <span style="color:#047857;font-weight:700;"><?php echo intval($pc->success); ?> ✓</span> /
                            <span style="color:#b91c1c;font-weight:700;"><?php echo intval($pc->errors); ?> ✕</span>
                        </td>
                        <td><?php echo esc_html(round(floatval($pc->avg_latency ?: $pc->last_latency_ms), 1)); ?> ms</td>
                        <td><span class="mcp-status-badge mcp-health-<?php echo esc_attr($pc->health_status); ?>"><?php echo esc_html($pc->health_status); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else : ?>
            <p class="mcp-muted">Noch keine Connector-Statistiken erfasst.</p>
        <?php endif; ?>
    </section>

    <!-- LIVE AUDIT LOG INSPECTOR -->
    <section class="mcp-section">
        <div class="mcp-section-head">
            <h2>🧾 Live Request &amp; Audit Log (Letzte 60 Einträge · Secrets automatisch geschwärzt)</h2>
            <button type="button" class="mcp-pill mcp-pill-small mcp-pill-danger" onclick="mcpClearLogs()">🗑️ Logs leeren</button>
        </div>

        <?php if (!empty($logs)) : ?>
        <div class="mcp-excel-wrapper" tabindex="0" role="region" aria-label="Audit Logs">
            <table class="mcp-excel-table">
                <thead>
                    <tr class="mcp-excel-colbar">
                        <th>#</th><th>A · Zeit</th><th>B · Richtung</th><th>C · Connector</th><th>D · Methode</th><th>E · HTTP / Latenz</th><th>F · Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $idx => $lg) : ?>
                    <tr>
                        <th scope="row" class="mcp-excel-rownum"><?php echo intval($idx + 1); ?></th>
                        <td class="mcp-mono-small"><?php echo esc_html($lg->created_at); ?></td>
                        <td><span class="mcp-chip <?php echo $lg->direction === 'inbound' ? 'mcp-chip-mars' : 'mcp-chip-navy'; ?>"><?php echo esc_html(strtoupper($lg->direction)); ?></span></td>
                        <td><strong><?php echo esc_html($lg->connector_name); ?></strong></td>
                        <td><code><?php echo esc_html($lg->method); ?></code></td>
                        <td>
                            <span class="mcp-status-badge <?php echo $lg->success ? 'mcp-status-active' : 'mcp-status-inactive'; ?>">
                                HTTP <?php echo intval($lg->http_status); ?>
                            </span>
                            <span class="mcp-latency-tag"><?php echo esc_html($lg->latency_ms); ?> ms</span>
                        </td>
                        <td class="mcp-mono-small">
                            <?php echo esc_html($lg->error_message ?: substr((string) $lg->response_preview, 0, 110)); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else : ?>
            <p class="mcp-muted">Keine Log-Einträge vorhanden. Starte einen Test oder Playground-Aufruf!</p>
        <?php endif; ?>
    </section>
</div>
