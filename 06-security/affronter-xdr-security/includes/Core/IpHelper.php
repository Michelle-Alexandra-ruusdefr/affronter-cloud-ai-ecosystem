<?php

namespace AffronterXDR\Core;

defined('ABSPATH') || exit;

/**
 * Safe IP resolution, CIDR matching, admin allowlist & privacy helpers.
 */
final class IpHelper
{
    /**
     * Resolve client IP safely. Only trusts Cloudflare CF-Connecting-IP when explicitly enabled.
     */
    public static function get_client_ip()
    {
        $candidates = array();

        if (get_option('afxdr_trust_cloudflare', '0') === '1' && !empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $candidates[] = sanitize_text_field(wp_unslash($_SERVER['HTTP_CF_CONNECTING_IP']));
        }

        if (!empty($_SERVER['REMOTE_ADDR'])) {
            $candidates[] = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
        }

        foreach ($candidates as $raw) {
            $ip = trim(explode(',', (string) $raw)[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }

        return '0.0.0.0';
    }

    /**
     * Check if IP is whitelisted in manual allowlist OR blocklist(allow) OR localhost/CLI.
     */
    public static function is_whitelisted($ip)
    {
        $ip = trim((string) $ip);
        if ($ip === '' || $ip === '127.0.0.1' || $ip === '::1') {
            return true;
        }

        $whitelist = (string) get_option('afxdr_login_ip_whitelist', '');
        if ($whitelist !== '') {
            $lines = preg_split('/\r\n|\r|\n/', $whitelist);
            if (is_array($lines)) {
                foreach ($lines as $entry) {
                    $entry = trim($entry);
                    if ($entry !== '' && self::ip_matches($ip, $entry)) {
                        return true;
                    }
                }
            }
        }

        global $wpdb;
        if (isset($wpdb) && is_object($wpdb)) {
            $table = $wpdb->prefix . 'afxdr_blocklist';
            if (self::table_exists($table)) {
                $allows = $wpdb->get_col("SELECT ip_or_cidr FROM {$table} WHERE list_type = 'allow'");
                if (is_array($allows)) {
                    foreach ($allows as $allow) {
                        if (self::ip_matches($ip, $allow)) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    /**
     * Match exact IP or IPv4 CIDR range (e.g. 192.168.1.0/24).
     */
    public static function ip_matches($ip, $rule)
    {
        $rule = trim((string) $rule);
        if ($rule === $ip) {
            return true;
        }
        if (strpos($rule, '/') === false) {
            return false;
        }
        $parts = explode('/', $rule, 2);
        $subnet = $parts[0];
        $mask = (int) $parts[1];
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || !filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }
        if ($mask < 0 || $mask > 32) {
            return false;
        }
        $ip_long = ip2long($ip);
        $sub_long = ip2long($subnet);
        $mask_long = $mask === 0 ? 0 : (~0 << (32 - $mask));
        return ($ip_long & $mask_long) === ($sub_long & $mask_long);
    }

    /**
     * Quick cached check if a DB table exists.
     */
    public static function table_exists($table_name)
    {
        static $cache = array();
        if (isset($cache[$table_name])) {
            return $cache[$table_name];
        }
        global $wpdb;
        if (!isset($wpdb) || !is_object($wpdb)) {
            return false;
        }
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name));
        $cache[$table_name] = ($found === $table_name);
        return $cache[$table_name];
    }

    /**
     * Mask IP for privacy-first webhook alerts if GDPR IP masking is enabled.
     */
    public static function format_ip_for_alert($ip)
    {
        if (get_option('afxdr_gdpr_mask_alerts', '0') !== '1') {
            return (string) $ip;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $p = explode('.', $ip);
            return $p[0] . '.' . $p[1] . '.' . $p[2] . '.xxx';
        }
        return substr((string) $ip, 0, 12) . '::xxxx';
    }
}
