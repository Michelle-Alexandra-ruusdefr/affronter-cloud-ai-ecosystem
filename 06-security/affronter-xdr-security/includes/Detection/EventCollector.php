<?php

namespace AffronterXDR\Detection;

use AffronterXDR\Core\IpHelper;

defined('ABSPATH') || exit;

/**
 * Central XDR Telemetry Collector with MITRE ATT&CK technique tagging and real-time incident trigger.
 */
final class EventCollector
{
    /**
     * Log a security event and optionally trigger instant incident correlation for high/critical threats.
     *
     * @param string      $event_type Event identifier.
     * @param string      $severity   low|medium|high|critical.
     * @param string      $message    Human-readable summary.
     * @param string|null $username   Targeted username (if applicable).
     * @param string|null $ip_address Source IP address.
     * @param string|null $mitre_id   Optional MITRE ATT&CK ID (e.g. T1110.001).
     * @return int|false Inserted event ID or false.
     */
    public static function log(
        $event_type,
        $severity,
        $message,
        $username = null,
        $ip_address = null,
        $mitre_id = null
    ) {
        global $wpdb;

        $table = $wpdb->prefix . 'afxdr_events';
        if (!IpHelper::table_exists($table)) {
            return false;
        }

        $event_type = sanitize_key($event_type);
        $severity   = in_array($severity, array('low', 'medium', 'high', 'critical'), true) ? $severity : 'medium';
        $ip_clean   = $ip_address ? sanitize_text_field($ip_address) : IpHelper::get_client_ip();
        $user_clean = $username !== null ? substr(sanitize_text_field((string) $username), 0, 60) : null;
        $mitre      = $mitre_id ? sanitize_text_field($mitre_id) : self::infer_mitre_id($event_type);
        $uri        = isset($_SERVER['REQUEST_URI']) ? substr(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])), 0, 255) : '';
        $ua         = isset($_SERVER['HTTP_USER_AGENT']) ? substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])), 0, 255) : '';

        $ok = $wpdb->insert(
            $table,
            array(
                'event_type'  => $event_type,
                'severity'    => $severity,
                'mitre_id'    => $mitre,
                'username'    => $user_clean,
                'ip_address'  => $ip_clean,
                'request_uri' => $uri,
                'user_agent'  => $ua,
                'message'     => sanitize_textarea_field($message),
                'created_at'  => current_time('mysql'),
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        if (!$ok) {
            return false;
        }

        $event_id = (int) $wpdb->insert_id;

        // Real-time incident correlation for High/Critical security signals
        if (in_array($severity, array('high', 'critical'), true) && class_exists('\AffronterXDR\Incidents\IncidentEngine')) {
            \AffronterXDR\Incidents\IncidentEngine::correlate_event(array(
                'id'         => $event_id,
                'event_type' => $event_type,
                'severity'   => $severity,
                'mitre_id'   => $mitre,
                'username'   => $user_clean,
                'ip_address' => $ip_clean,
                'message'    => $message,
            ));
        }

        return $event_id;
    }

    /**
     * Map event_type to MITRE ATT&CK Enterprise technique ID.
     */
    public static function infer_mitre_id($event_type)
    {
        $map = array(
            'failed_login'         => 'T1110.001',
            'ghost_user_trap'      => 'T1110.001',
            'honeypot_triggered'   => 'T1110.001',
            'ip_locked'            => 'T1110',
            'login_blocked'        => 'T1110',
            'password_spray'       => 'T1110.003',
            'attack_disruption'    => 'T1110.004',
            'xmlrpc_blocked'       => 'T1110.001',
            'user_enum_blocked'    => 'T1087',
            'waf_sqli'             => 'T1190',
            'waf_xss'              => 'T1059.007',
            'waf_lfi'              => 'T1083',
            'waf_rce'              => 'T1059',
            'waf_scanner'          => 'T1595',
            'waf_blocked_ip'       => 'T1595',
            'file_modified'        => 'T1505.003',
            'file_deleted'         => 'T1485',
            'webshell_suspected'   => 'T1505.003',
            'session_terminated'   => 'T1550',
        );
        return isset($map[$event_type]) ? $map[$event_type] : 'T1078';
    }
}
