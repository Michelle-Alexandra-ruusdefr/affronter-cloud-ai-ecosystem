<?php

namespace AffronterXDR\Incidents;

use AffronterXDR\Core\IpHelper;

defined('ABSPATH') || exit;

/**
 * Microsoft Defender XDR Incident Correlation, MITRE ATT&CK Enrichment & Zero-Trust Webhook Alerting.
 */
final class IncidentEngine
{
    public function __construct()
    {
        add_action('afxdr_incident_scan', array($this, 'run_scan'));
    }

    public static function run_now()
    {
        $engine = new self();
        return $engine->run_scan();
    }

    /**
     * Real-time correlation of a High/Critical event into an XDR Incident with 6-hour deduplication.
     */
    public static function correlate_event($event)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'afxdr_incidents';
        if (!IpHelper::table_exists($table)) {
            return false;
        }

        $meta = self::classify_event($event);
        $ip   = isset($event['ip_address']) ? sanitize_text_field((string) $event['ip_address']) : null;
        $user = isset($event['username']) ? sanitize_text_field((string) $event['username']) : null;

        // Deduplicate: merge into open incident of same type + IP from last 6 hours
        if ($ip) {
            $existing = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT id, attack_count, severity FROM {$table}
                     WHERE incident_type = %s AND ip_address = %s AND status IN ('open','investigating')
                     AND updated_at >= DATE_SUB(NOW(), INTERVAL 6 HOUR)
                     ORDER BY id DESC LIMIT 1",
                    $meta['incident_type'],
                    $ip
                ),
                ARRAY_A
            );

            if ($existing) {
                $new_sev = ($meta['severity'] === 'critical' || $existing['severity'] === 'critical') ? 'critical' : $meta['severity'];
                $wpdb->update(
                    $table,
                    array(
                        'attack_count'   => ((int) $existing['attack_count']) + 1,
                        'severity'       => $new_sev,
                        'username'       => $user ?: null,
                        'auto_disrupted' => !empty($meta['auto_disrupted']) ? 1 : 0,
                        'updated_at'     => current_time('mysql'),
                    ),
                    array('id' => (int) $existing['id']),
                    array('%d', '%s', '%s', '%d', '%s'),
                    array('%d')
                );
                return (int) $existing['id'];
            }
        }

        $inserted = $wpdb->insert(
            $table,
            array(
                'source_event_id' => !empty($event['id']) ? absint($event['id']) : null,
                'incident_type'   => $meta['incident_type'],
                'mitre_tactic'    => $meta['mitre_tactic'],
                'mitre_technique' => $meta['mitre_technique'],
                'title'           => $meta['title'],
                'severity'        => $meta['severity'],
                'status'          => 'open',
                'summary'         => $meta['summary'],
                'ip_address'      => $ip,
                'username'        => $user,
                'attack_count'    => 1,
                'auto_disrupted'  => !empty($meta['auto_disrupted']) ? 1 : 0,
                'created_at'      => current_time('mysql'),
                'updated_at'      => current_time('mysql'),
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s')
        );

        if ($inserted) {
            $inc_id = (int) $wpdb->insert_id;
            self::dispatch_alerts($inc_id, $meta, $ip, $user);
            return $inc_id;
        }
        return false;
    }

    /**
     * Batch scan recent un-correlated high/critical events.
     */
    public function run_scan()
    {
        global $wpdb;
        $events_table    = $wpdb->prefix . 'afxdr_events';
        $incidents_table = $wpdb->prefix . 'afxdr_incidents';
        if (!IpHelper::table_exists($events_table) || !IpHelper::table_exists($incidents_table)) {
            return array('checked' => 0, 'created' => 0);
        }

        $events = $wpdb->get_results(
            "SELECT * FROM {$events_table}
             WHERE severity IN ('high','critical')
             ORDER BY id DESC LIMIT 200",
            ARRAY_A
        );

        $checked = 0;
        $created = 0;
        if (!is_array($events)) {
            return array('checked' => 0, 'created' => 0);
        }

        foreach ($events as $ev) {
            $checked++;
            $eid = absint($ev['id'] ?? 0);
            if (!$eid) {
                continue;
            }
            $seen = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$incidents_table} WHERE source_event_id = %d LIMIT 1", $eid));
            if ($seen) {
                continue;
            }
            if (self::correlate_event($ev)) {
                $created++;
            }
        }
        return array('checked' => $checked, 'created' => $created);
    }

    /**
     * Update incident status (open / investigating / mitigated / resolved).
     */
    public static function set_status($incident_id, $status)
    {
        global $wpdb;
        $allowed = array('open', 'investigating', 'mitigated', 'resolved');
        if (!in_array($status, $allowed, true)) {
            return false;
        }
        $table = $wpdb->prefix . 'afxdr_incidents';
        return (bool) $wpdb->update(
            $table,
            array('status' => $status, 'updated_at' => current_time('mysql')),
            array('id' => absint($incident_id)),
            array('%s', '%s'),
            array('%d')
        );
    }

    /**
     * Map event to structured MITRE ATT&CK incident metadata.
     */
    private static function classify_event($event)
    {
        $type = sanitize_key($event['event_type'] ?? 'unknown');
        $msg  = sanitize_textarea_field($event['message'] ?? '');

        $catalog = array(
            'ghost_user_trap' => array(
                'incident_type'   => 'brute_force_ghost_user',
                'mitre_tactic'    => 'TA0006 Credential Access',
                'mitre_technique' => 'T1110.001 Password Guessing',
                'title'           => 'Ghost-User Brute-Force Attack Blocked',
                'severity'        => 'critical',
                'auto_disrupted'  => 1,
            ),
            'honeypot_triggered' => array(
                'incident_type'   => 'bot_honeypot',
                'mitre_tactic'    => 'TA0006 Credential Access',
                'mitre_technique' => 'T1110.001 Automated Login Bot',
                'title'           => 'Automated Login Bot Trapped by Honeypot',
                'severity'        => 'critical',
                'auto_disrupted'  => 1,
            ),
            'password_spray' => array(
                'incident_type'   => 'password_spray',
                'mitre_tactic'    => 'TA0006 Credential Access',
                'mitre_technique' => 'T1110.003 Password Spraying',
                'title'           => 'Password Spraying — Automatic Attack Disruption',
                'severity'        => 'critical',
                'auto_disrupted'  => 1,
            ),
            'ip_locked' => array(
                'incident_type'   => 'brute_force',
                'mitre_tactic'    => 'TA0006 Credential Access',
                'mitre_technique' => 'T1110 Brute Force',
                'title'           => 'Brute-Force IP Lockout Escalated',
                'severity'        => 'high',
                'auto_disrupted'  => 1,
            ),
            'waf_sqli' => array(
                'incident_type'   => 'waf_sqli',
                'mitre_tactic'    => 'TA0001 Initial Access',
                'mitre_technique' => 'T1190 Exploit Public-Facing App',
                'title'           => 'SQL Injection Attempt Blocked by WAF',
                'severity'        => 'critical',
                'auto_disrupted'  => 1,
            ),
            'waf_rce' => array(
                'incident_type'   => 'waf_rce',
                'mitre_tactic'    => 'TA0002 Execution',
                'mitre_technique' => 'T1059 Command / PHP Wrapper',
                'title'           => 'PHP RCE / Wrapper Exploit Blocked by WAF',
                'severity'        => 'critical',
                'auto_disrupted'  => 1,
            ),
            'waf_xss' => array(
                'incident_type'   => 'waf_xss',
                'mitre_tactic'    => 'TA0002 Execution',
                'mitre_technique' => 'T1059.007 Cross-Site Scripting',
                'title'           => 'XSS Injection Payload Blocked by WAF',
                'severity'        => 'high',
                'auto_disrupted'  => 1,
            ),
            'waf_lfi' => array(
                'incident_type'   => 'waf_lfi',
                'mitre_tactic'    => 'TA0007 Discovery',
                'mitre_technique' => 'T1083 File & Directory Discovery',
                'title'           => 'Sensitive File / Path Traversal Probe Blocked',
                'severity'        => 'high',
                'auto_disrupted'  => 1,
            ),
            'waf_scanner' => array(
                'incident_type'   => 'waf_scanner',
                'mitre_tactic'    => 'TA0043 Reconnaissance',
                'mitre_technique' => 'T1595 Active Scanning',
                'title'           => 'Offensive Vulnerability Scanner Blocked',
                'severity'        => 'high',
                'auto_disrupted'  => 1,
            ),
            'xmlrpc_blocked' => array(
                'incident_type'   => 'xmlrpc_abuse',
                'mitre_tactic'    => 'TA0006 Credential Access',
                'mitre_technique' => 'T1110.001 XML-RPC Amplification',
                'title'           => 'XML-RPC Brute-Force Probe Blocked',
                'severity'        => 'high',
                'auto_disrupted'  => 1,
            ),
            'file_modified' => array(
                'incident_type'   => 'file_integrity',
                'mitre_tactic'    => 'TA0003 Persistence',
                'mitre_technique' => 'T1505.003 Server Software Component',
                'title'           => 'Critical Monitored File Modified',
                'severity'        => 'high',
                'auto_disrupted'  => 0,
            ),
            'file_deleted' => array(
                'incident_type'   => 'file_integrity',
                'mitre_tactic'    => 'TA0040 Impact',
                'mitre_technique' => 'T1485 Data Destruction',
                'title'           => 'Critical Monitored File Missing / Deleted',
                'severity'        => 'critical',
                'auto_disrupted'  => 0,
            ),
            'webshell_suspected' => array(
                'incident_type'   => 'webshell',
                'mitre_tactic'    => 'TA0003 Persistence',
                'mitre_technique' => 'T1505.003 Web Shell',
                'title'           => 'Suspected Webshell / Rogue PHP in Uploads',
                'severity'        => 'critical',
                'auto_disrupted'  => 0,
            ),
        );

        $info = isset($catalog[$type]) ? $catalog[$type] : array(
            'incident_type'   => 'xdr_alert',
            'mitre_tactic'    => 'TA0006 Credential Access',
            'mitre_technique' => 'T1110 Brute Force',
            'title'           => 'XDR Security Alert (' . $type . ')',
            'severity'        => sanitize_text_field($event['severity'] ?? 'high'),
            'auto_disrupted'  => 0,
        );
        $info['summary'] = $msg;
        return $info;
    }

    /**
     * Dispatch rate-limited Zero-Trust Webhook (Slack/Teams/Discord/JSON) and optional Email alerts.
     */
    public static function dispatch_alerts($incident_id, $meta, $ip, $username, $force = false)
    {
        if (!$force && !in_array($meta['severity'], array('critical', 'high'), true)) {
            return;
        }
        // Rate limit alerts to max 1 per 5 minutes unless forced (test button)
        if (!$force && get_transient('afxdr_alert_cooldown')) {
            return;
        }
        set_transient('afxdr_alert_cooldown', 1, 300);

        $site    = home_url('/');
        $ip_show = IpHelper::format_ip_for_alert($ip ?: 'n/a');
        $text    = sprintf(
            "[Affronter XDR %s] #%d %s | MITRE: %s | IP: %s | User: %s | Site: %s — %s",
            strtoupper($meta['severity']),
            (int) $incident_id,
            $meta['title'],
            $meta['mitre_technique'],
            $ip_show,
            $username ?: '—',
            $site,
            $meta['summary']
        );

        $webhook = esc_url_raw((string) get_option('afxdr_alert_webhook_url', ''));
        if ($webhook !== '' && preg_match('#^https://#i', $webhook)) {
            $payload = array(
                'text'       => $text,
                'content'    => $text, // Discord compatible
                'source'     => 'Affronter XDR Security Suite v' . AFXDR_VERSION,
                'site'       => $site,
                'incidentId' => (int) $incident_id,
                'severity'   => $meta['severity'],
                'mitre'      => $meta['mitre_technique'],
                'ip'         => $ip_show,
                'username'   => $username ?: '',
            );
            wp_remote_post($webhook, array(
                'timeout'   => 5,
                'blocking'  => false,
                'headers'   => array('Content-Type' => 'application/json'),
                'body'      => wp_json_encode($payload),
            ));
        }

        if (get_option('afxdr_alert_email_enabled', '0') === '1') {
            $to = sanitize_email((string) get_option('afxdr_alert_email_to', get_option('admin_email')));
            if (is_email($to)) {
                wp_mail($to, '[Affronter XDR ' . strtoupper($meta['severity']) . '] ' . $meta['title'], $text);
            }
        }
    }
}
