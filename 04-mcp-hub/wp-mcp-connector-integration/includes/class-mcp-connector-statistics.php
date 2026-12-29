<?php
/**
 * MCP Connector Statistics & Telemetry Handler v2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class MCP_Connector_Statistics {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get live statistics, multi-day series, and per-connector breakdown.
     */
    public static function get_live_stats($days = 7) {
        global $wpdb;
        $stats_table      = $wpdb->prefix . 'mcp_connector_stats';
        $connectors_table = $wpdb->prefix . 'mcp_connectors';
        $logs_table       = $wpdb->prefix . 'mcp_connector_logs';

        $days  = max(1, min(30, intval($days)));
        $today = current_time('Y-m-d');

        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT
                COALESCE(SUM(requests_count), 0) AS total_requests,
                COALESCE(SUM(success_count), 0)  AS total_success,
                COALESCE(SUM(error_count), 0)    AS total_errors,
                COALESCE(AVG(avg_response_time), 0) AS avg_response_time
             FROM $stats_table
             WHERE date = %s",
            $today
        ));

        $total_requests    = intval($row->total_requests ?? 0);
        $total_success     = intval($row->total_success ?? 0);
        $total_errors      = intval($row->total_errors ?? 0);
        $avg_response_time = round(floatval($row->avg_response_time ?? 0), 2);

        $connectors = MCP_Connector_Database::get_connectors();
        $active_connectors  = 0;
        $healthy_connectors = 0;
        $circuit_open_count = 0;
        $total_tools        = 0;
        $total_resources    = 0;
        $total_prompts      = 0;

        foreach ($connectors as $c) {
            if ($c->status === 'active') $active_connectors++;
            if ($c->health_status === 'healthy' || $c->health_status === 'local-cli') $healthy_connectors++;
            if ($c->health_status === 'circuit-open') $circuit_open_count++;
            $tools = json_decode($c->discovered_tools ?? '[]', true);
            $res   = json_decode($c->discovered_resources ?? '[]', true);
            $pr    = json_decode($c->discovered_prompts ?? '[]', true);
            if (is_array($tools)) $total_tools += count($tools);
            if (is_array($res))   $total_resources += count($res);
            if (is_array($pr))    $total_prompts += count($pr);
        }

        // Time series for last N days
        $series = array();
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = gmdate('Y-m-d', strtotime("-{$i} days", current_time('timestamp')));
            $drow = $wpdb->get_row($wpdb->prepare(
                "SELECT
                    COALESCE(SUM(requests_count), 0) AS requests,
                    COALESCE(SUM(success_count), 0)  AS success,
                    COALESCE(SUM(error_count), 0)    AS errors,
                    COALESCE(AVG(avg_response_time), 0) AS latency
                 FROM $stats_table WHERE date = %s",
                $d
            ));
            $series[] = array(
                'date'     => $d,
                'requests' => intval($drow->requests ?? 0),
                'success'  => intval($drow->success ?? 0),
                'errors'   => intval($drow->errors ?? 0),
                'latency'  => round(floatval($drow->latency ?? 0), 2),
            );
        }

        // Per-connector breakdown (last N days)
        $since = gmdate('Y-m-d', strtotime("-" . ($days - 1) . " days", current_time('timestamp')));
        $per_connector = $wpdb->get_results($wpdb->prepare(
            "SELECT
                c.id, c.name, c.type, c.transport, c.environment, c.status, c.health_status, c.last_latency_ms,
                COALESCE(SUM(s.requests_count), 0) AS requests,
                COALESCE(SUM(s.success_count), 0)  AS success,
                COALESCE(SUM(s.error_count), 0)    AS errors,
                COALESCE(AVG(s.avg_response_time), 0) AS avg_latency
             FROM $connectors_table c
             LEFT JOIN $stats_table s ON s.connector_id = c.id AND s.date >= %s
             GROUP BY c.id
             ORDER BY requests DESC, c.priority ASC",
            $since
        ));

        $logs_count = intval($wpdb->get_var("SELECT COUNT(*) FROM $logs_table"));

        return array(
            'total_requests'     => $total_requests,
            'total_success'      => $total_success,
            'total_errors'       => $total_errors,
            'avg_response_time'  => $avg_response_time,
            'active_connectors'  => $active_connectors,
            'total_connectors'   => count($connectors),
            'healthy_connectors' => $healthy_connectors,
            'circuit_open_count' => $circuit_open_count,
            'discovered_tools'   => $total_tools,
            'discovered_resources'=> $total_resources,
            'discovered_prompts' => $total_prompts,
            'logs_count'         => $logs_count,
            'success_rate'       => $total_requests > 0 ? round(($total_success / $total_requests) * 100, 2) : 100,
            'last_7_days'        => $series,
            'per_connector'      => $per_connector,
        );
    }

    /**
     * Record a request metric into daily stats table.
     */
    public static function record_request($connector_id, $success = true, $response_time = 0) {
        global $wpdb;
        $stats_table   = $wpdb->prefix . 'mcp_connector_stats';
        $today         = current_time('Y-m-d');
        $response_time = max(0, floatval($response_time));
        $connector_id  = intval($connector_id);

        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $stats_table WHERE connector_id = %d AND date = %s",
            $connector_id,
            $today
        ));

        if ($existing) {
            $new_count = intval($existing->requests_count) + 1;
            $new_avg   = (($existing->avg_response_time * $existing->requests_count) + $response_time) / $new_count;
            $new_min   = ($existing->min_response_time > 0) ? min(floatval($existing->min_response_time), $response_time) : $response_time;
            $new_max   = max(floatval($existing->max_response_time), $response_time);

            $wpdb->update(
                $stats_table,
                array(
                    'requests_count'    => $new_count,
                    'success_count'     => $success ? intval($existing->success_count) + 1 : intval($existing->success_count),
                    'error_count'       => !$success ? intval($existing->error_count) + 1 : intval($existing->error_count),
                    'avg_response_time' => round($new_avg, 2),
                    'min_response_time' => round($new_min, 2),
                    'max_response_time' => round($new_max, 2),
                    'last_request'      => current_time('mysql'),
                ),
                array('id' => intval($existing->id)),
                array('%d', '%d', '%d', '%f', '%f', '%f', '%s'),
                array('%d')
            );
        } else {
            $wpdb->insert(
                $stats_table,
                array(
                    'connector_id'      => $connector_id,
                    'requests_count'    => 1,
                    'success_count'     => $success ? 1 : 0,
                    'error_count'       => !$success ? 1 : 0,
                    'avg_response_time' => round($response_time, 2),
                    'min_response_time' => round($response_time, 2),
                    'max_response_time' => round($response_time, 2),
                    'last_request'      => current_time('mysql'),
                    'date'              => $today,
                ),
                array('%d', '%d', '%d', '%d', '%f', '%f', '%f', '%s', '%s')
            );
        }
    }

    /**
     * Generate CSV string of daily telemetry for export.
     */
    public static function export_csv($days = 30) {
        $stats = self::get_live_stats($days);
        $lines = array('Date,Requests,Success,Errors,AvgLatencyMs');
        foreach ($stats['last_7_days'] as $row) {
            $lines[] = sprintf('%s,%d,%d,%d,%.2f', $row['date'], $row['requests'], $row['success'], $row['errors'], $row['latency']);
        }
        return implode("\n", $lines);
    }
}
