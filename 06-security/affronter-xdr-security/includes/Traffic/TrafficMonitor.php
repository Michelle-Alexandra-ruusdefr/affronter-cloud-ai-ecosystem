<?php

namespace AffronterXDR\Traffic;

use AffronterXDR\Core\IpHelper;

defined('ABSPATH') || exit;

/**
 * Lightweight frontend traffic telemetry classifier (Humans vs. Search Robots vs. Automated Bots/Scanners).
 */
final class TrafficMonitor
{
    public function __construct()
    {
        add_action('shutdown', array($this, 'capture_request'), 9999);
    }

    public function capture_request()
    {
        if (PHP_SAPI === 'cli' || is_admin() || (defined('DOING_CRON') && DOING_CRON) || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'afxdr_traffic';
        if (!IpHelper::table_exists($table)) {
            return;
        }

        $ua     = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_textarea_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
        $uri    = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        $ref    = isset($_SERVER['HTTP_REFERER']) ? esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER'])) : '';
        $method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : 'GET';
        $status = function_exists('http_response_code') ? (int) http_response_code() : 200;

        $wpdb->insert(
            $table,
            array(
                'visitor_type' => $this->classify_visitor($ua),
                'ip_address'   => IpHelper::get_client_ip(),
                'user_agent'   => substr($ua, 0, 500),
                'request_uri'  => substr($uri, 0, 500),
                'referrer'     => substr($ref, 0, 500),
                'method'       => substr($method, 0, 20),
                'status_code'  => $status,
                'created_at'   => current_time('mysql'),
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s')
        );
    }

    private function classify_visitor($user_agent)
    {
        $ua = strtolower((string) $user_agent);
        if ($ua === '') {
            return 'bot';
        }
        $search_bots = array('googlebot', 'bingbot', 'duckduckbot', 'applebot', 'yandexbot', 'baiduspider', 'gptbot', 'claudebot', 'perplexitybot');
        foreach ($search_bots as $b) {
            if (strpos($ua, $b) !== false) {
                return 'search_bot';
            }
        }
        $generic_bots = array('bot', 'crawl', 'spider', 'scraper', 'curl', 'wget', 'python', 'httpclient', 'semrush', 'ahrefs', 'mj12bot', 'dotbot', 'bytespider', 'scanner', 'sqlmap', 'nikto', 'wpscan', 'go-http-client');
        foreach ($generic_bots as $b) {
            if (strpos($ua, $b) !== false) {
                return 'bot';
            }
        }
        return 'human';
    }
}
