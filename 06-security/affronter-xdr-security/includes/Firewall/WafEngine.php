<?php

namespace AffronterXDR\Firewall;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\Detection\EventCollector;

defined('ABSPATH') || exit;

/**
 * Microsoft Defender XDR-grade Real-Time WAF & IP Blocklist Enforcement Engine.
 */
final class WafEngine
{
    public function __construct()
    {
        add_action('init', array($this, 'inspect_request'), 1);
    }

    /**
     * Add an IP or CIDR to blocklist or allowlist cleanly.
     */
    public static function add_rule($ip_or_cidr, $list_type = 'block', $reason = '', $source = 'auto_xdr', $hours = 24)
    {
        global $wpdb;
        $ip_or_cidr = trim(sanitize_text_field((string) $ip_or_cidr));
        if ($ip_or_cidr === '') {
            return false;
        }
        $list_type = ($list_type === 'allow') ? 'allow' : 'block';

        // Self-lockout safety guard: never auto-ban a whitelisted IP
        if ($list_type === 'block' && $source !== 'manual' && IpHelper::is_whitelisted($ip_or_cidr)) {
            return false;
        }

        $table = $wpdb->prefix . 'afxdr_blocklist';
        if (!IpHelper::table_exists($table)) {
            return false;
        }

        $expires_at = ($list_type === 'block' && $hours > 0)
            ? gmdate('Y-m-d H:i:s', time() + ((int) $hours * 3600))
            : null;

        $existing_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$table} WHERE ip_or_cidr = %s AND list_type = %s LIMIT 1",
                $ip_or_cidr,
                $list_type
            )
        );

        if ($existing_id) {
            return (bool) $wpdb->update(
                $table,
                array(
                    'reason'     => substr(sanitize_text_field($reason), 0, 190),
                    'source'     => sanitize_key($source),
                    'expires_at' => $expires_at,
                ),
                array('id' => (int) $existing_id),
                array('%s', '%s', '%s'),
                array('%d')
            );
        }

        return (bool) $wpdb->insert(
            $table,
            array(
                'ip_or_cidr' => $ip_or_cidr,
                'list_type'  => $list_type,
                'reason'     => substr(sanitize_text_field($reason), 0, 190),
                'source'     => sanitize_key($source),
                'expires_at' => $expires_at,
                'hits'       => 0,
                'created_at' => current_time('mysql'),
            ),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%s')
        );
    }

    /**
     * Remove a rule by ID or IP.
     */
    public static function remove_rule($id)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'afxdr_blocklist';
        if (!IpHelper::table_exists($table)) {
            return false;
        }
        return (bool) $wpdb->delete($table, array('id' => absint($id)), array('%d'));
    }

    /**
     * Inspect incoming HTTP request against blocklist and WAF signatures.
     */
    public function inspect_request()
    {
        if (PHP_SAPI === 'cli' || (defined('DOING_CRON') && DOING_CRON)) {
            return;
        }

        $ip = IpHelper::get_client_ip();

        // Never block logged-in admins or whitelisted IPs
        if (IpHelper::is_whitelisted($ip) || (function_exists('current_user_can') && current_user_can('manage_options'))) {
            return;
        }

        // 1. Check Active IP Blocklist
        $block_rule = $this->find_active_block($ip);
        if ($block_rule) {
            $this->increment_block_hit((int) $block_rule['id']);
            $this->terminate_request(
                403,
                'Affronter XDR Firewall — IP Address Blocked',
                'Your IP address has been restricted by Affronter XDR Security Suite (' . ($block_rule['reason'] ?: 'Automated Defense') . ').'
            );
        }

        if (get_option('afxdr_waf_enabled', '1') !== '1') {
            return;
        }

        $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
        $qs  = isset($_SERVER['QUERY_STRING']) ? (string) wp_unslash($_SERVER['QUERY_STRING']) : '';
        $ua  = isset($_SERVER['HTTP_USER_AGENT']) ? (string) wp_unslash($_SERVER['HTTP_USER_AGENT']) : '';
        $decoded = rawurldecode($uri . ' ' . $qs);

        // 2. Direct xmlrpc.php POST kill when XML-RPC hardening is enabled
        if (get_option('afxdr_disable_xmlrpc', '1') === '1' && stripos($uri, 'xmlrpc.php') !== false) {
            EventCollector::log(
                'xmlrpc_blocked',
                'high',
                'Blocked direct XML-RPC request (brute-force amplification vector): ' . substr($uri, 0, 120),
                null,
                $ip,
                'T1110.001'
            );
            $this->maybe_auto_ban_waf_ip($ip, 'Repeated XML-RPC abuse');
            $this->terminate_request(403, 'XML-RPC Disabled', 'XML-RPC is disabled by Affronter XDR Hardening.');
        }

        // 3. Malicious Vulnerability Scanner User-Agents
        $scanners = array('sqlmap', 'nikto', 'wpscan', 'acunetix', 'masscan', 'zgrab', 'dirbuster', 'gobuster', 'hydra', 'nessus', 'openvas', 'nuclei');
        $ua_low = strtolower($ua);
        foreach ($scanners as $sc) {
            if ($ua_low !== '' && strpos($ua_low, $sc) !== false) {
                EventCollector::log(
                    'waf_scanner',
                    'high',
                    'Blocked known offensive scanner User-Agent: ' . $sc,
                    null,
                    $ip,
                    'T1595'
                );
                self::add_rule($ip, 'block', 'Offensive scanner detected (' . $sc . ')', 'auto_xdr', 24);
                $this->terminate_request(403, 'Scanner Blocked', 'Automated vulnerability scanning is blocked by Affronter XDR.');
            }
        }

        // 4. Sensitive file & Path Traversal Probes
        $lfi_patterns = array(
            '/(\.\.\/|\.\.\\\\|%2e%2e%2f)/i',
            '/(\/\.env\b|\/\.git\/|wp-config\.php|\/etc\/passwd|wlwmanifest\.xml|phpinfo\.php|\/\.htaccess)/i',
        );
        foreach ($lfi_patterns as $rx) {
            if (preg_match($rx, $decoded)) {
                EventCollector::log(
                    'waf_lfi',
                    'high',
                    'Blocked path traversal / sensitive file probe: ' . substr($uri, 0, 140),
                    null,
                    $ip,
                    'T1083'
                );
                $this->maybe_auto_ban_waf_ip($ip, 'Sensitive file / LFI probing');
                $this->terminate_request(403, 'Forbidden Probe', 'Suspicious path traversal or secret file probe blocked by Affronter XDR WAF.');
            }
        }

        // 5. SQL Injection Patterns in Query String / URI
        $sqli_patterns = array(
            '/\bunion\b.{0,25}\bselect\b/i',
            '/\binformation_schema\b/i',
            '/\b(sleep|benchmark)\s*\(\s*\d+/i',
            '/(\'|%27)\s*(or|and)\s*1\s*=\s*1/i',
            '/\bload_file\s*\(/i',
            '/\binto\s+outfile\b/i',
        );
        foreach ($sqli_patterns as $rx) {
            if (preg_match($rx, $decoded)) {
                EventCollector::log(
                    'waf_sqli',
                    'critical',
                    'Blocked SQL Injection attempt in request: ' . substr($uri, 0, 140),
                    null,
                    $ip,
                    'T1190'
                );
                self::add_rule($ip, 'block', 'SQL Injection attempt (WAF T1190)', 'auto_xdr', 48);
                $this->terminate_request(403, 'SQLi Blocked', 'Malicious SQL injection signature blocked by Affronter XDR WAF.');
            }
        }

        // 6. XSS & PHP Wrapper / RCE Patterns in Query String
        if ($qs !== '') {
            $qs_dec = rawurldecode($qs);
            if (preg_match('/(<\s*script\b|javascript\s*:|onerror\s*=|onload\s*=|document\.cookie)/i', $qs_dec)) {
                EventCollector::log(
                    'waf_xss',
                    'high',
                    'Blocked XSS payload in query string: ' . substr($uri, 0, 140),
                    null,
                    $ip,
                    'T1059.007'
                );
                $this->maybe_auto_ban_waf_ip($ip, 'XSS Injection probing');
                $this->terminate_request(403, 'XSS Blocked', 'Cross-Site Scripting payload blocked by Affronter XDR WAF.');
            }
            if (preg_match('/(php:\/\/input|php:\/\/filter|data:\/\/text\/plain|\$GLOBALS\[|base64_decode\s*\(|eval\s*\()/i', $qs_dec)) {
                EventCollector::log(
                    'waf_rce',
                    'critical',
                    'Blocked PHP RCE/Wrapper probe in query string: ' . substr($uri, 0, 140),
                    null,
                    $ip,
                    'T1059'
                );
                self::add_rule($ip, 'block', 'PHP RCE / Wrapper exploit attempt (WAF T1059)', 'auto_xdr', 72);
                $this->terminate_request(403, 'RCE Blocked', 'Remote code execution probe blocked by Affronter XDR WAF.');
            }
        }
    }

    private function find_active_block($ip)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'afxdr_blocklist';
        if (!IpHelper::table_exists($table)) {
            return null;
        }
        $now_utc = gmdate('Y-m-d H:i:s');
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, ip_or_cidr, reason FROM {$table} WHERE list_type = 'block' AND (expires_at IS NULL OR expires_at > %s)",
                $now_utc
            ),
            ARRAY_A
        );
        if (!is_array($rows)) {
            return null;
        }
        foreach ($rows as $row) {
            if (IpHelper::ip_matches($ip, $row['ip_or_cidr'])) {
                return $row;
            }
        }
        return null;
    }

    private function increment_block_hit($id)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'afxdr_blocklist';
        $wpdb->query($wpdb->prepare("UPDATE {$table} SET hits = hits + 1 WHERE id = %d", $id));
    }

    private function maybe_auto_ban_waf_ip($ip, $reason)
    {
        global $wpdb;
        $events = $wpdb->prefix . 'afxdr_events';
        if (!IpHelper::table_exists($events)) {
            return;
        }
        $hits = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$events} WHERE ip_address = %s AND severity IN ('high','critical') AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
                $ip
            )
        );
        if ($hits >= 3) {
            self::add_rule($ip, 'block', $reason . ' (' . $hits . ' alerts/1h)', 'attack_disruption', 24);
        }
    }

    private function terminate_request($status_code, $title, $message)
    {
        if (!headers_sent()) {
            status_header((int) $status_code);
            header('Content-Type: text/html; charset=utf-8');
            header('X-Affronter-XDR: Blocked');
        }
        echo '<!doctype html><html lang="de"><head><meta charset="utf-8"><title>' . esc_html($title) . '</title>'
            . '<style>body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#0B1530;color:#F8FAFC;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px}'
            . '.box{max-width:560px;background:#162447;border:1px solid #C1272D;border-top:5px solid #C1272D;border-radius:16px;padding:28px 32px;box-shadow:0 20px 50px rgba(0,0,0,.45)}'
            . 'h1{margin:0 0 10px;font-size:22px;color:#fff}p{margin:0;line-height:1.6;color:#CBD5E1;font-size:14.5px}'
            . '.tag{display:inline-block;margin-top:16px;padding:4px 12px;border-radius:999px;background:#C1272D;color:#fff;font-size:11.5px;font-weight:700}</style></head>'
            . '<body><div class="box"><h1>🛡️ ' . esc_html($title) . '</h1><p>' . esc_html($message) . '</p>'
            . '<span class="tag">Affronter XDR Security Suite · Zero-Trust Fortress</span></div></body></html>';
        exit;
    }
}
