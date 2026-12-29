<?php
/**
 * MCP Connector Client v2.0.0
 *
 * Real JSON-RPC 2.0 MCP Client with:
 * - Zero-Trust SSRF Guard (blocks private/link-local/metadata IPs unless local opt-in enabled)
 * - Streamable HTTP, SSE, and REST probing
 * - Full MCP Capability Discovery (initialize -> tools/list, resources/list, prompts/list)
 * - Circuit Breaker with automatic cooldown
 * - Outage Webhook & Email Alerting
 */

if (!defined('ABSPATH')) {
    exit;
}

class MCP_Connector_Client {

    const MCP_PROTOCOL_VERSION = '2025-03-26';

    /**
     * Validate endpoint URL against SSRF (blocks metadata/private IPs by default).
     */
    public static function validate_url_ssrf($url) {
        $url = trim((string) $url);
        if ($url === '') {
            return new WP_Error('empty_url', 'Endpoint URL is empty.');
        }

        $parts = wp_parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return new WP_Error('invalid_url', 'Invalid endpoint URL format.');
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, array('http', 'https'), true)) {
            return new WP_Error('invalid_scheme', 'Only http:// and https:// endpoints are allowed for remote requests.');
        }

        $settings    = MCP_Connector_Database::get_settings();
        $allow_local = !empty($settings['allow_local_endpoints']);
        $host        = strtolower($parts['host']);

        // Always block AWS/GCP/Azure cloud metadata IPs even if local dev is enabled
        $always_blocked = array('169.254.169.254', 'metadata.google.internal', '100.100.100.200');
        if (in_array($host, $always_blocked, true)) {
            return new WP_Error('ssrf_metadata_blocked', 'Cloud metadata endpoints are strictly blocked by Zero-Trust SSRF policy.');
        }

        if (!$allow_local) {
            if (in_array($host, array('localhost', '127.0.0.1', '::1', '0.0.0.0'), true) || preg_match('/\.local$/', $host)) {
                return new WP_Error('ssrf_local_blocked', 'Localhost/private endpoints are blocked. Enable "Allow Local Dev Endpoints" in Settings to permit localhost/Ollama.');
            }
            $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
            if ($ip && filter_var($ip, FILTER_VALIDATE_IP)) {
                $is_public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
                if (!$is_public) {
                    return new WP_Error('ssrf_private_ip', 'Target resolves to a private or reserved IP address (' . $ip . '). Blocked by SSRF Guard.');
                }
            }
        }

        return true;
    }

    /**
     * Build HTTP headers for a connector (including custom config headers & auth).
     */
    public static function build_headers($connector, $extra = array()) {
        $headers = array(
            'Accept'       => 'application/json, text/event-stream',
            'User-Agent'   => 'Affronter-MCP-Connector/' . MCP_CONNECTOR_VERSION . ' (WordPress; Computing-Planet-Mars)',
        );

        $raw_key   = trim(MCP_Connector_Database::decrypt_secret($connector->api_key ?? ''));
        $auth_type = $connector->auth_type ?? 'bearer';

        if ($raw_key !== '') {
            if ($auth_type === 'bearer') {
                // Prevent accidental "Bearer Bearer ..." 401 if user pasted full header value
                $clean_token = preg_replace('/^Bearer\s+/i', '', $raw_key);
                $headers['Authorization'] = 'Bearer ' . $clean_token;
            } elseif ($auth_type === 'api_key_header') {
                $header_name = !empty($connector->auth_header) ? $connector->auth_header : 'X-API-Key';
                $headers[$header_name] = $raw_key;
            } elseif ($auth_type === 'basic') {
                $clean_basic = preg_replace('/^Basic\s+/i', '', $raw_key);
                $encoded = (strpos($clean_basic, ':') !== false) ? base64_encode($clean_basic) : $clean_basic;
                $headers['Authorization'] = 'Basic ' . $encoded;
            }
        }

        // Merge optional custom headers from connector config JSON
        $config = json_decode($connector->config ?? '{}', true);
        if (is_array($config) && !empty($config['headers']) && is_array($config['headers'])) {
            foreach ($config['headers'] as $hk => $hv) {
                if (is_string($hk) && is_scalar($hv)) {
                    $headers[sanitize_text_field($hk)] = (string) $hv;
                }
            }
        }

        return array_merge($headers, $extra);
    }

    /**
     * Build an actionable German/English hint whenever a connector needs an Authorization header or returns 401/403.
     */
    public static function build_auth_hint($connector, $http_status = 401) {
        $ep = strtolower((string) ($connector->endpoint ?? ''));
        $auth_type = $connector->auth_type ?? 'bearer';
        $hdr = !empty($connector->auth_header) ? $connector->auth_header : 'Authorization';

        if (strpos($ep, 'githubcopilot.com') !== false || strpos($ep, 'api.github.com') !== false) {
            return 'HTTP ' . intval($http_status) . ' — GitHub MCP benötigt einen Authorization-Header (`Authorization: Bearer <GITHUB_PAT>`). Erstelle auf GitHub einen Fine-Grained oder Classic Personal Access Token (`github_pat_...` / `ghp_...`), klicke auf „🔑 Token setzen“ und speichere ihn verschlüsselt.';
        }
        if ($auth_type === 'bearer') {
            return 'HTTP ' . intval($http_status) . ' — Dieser Endpunkt verlangt einen `Authorization: Bearer <TOKEN>` Header. Klicke auf „🔑 Token setzen“, trage deinen API-Token ein (ohne das Wort „Bearer“) und teste erneut.';
        }
        if ($auth_type === 'api_key_header') {
            return 'HTTP ' . intval($http_status) . ' — Dieser Endpunkt verlangt den Header `' . $hdr . ': <API_KEY>`. Klicke auf „🔑 Token setzen“, hinterlege deinen Schlüssel und teste erneut.';
        }
        if ($auth_type === 'basic') {
            return 'HTTP ' . intval($http_status) . ' — Dieser Endpunkt verlangt Basic Auth (`benutzer:passwort`). Klicke auf „🔑 Token setzen“ und speichere deine Zugangsdaten.';
        }
        return 'HTTP ' . intval($http_status) . ' — Der Ziel-Server verlangt Authentifizierung. Stelle unter „Edit“ die Authentifizierung auf Bearer / Custom Header um und hinterlege deinen Token.';
    }

    /**
     * Check whether connector circuit breaker is currently open.
     */
    public static function is_circuit_open($connector) {
        if (empty($connector->circuit_open_until)) {
            return false;
        }
        return strtotime($connector->circuit_open_until) > current_time('timestamp');
    }

    /**
     * Perform an HTTP request honoring SSRF setting & timeout.
     */
    private static function dispatch_http($url, $args) {
        $settings = MCP_Connector_Database::get_settings();
        if (!empty($settings['allow_local_endpoints'])) {
            return wp_remote_request($url, $args);
        }
        return wp_safe_remote_request($url, $args);
    }

    /**
     * Parse either pure JSON or SSE ("data: {...}") JSON-RPC 2.0 response payload.
     */
    private static function parse_mcp_body($body) {
        $body = trim((string) $body);
        if ($body === '') {
            return null;
        }
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        // Try parsing Server-Sent Events lines (`data: {...}`)
        $lines = preg_split('/\r?\n/', $body);
        $last_json = null;
        foreach ($lines as $line) {
            if (stripos($line, 'data:') === 0) {
                $chunk = trim(substr($line, 5));
                $parsed = json_decode($chunk, true);
                if (is_array($parsed)) {
                    $last_json = $parsed;
                }
            }
        }
        return $last_json;
    }

    /**
     * Execute a single JSON-RPC 2.0 call against a connector.
     */
    public static function jsonrpc_call($connector, $method, $params = array(), $session_id = '') {
        if ($connector->transport === 'stdio-bridge') {
            return array(
                'ok'          => false,
                'http_status' => 0,
                'latency_ms'  => 0,
                'error'       => 'This connector uses local stdio-bridge transport (' . $connector->endpoint . '). Export its config in Client Config Generator to run it locally.',
                'data'        => null,
                'raw_body'    => '',
                'headers'     => array(),
            );
        }

        $ssrf = self::validate_url_ssrf($connector->endpoint);
        if (is_wp_error($ssrf)) {
            return array(
                'ok'          => false,
                'http_status' => 0,
                'latency_ms'  => 0,
                'error'       => $ssrf->get_error_message(),
                'data'        => null,
                'raw_body'    => '',
                'headers'     => array(),
            );
        }

        $settings = MCP_Connector_Database::get_settings();
        $timeout  = !empty($connector->timeout_sec) ? intval($connector->timeout_sec) : intval($settings['request_timeout']);
        $timeout  = max(2, min(120, $timeout));

        $payload = array(
            'jsonrpc' => '2.0',
            'id'      => wp_rand(1000, 999999),
            'method'  => (string) $method,
            'params'  => empty($params) ? (object) array() : $params,
        );

        $extra_headers = array(
            'Content-Type'         => 'application/json',
            'MCP-Protocol-Version' => self::MCP_PROTOCOL_VERSION,
        );
        if ($session_id !== '') {
            $extra_headers['Mcp-Session-Id'] = $session_id;
        }

        $json_body = wp_json_encode($payload);
        $start     = microtime(true);

        $response = self::dispatch_http($connector->endpoint, array(
            'method'      => 'POST',
            'headers'     => self::build_headers($connector, $extra_headers),
            'body'        => $json_body,
            'timeout'     => $timeout,
            'redirection' => 3,
        ));

        $latency_ms = round((microtime(true) - $start) * 1000, 2);

        if (is_wp_error($response)) {
            $err = $response->get_error_message();
            MCP_Connector_Statistics::record_request($connector->id, false, $latency_ms);
            MCP_Connector_Database::add_log(array(
                'connector_id'    => $connector->id,
                'connector_name'  => $connector->name,
                'direction'       => 'outbound',
                'method'          => 'JSONRPC ' . $method,
                'http_status'     => 0,
                'latency_ms'      => $latency_ms,
                'success'         => 0,
                'request_preview' => $json_body,
                'error_message'   => $err,
            ));
            return array(
                'ok'          => false,
                'http_status' => 0,
                'latency_ms'  => $latency_ms,
                'error'       => $err,
                'data'        => null,
                'raw_body'    => '',
                'headers'     => array(),
            );
        }

        $code     = wp_remote_retrieve_response_code($response);
        $raw_body = wp_remote_retrieve_body($response);
        $resp_hdr = wp_remote_retrieve_headers($response);
        $hdr_arr  = is_object($resp_hdr) && method_exists($resp_hdr, 'getAll') ? $resp_hdr->getAll() : (array) $resp_hdr;
        $parsed   = self::parse_mcp_body($raw_body);

        $ok = ($code >= 200 && $code < 300) && !(is_array($parsed) && isset($parsed['error']));
        $err_msg = '';
        $auth_required = false;
        if (!$ok) {
            if ($code === 401 || $code === 403) {
                $auth_required = true;
                $err_msg = self::build_auth_hint($connector, $code);
            } elseif (is_array($parsed) && isset($parsed['error']['message'])) {
                $err_msg = 'JSON-RPC Error (' . ($parsed['error']['code'] ?? '?') . '): ' . $parsed['error']['message'];
            } else {
                $err_msg = 'HTTP ' . $code;
            }
        }

        MCP_Connector_Statistics::record_request($connector->id, $ok, $latency_ms);
        MCP_Connector_Database::add_log(array(
            'connector_id'     => $connector->id,
            'connector_name'   => $connector->name,
            'direction'        => 'outbound',
            'method'           => 'JSONRPC ' . $method,
            'http_status'      => $code,
            'latency_ms'       => $latency_ms,
            'success'          => $ok ? 1 : 0,
            'request_preview'  => $json_body,
            'response_preview' => $raw_body,
            'error_message'    => $err_msg,
        ));

        return array(
            'ok'            => $ok,
            'auth_required' => $auth_required,
            'http_status'   => $code,
            'latency_ms'    => $latency_ms,
            'session_id'    => $hdr_arr['mcp-session-id'] ?? ($hdr_arr['Mcp-Session-Id'] ?? ''),
            'error'         => $err_msg,
            'data'          => $parsed,
            'raw_body'      => $raw_body,
            'headers'       => $hdr_arr,
        );
    }

    /**
     * Probe a connector: tests reachability AND attempts full MCP capability discovery
     * (initialize -> tools/list, resources/list, prompts/list) for MCP transports,
     * or HTTP GET for REST/SSE connectors. Updates health, latency, circuit breaker & alerts.
     */
    public static function probe_and_discover($connector_id) {
        $connector = MCP_Connector_Database::get_connector($connector_id);
        if (!$connector) {
            return new WP_Error('not_found', 'Connector not found.');
        }

        if ($connector->transport === 'stdio-bridge') {
            MCP_Connector_Database::update_health_and_discovery($connector->id, array(
                'health_status'   => 'local-cli',
                'last_latency_ms' => 0,
            ));
            return array(
                'connector_id'   => intval($connector->id),
                'name'           => $connector->name,
                'ok'             => true,
                'auth_required'  => false,
                'health_status'  => 'local-cli',
                'http_status'    => 0,
                'latency_ms'     => 0,
                'message'        => 'Local STDIO CLI bridge configured (' . $connector->endpoint . '). Ready for IDE export.',
                'tools_count'    => 0,
                'resources_count'=> 0,
                'prompts_count'  => 0,
                'server_info'    => array(),
            );
        }

        // Pre-flight check: if connector requires auth and no token is stored yet, give instant guided feedback!
        $has_key = trim(MCP_Connector_Database::decrypt_secret($connector->api_key ?? '')) !== '';
        if (($connector->auth_type ?? 'none') !== 'none' && !$has_key) {
            $hint = self::build_auth_hint($connector, 401);
            MCP_Connector_Database::update_health_and_discovery($connector->id, array(
                'health_status' => 'auth-required',
            ));
            return array(
                'connector_id'  => intval($connector->id),
                'name'          => $connector->name,
                'ok'            => false,
                'auth_required' => true,
                'health_status' => 'auth-required',
                'http_status'   => 401,
                'latency_ms'    => 0,
                'message'       => $hint,
            );
        }

        $ssrf = self::validate_url_ssrf($connector->endpoint);
        if (is_wp_error($ssrf)) {
            self::record_failure_and_circuit($connector, $ssrf->get_error_message(), 0);
            return array(
                'connector_id'  => intval($connector->id),
                'name'          => $connector->name,
                'ok'            => false,
                'auth_required' => false,
                'health_status' => 'blocked',
                'http_status'   => 0,
                'latency_ms'    => 0,
                'message'       => $ssrf->get_error_message(),
            );
        }

        $discovered_tools     = array();
        $discovered_resources = array();
        $discovered_prompts   = array();
        $server_info          = array();
        $ok                   = false;
        $auth_required        = false;
        $http_status          = 0;
        $latency_ms           = 0;
        $message              = '';

        if ($connector->transport === 'streamable-http') {
            $init = self::jsonrpc_call($connector, 'initialize', array(
                'protocolVersion' => self::MCP_PROTOCOL_VERSION,
                'capabilities'    => (object) array(),
                'clientInfo'      => array(
                    'name'    => 'Affronter-WordPress-MCP-Connector',
                    'version' => MCP_CONNECTOR_VERSION,
                ),
            ));

            $http_status   = $init['http_status'];
            $latency_ms    = $init['latency_ms'];
            $session_id    = $init['session_id'] ?? '';
            $auth_required = !empty($init['auth_required']);

            if ($init['ok']) {
                $ok = true;
                $res = $init['data']['result'] ?? array();
                $server_info = array(
                    'protocolVersion' => $res['protocolVersion'] ?? self::MCP_PROTOCOL_VERSION,
                    'serverInfo'      => $res['serverInfo'] ?? array(),
                    'capabilities'    => $res['capabilities'] ?? array(),
                );

                $tools_resp = self::jsonrpc_call($connector, 'tools/list', array(), $session_id);
                if ($tools_resp['ok'] && !empty($tools_resp['data']['result']['tools']) && is_array($tools_resp['data']['result']['tools'])) {
                    $discovered_tools = $tools_resp['data']['result']['tools'];
                }

                $res_resp = self::jsonrpc_call($connector, 'resources/list', array(), $session_id);
                if ($res_resp['ok'] && !empty($res_resp['data']['result']['resources']) && is_array($res_resp['data']['result']['resources'])) {
                    $discovered_resources = $res_resp['data']['result']['resources'];
                }

                $pr_resp = self::jsonrpc_call($connector, 'prompts/list', array(), $session_id);
                if ($pr_resp['ok'] && !empty($pr_resp['data']['result']['prompts']) && is_array($pr_resp['data']['result']['prompts'])) {
                    $discovered_prompts = $pr_resp['data']['result']['prompts'];
                }

                $message = sprintf(
                    'MCP Handshake OK (%dms) — %d Tools, %d Resources, %d Prompts entdeckt.',
                    round($latency_ms),
                    count($discovered_tools),
                    count($discovered_resources),
                    count($discovered_prompts)
                );
            } else {
                $message = $auth_required ? $init['error'] : ('MCP initialize fehlgeschlagen: ' . $init['error']);
            }
        } else {
            $settings = MCP_Connector_Database::get_settings();
            $timeout  = !empty($connector->timeout_sec) ? intval($connector->timeout_sec) : intval($settings['request_timeout']);
            $start    = microtime(true);

            $response = self::dispatch_http($connector->endpoint, array(
                'method'      => 'GET',
                'headers'     => self::build_headers($connector),
                'timeout'     => max(2, min(30, $timeout)),
                'redirection' => 3,
            ));

            $latency_ms = round((microtime(true) - $start) * 1000, 2);

            if (is_wp_error($response)) {
                $message = $response->get_error_message();
            } else {
                $http_status = wp_remote_retrieve_response_code($response);
                $body        = wp_remote_retrieve_body($response);
                $ok          = ($http_status >= 200 && $http_status < 400);
                if ($http_status === 401 || $http_status === 403) {
                    $auth_required = true;
                    $message = self::build_auth_hint($connector, $http_status);
                } else {
                    $message = $ok
                        ? sprintf('Erreichbar (HTTP %d, %dms)', $http_status, round($latency_ms))
                        : sprintf('Endpoint antwortete mit HTTP %d (%dms)', $http_status, round($latency_ms));
                }

                MCP_Connector_Statistics::record_request($connector->id, $ok, $latency_ms);
                MCP_Connector_Database::add_log(array(
                    'connector_id'     => $connector->id,
                    'connector_name'   => $connector->name,
                    'direction'        => 'outbound',
                    'method'           => 'GET PROBE',
                    'http_status'      => $http_status,
                    'latency_ms'       => $latency_ms,
                    'success'          => $ok ? 1 : 0,
                    'response_preview' => $body,
                    'error_message'    => $ok ? '' : $message,
                ));
            }
        }

        if ($ok) {
            $update = array(
                'health_status'        => ($latency_ms > 2500) ? 'degraded' : 'healthy',
                'last_latency_ms'      => $latency_ms,
                'consecutive_failures' => 0,
                'circuit_open_until'   => null,
            );
            if ($connector->transport === 'streamable-http') {
                $update['discovered_tools']     = $discovered_tools;
                $update['discovered_resources'] = $discovered_resources;
                $update['discovered_prompts']   = $discovered_prompts;
                $update['server_info']          = $server_info;
            }
            MCP_Connector_Database::update_health_and_discovery($connector->id, $update);
        } elseif ($auth_required) {
            MCP_Connector_Database::update_health_and_discovery($connector->id, array(
                'health_status'   => 'auth-required',
                'last_latency_ms' => $latency_ms,
            ));
        } else {
            self::record_failure_and_circuit($connector, $message, $latency_ms);
        }

        return array(
            'connector_id'    => intval($connector->id),
            'name'            => $connector->name,
            'ok'              => $ok,
            'auth_required'   => $auth_required,
            'health_status'   => $ok ? (($latency_ms > 2500) ? 'degraded' : 'healthy') : ($auth_required ? 'auth-required' : 'unhealthy'),
            'http_status'     => $http_status,
            'latency_ms'      => $latency_ms,
            'message'         => $message,
            'tools_count'     => count($discovered_tools),
            'resources_count' => count($discovered_resources),
            'prompts_count'   => count($discovered_prompts),
            'server_info'     => $server_info,
        );
    }

    /**
     * Increment failures, trip circuit breaker if threshold reached, and dispatch alert.
     */
    private static function record_failure_and_circuit($connector, $reason, $latency_ms) {
        $settings  = MCP_Connector_Database::get_settings();
        $threshold = max(1, intval($settings['circuit_breaker_threshold'] ?? 3));
        $cooldown  = max(1, intval($settings['circuit_cooldown_min'] ?? 10));
        $failures  = intval($connector->consecutive_failures) + 1;

        $circuit_until = null;
        $health        = 'unhealthy';
        if ($failures >= $threshold) {
            $circuit_until = gmdate('Y-m-d H:i:s', time() + ($cooldown * 60));
            $health        = 'circuit-open';
        }

        MCP_Connector_Database::update_health_and_discovery($connector->id, array(
            'health_status'        => $health,
            'last_latency_ms'      => $latency_ms,
            'consecutive_failures' => $failures,
            'circuit_open_until'   => $circuit_until,
        ));

        // Fire alert when circuit trips
        if ($failures === $threshold) {
            self::dispatch_alert($connector, $reason, $failures);
        }
    }

    /**
     * Send optional Webhook (Slack/Discord/n8n/Generic) & Email alerts on connector outage.
     */
    private static function dispatch_alert($connector, $reason, $failures) {
        $settings = MCP_Connector_Database::get_settings();

        $summary = sprintf(
            '[Affronter MCP Alert] Connector "%s" tripped Circuit Breaker after %d failures: %s',
            $connector->name,
            $failures,
            $reason
        );

        if (!empty($settings['alert_webhook_url'])) {
            $payload = array(
                'text'      => $summary,
                'content'   => $summary, // Discord compatibility
                'event'     => 'mcp.circuit_breaker.opened',
                'site'      => home_url(),
                'connector' => array(
                    'id'       => intval($connector->id),
                    'name'     => $connector->name,
                    'endpoint' => $connector->endpoint,
                    'failures' => $failures,
                ),
                'reason'    => $reason,
                'timestamp' => gmdate('c'),
            );
            wp_safe_remote_post($settings['alert_webhook_url'], array(
                'headers'  => array('Content-Type' => 'application/json'),
                'body'     => wp_json_encode($payload),
                'timeout'  => 6,
                'blocking' => false,
            ));
        }

        if (!empty($settings['alert_email']) && is_email($settings['alert_email'])) {
            wp_mail(
                $settings['alert_email'],
                '[Affronter MCP] Circuit Breaker Alert: ' . $connector->name,
                $summary . "\n\nEndpoint: " . $connector->endpoint . "\nSite: " . home_url()
            );
        }
    }

    /**
     * Run WP-Cron Watchdog across all active remote connectors.
     */
    public static function run_cron_watchdog() {
        $settings = MCP_Connector_Database::get_settings();
        if (empty($settings['cron_watchdog_enabled'])) {
            return;
        }
        $active = MCP_Connector_Database::get_connectors(array('status' => 'active'));
        foreach ($active as $c) {
            if ($c->transport === 'stdio-bridge') {
                continue;
            }
            if (self::is_circuit_open($c)) {
                continue;
            }
            self::probe_and_discover($c->id);
        }
    }
}
