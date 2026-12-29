<?php
/**
 * MCP Connector Integration - Admin Interface & AJAX Controller v2.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class MCP_Connector_Admin {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // Core Connector AJAX endpoints
        add_action('wp_ajax_mcp_get_connector', array($this, 'ajax_get_connector'));
        add_action('wp_ajax_mcp_save_connector', array($this, 'ajax_save_connector'));
        add_action('wp_ajax_mcp_delete_connector', array($this, 'ajax_delete_connector'));
        add_action('wp_ajax_mcp_toggle_status', array($this, 'ajax_toggle_status'));
        add_action('wp_ajax_mcp_bulk_action', array($this, 'ajax_bulk_action'));

        // Probe, Discovery & Playground AJAX
        add_action('wp_ajax_mcp_test_connector', array($this, 'ajax_test_connector'));
        add_action('wp_ajax_mcp_probe_connector', array($this, 'ajax_probe_connector'));
        add_action('wp_ajax_mcp_test_all_connectors', array($this, 'ajax_test_all_connectors'));
        add_action('wp_ajax_mcp_playground_call', array($this, 'ajax_playground_call'));

        // Blueprints (5,000 Catalog), Server-Side Pagination, Import/Export & Client Config Generator
        add_action('wp_ajax_mcp_install_blueprint', array($this, 'ajax_install_blueprint'));
        add_action('wp_ajax_mcp_install_blueprint_batch', array($this, 'ajax_install_blueprint_batch'));
        add_action('wp_ajax_mcp_quick_set_token', array($this, 'ajax_quick_set_token'));
        add_action('wp_ajax_mcp_query_catalog', array($this, 'ajax_query_catalog'));
        add_action('wp_ajax_mcp_query_fleet', array($this, 'ajax_query_fleet'));
        add_action('wp_ajax_mcp_get_probe_ids', array($this, 'ajax_get_probe_ids'));
        add_action('wp_ajax_mcp_get_catalog_json', array($this, 'ajax_get_catalog_json'));
        add_action('wp_ajax_mcp_export_bundle', array($this, 'ajax_export_bundle'));
        add_action('wp_ajax_mcp_import_bundle', array($this, 'ajax_import_bundle'));
        add_action('wp_ajax_mcp_generate_config', array($this, 'ajax_generate_config'));

        // Statistics & Logs
        add_action('wp_ajax_mcp_get_stats', array($this, 'ajax_get_stats'));
        add_action('wp_ajax_mcp_clear_logs', array($this, 'ajax_clear_logs'));
        add_action('wp_ajax_mcp_export_csv', array($this, 'ajax_export_csv'));

        // Computing-Planet Banner Studio (1400x650) & Settings
        add_action('wp_ajax_mcp_upload_banner_direct', array($this, 'ajax_upload_banner_direct'));
        add_action('wp_ajax_mcp_save_banner', array($this, 'ajax_save_banner'));
        add_action('wp_ajax_mcp_reset_banner', array($this, 'ajax_reset_banner'));
        add_action('wp_ajax_mcp_save_settings', array($this, 'ajax_save_settings'));

        // Built-in WP MCP Server Token Vault
        add_action('wp_ajax_mcp_create_server_token', array($this, 'ajax_create_server_token'));
        add_action('wp_ajax_mcp_revoke_server_token', array($this, 'ajax_revoke_server_token'));

        // Language & Theme preferences
        add_action('wp_ajax_mcp_set_user_pref', array($this, 'ajax_set_user_pref'));
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Affronter MCP Connectors', 'mcp-connector'),
            __('MCP Connectors', 'mcp-connector'),
            'manage_options',
            'mcp-connector',
            array($this, 'render_dashboard_page'),
            'dashicons-networking',
            30
        );

        add_submenu_page('mcp-connector', __('Command Center', 'mcp-connector'), __('Command Center', 'mcp-connector'), 'manage_options', 'mcp-connector', array($this, 'render_dashboard_page'));
        add_submenu_page('mcp-connector', __('Connectors & Blueprints', 'mcp-connector'), __('Connectors & Blueprints', 'mcp-connector'), 'manage_options', 'mcp-connector-list', array($this, 'render_connectors_page'));
        add_submenu_page('mcp-connector', __('MCP Playground', 'mcp-connector'), __('MCP Playground', 'mcp-connector'), 'manage_options', 'mcp-connector-playground', array($this, 'render_playground_page'));
        add_submenu_page('mcp-connector', __('Client Configs & Server', 'mcp-connector'), __('Client Configs & Server', 'mcp-connector'), 'manage_options', 'mcp-connector-configs', array($this, 'render_config_generator_page'));
        add_submenu_page('mcp-connector', __('Telemetry & Logs', 'mcp-connector'), __('Telemetry & Logs', 'mcp-connector'), 'manage_options', 'mcp-connector-stats', array($this, 'render_statistics_page'));
        add_submenu_page('mcp-connector', __('Banner Studio & Settings', 'mcp-connector'), __('Banner & Settings', 'mcp-connector'), 'manage_options', 'mcp-connector-settings', array($this, 'render_settings_page'));
    }

    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'mcp-connector') === false) {
            return;
        }

        // Enable WordPress Media Library uploader for the 1400x650 Computing-Planet Banner
        wp_enqueue_media();

        wp_enqueue_style(
            'mcp-connector-admin',
            MCP_CONNECTOR_PLUGIN_URL . 'admin/css/admin-style.css',
            array(),
            MCP_CONNECTOR_VERSION
        );

        wp_enqueue_script(
            'mcp-connector-admin',
            MCP_CONNECTOR_PLUGIN_URL . 'admin/js/admin-script.js',
            array('jquery'),
            MCP_CONNECTOR_VERSION,
            true
        );

        $settings = MCP_Connector_Database::get_settings();
        $lang     = MCP_Connector_I18n::get_current_language();
        $theme    = get_user_meta(get_current_user_id(), 'mcp_connector_theme', true) ?: ($settings['theme_mode'] ?? 'mars-light');

        wp_localize_script('mcp-connector-admin', 'mcpConnector', array(
            'ajaxUrl'         => admin_url('admin-ajax.php'),
            'nonce'           => wp_create_nonce('mcp_connector_nonce'),
            'pluginUrl'       => MCP_CONNECTOR_PLUGIN_URL,
            'defaultBanner'   => MCP_CONNECTOR_PLUGIN_URL . 'assets/default-computing-planet-banner.svg',
            'restMcpEndpoint' => rest_url('mcp-connector/v1/mcp'),
            'refreshInterval' => intval($settings['refresh_interval'] ?? 30) * 1000,
            'lang'            => $lang,
            'theme'           => $theme,
            'urls'            => array(
                'dashboard'  => admin_url('admin.php?page=mcp-connector'),
                'connectors' => admin_url('admin.php?page=mcp-connector-list'),
                'playground' => admin_url('admin.php?page=mcp-connector-playground'),
                'configs'    => admin_url('admin.php?page=mcp-connector-configs'),
                'stats'      => admin_url('admin.php?page=mcp-connector-stats'),
                'settings'   => admin_url('admin.php?page=mcp-connector-settings'),
            ),
            'strings'         => array(
                'confirmDelete'   => __('Diesen MCP-Connector wirklich löschen?', 'mcp-connector'),
                'confirmBulkDel'  => __('Alle ausgewählten Connectors dauerhaft löschen?', 'mcp-connector'),
                'confirmClearLog' => __('Gesamtes Audit-Log wirklich leeren?', 'mcp-connector'),
                'testSuccess'     => __('Verbindung erfolgreich!', 'mcp-connector'),
                'testFailed'      => __('Verbindung fehlgeschlagen!', 'mcp-connector'),
                'copied'          => __('In die Zwischenablage kopiert!', 'mcp-connector'),
                'bannerSaved'     => __('Computing-Planet Banner (1400×650) gespeichert!', 'mcp-connector'),
                'bannerMediaTitle'=> __('Computing-Planet Banner wählen (Empfohlen: 1400 × 650 px)', 'mcp-connector'),
                'bannerMediaBtn'  => __('Als 1400×650 Hero-Banner platzieren', 'mcp-connector'),
            ),
        ));
    }

    /**
     * Helper to gather shared view context (Banner, Settings, Lang, Theme).
     */
    private function get_view_context($page_slug) {
        $settings   = MCP_Connector_Database::get_settings();
        $lang       = MCP_Connector_I18n::get_current_language();
        $theme      = get_user_meta(get_current_user_id(), 'mcp_connector_theme', true) ?: ($settings['theme_mode'] ?? 'mars-light');
        $banner_url = !empty($settings['banner_url']) ? $settings['banner_url'] : (MCP_CONNECTOR_PLUGIN_URL . 'assets/default-computing-planet-banner.svg');
        $banner_w   = 1400;
        $banner_h   = 650;
        if (!empty($settings['banner_attachment_id'])) {
            $meta = wp_get_attachment_metadata(intval($settings['banner_attachment_id']));
            if (is_array($meta) && !empty($meta['width']) && !empty($meta['height'])) {
                $banner_w = intval($meta['width']);
                $banner_h = intval($meta['height']);
            }
        }
        return array(
            'page_slug'        => $page_slug,
            'settings'         => $settings,
            'lang'             => $lang,
            'theme'            => $theme,
            'banner_url'       => $banner_url,
            'banner_width'     => $banner_w,
            'banner_height'    => $banner_h,
            'banner_is_custom' => !empty($settings['banner_url']),
            'gemini_pack'      => MCP_Connector_Presets::get_gemini_banner_pack(),
            'catalog_summary'  => MCP_Connector_Presets::get_catalog_summary(),
        );
    }

    public function render_dashboard_page() {
        $ctx           = $this->get_view_context('dashboard');
        $fleet_page    = MCP_Connector_Database::get_connectors_paginated(array('page' => 1, 'per_page' => 25));
        $connectors    = $fleet_page['items'];
        $total_fleet   = $fleet_page['total'];
        $stats         = MCP_Connector_Statistics::get_live_stats(7);
        $logs          = MCP_Connector_Database::get_logs(array('limit' => 8));
        include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    public function render_connectors_page() {
        $ctx           = $this->get_view_context('connectors');
        $fleet_page    = MCP_Connector_Database::get_connectors_paginated(array('page' => 1, 'per_page' => 25));
        $connectors    = $fleet_page['items'];
        $total_fleet   = $fleet_page['total'];
        include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/connectors.php';
    }

    public function render_playground_page() {
        $ctx        = $this->get_view_context('playground');
        $connectors = MCP_Connector_Database::get_connectors(array('limit' => 250, 'offset' => 0));
        include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/playground.php';
    }

    public function render_config_generator_page() {
        $ctx        = $this->get_view_context('configs');
        $connectors = MCP_Connector_Database::get_connectors(array('status' => 'active', 'limit' => 250, 'offset' => 0));
        $tokens     = MCP_Connector_Database::get_server_tokens();
        $wp_tools   = MCP_Connector_Server::get_tools_schema('admin');
        include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/config-generator.php';
    }

    public function render_statistics_page() {
        $ctx   = $this->get_view_context('stats');
        $stats = MCP_Connector_Statistics::get_live_stats(14);
        $logs  = MCP_Connector_Database::get_logs(array('limit' => 60));
        include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/statistics.php';
    }

    public function render_settings_page() {
        $ctx    = $this->get_view_context('settings');
        $tokens = MCP_Connector_Database::get_server_tokens();
        include MCP_CONNECTOR_PLUGIN_DIR . 'admin/views/settings.php';
    }

    /**
     * Common AJAX security guard.
     */
    private function verify_ajax_admin() {
        check_ajax_referer('mcp_connector_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'), 403);
        }
    }

    public function ajax_get_connector() {
        $this->verify_ajax_admin();
        $id  = intval($_POST['id'] ?? 0);
        $row = MCP_Connector_Database::get_connector($id);
        if (!$row) {
            wp_send_json_error(array('message' => 'Connector not found'));
        }
        wp_send_json_success(MCP_Connector_Database::sanitize_connector_for_output($row, false));
    }

    public function ajax_save_connector() {
        $this->verify_ajax_admin();
        $raw_cfg = isset($_POST['config']) ? wp_unslash($_POST['config']) : '{}';
        $decoded_cfg = json_decode($raw_cfg, true);
        if (!is_array($decoded_cfg)) {
            $decoded_cfg = array();
        }

        $data = array(
            'name'           => sanitize_text_field(wp_unslash($_POST['name'] ?? '')),
            'type'           => sanitize_key($_POST['type'] ?? 'mcp'),
            'transport'      => sanitize_text_field($_POST['transport'] ?? 'streamable-http'),
            'endpoint'       => wp_unslash($_POST['endpoint'] ?? ''),
            'auth_type'      => sanitize_text_field($_POST['auth_type'] ?? 'bearer'),
            'auth_header'    => sanitize_text_field(wp_unslash($_POST['auth_header'] ?? 'Authorization')),
            'api_key'        => wp_unslash($_POST['api_key'] ?? ''),
            'clear_api_key'  => !empty($_POST['clear_api_key']),
            'environment'    => sanitize_text_field($_POST['environment'] ?? 'production'),
            'tags'           => sanitize_text_field(wp_unslash($_POST['tags'] ?? '')),
            'status'         => sanitize_text_field($_POST['status'] ?? 'inactive'),
            'rate_limit_rpm' => intval($_POST['rate_limit_rpm'] ?? 60),
            'timeout_sec'    => intval($_POST['timeout_sec'] ?? 15),
            'priority'       => intval($_POST['priority'] ?? 10),
            'is_public'      => !empty($_POST['is_public']) ? 1 : 0,
            'description'    => sanitize_textarea_field(wp_unslash($_POST['description'] ?? '')),
            'config'         => $decoded_cfg,
        );

        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $ok = MCP_Connector_Database::update_connector($id, $data);
        } else {
            $id = MCP_Connector_Database::add_connector($data);
            $ok = (bool) $id;
        }

        if ($ok) {
            wp_send_json_success(array('id' => $id, 'message' => 'Connector erfolgreich gespeichert!'));
        }
        wp_send_json_error(array('message' => 'Speichern fehlgeschlagen. Bitte Name und Endpoint prüfen.'));
    }

    public function ajax_delete_connector() {
        $this->verify_ajax_admin();
        $id = intval($_POST['id'] ?? 0);
        if (MCP_Connector_Database::delete_connector($id)) {
            wp_send_json_success(array('message' => 'Connector gelöscht!'));
        }
        wp_send_json_error(array('message' => 'Löschen fehlgeschlagen.'));
    }

    public function ajax_toggle_status() {
        $this->verify_ajax_admin();
        $id     = intval($_POST['id'] ?? 0);
        $status = sanitize_text_field($_POST['status'] ?? 'inactive');
        if (MCP_Connector_Database::update_status($id, $status) !== false) {
            wp_send_json_success(array('message' => 'Status aktualisiert!', 'status' => $status));
        }
        wp_send_json_error(array('message' => 'Status-Update fehlgeschlagen.'));
    }

    public function ajax_bulk_action() {
        $this->verify_ajax_admin();
        $action = sanitize_key($_POST['bulk_action'] ?? '');
        $ids    = isset($_POST['ids']) ? array_map('intval', (array) $_POST['ids']) : array();
        $count  = MCP_Connector_Database::bulk_action($action, $ids);
        wp_send_json_success(array('count' => $count, 'message' => sprintf('%d Connector(s) aktualisiert.', $count)));
    }

    /**
     * Backward-compatible test endpoint (now accepts connector_id cleanly without leaking secrets in HTML).
     */
    public function ajax_test_connector() {
        $this->verify_ajax_admin();
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $res = MCP_Connector_Client::probe_and_discover($id);
            if (is_wp_error($res)) {
                wp_send_json_error(array('message' => $res->get_error_message()));
            }
            if (!empty($res['ok'])) {
                wp_send_json_success($res);
            }
            wp_send_json_error($res);
        }

        // Ad-hoc test from unsaved form fields (still SSRF-checked!)
        $endpoint = esc_url_raw(wp_unslash($_POST['endpoint'] ?? ''));
        $ssrf = MCP_Connector_Client::validate_url_ssrf($endpoint);
        if (is_wp_error($ssrf)) {
            wp_send_json_error(array('message' => $ssrf->get_error_message()));
        }
        $fake = (object) array(
            'id'          => 0,
            'name'        => 'Ad-Hoc Test',
            'endpoint'    => $endpoint,
            'transport'   => sanitize_text_field($_POST['transport'] ?? 'rest'),
            'auth_type'   => sanitize_text_field($_POST['auth_type'] ?? 'bearer'),
            'auth_header' => sanitize_text_field($_POST['auth_header'] ?? 'Authorization'),
            'api_key'     => wp_unslash($_POST['api_key'] ?? ''),
            'timeout_sec' => 10,
            'config'      => '{}',
        );
        $start = microtime(true);
        $resp  = wp_safe_remote_get($endpoint, array(
            'headers' => MCP_Connector_Client::build_headers($fake),
            'timeout' => 10,
        ));
        $ms = round((microtime(true) - $start) * 1000, 2);
        if (is_wp_error($resp)) {
            wp_send_json_error(array('message' => $resp->get_error_message()));
        }
        $code = wp_remote_retrieve_response_code($resp);
        if ($code >= 200 && $code < 400) {
            wp_send_json_success(array('message' => "HTTP {$code} OK ({$ms} ms)", 'latency_ms' => $ms));
        }
        wp_send_json_error(array('message' => "HTTP {$code} ({$ms} ms)"));
    }

    public function ajax_probe_connector() {
        $this->verify_ajax_admin();
        $id  = intval($_POST['id'] ?? 0);
        $res = MCP_Connector_Client::probe_and_discover($id);
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }
        wp_send_json_success($res);
    }

    public function ajax_test_all_connectors() {
        $this->verify_ajax_admin();
        $connectors = MCP_Connector_Database::get_connectors();
        $results    = array();
        $passed     = 0;
        $failed     = 0;
        foreach ($connectors as $c) {
            $r = MCP_Connector_Client::probe_and_discover($c->id);
            if (!is_wp_error($r)) {
                $results[] = $r;
                if (!empty($r['ok'])) $passed++; else $failed++;
            }
        }
        wp_send_json_success(array(
            'total'   => count($results),
            'passed'  => $passed,
            'failed'  => $failed,
            'results' => $results,
            'message' => sprintf('Batch-Probe abgeschlossen: %d OK, %d Fehler.', $passed, $failed),
        ));
    }

    public function ajax_playground_call() {
        $this->verify_ajax_admin();
        $connector_id = intval($_POST['connector_id'] ?? 0);
        $method       = sanitize_text_field(wp_unslash($_POST['method'] ?? 'tools/list'));
        $params_raw   = wp_unslash($_POST['params'] ?? '{}');
        $params       = json_decode($params_raw, true);
        if ($params === null && trim($params_raw) !== '' && trim($params_raw) !== '{}') {
            wp_send_json_error(array('message' => 'Ungültiges JSON in Params: ' . json_last_error_msg()));
        }

        // Special target: connector_id === 0 invokes the Built-in WordPress MCP Server directly!
        if ($connector_id === 0) {
            $req = new WP_REST_Request('POST', '/mcp-connector/v1/mcp');
            $req->set_header('content-type', 'application/json');
            $req->set_body(wp_json_encode(array(
                'jsonrpc' => '2.0',
                'id'      => wp_rand(1000, 99999),
                'method'  => $method,
                'params'  => is_array($params) ? $params : array(),
            )));
            $start = microtime(true);
            $resp  = MCP_Connector_Server::handle_request($req);
            $ms    = round((microtime(true) - $start) * 1000, 2);
            $data  = $resp->get_data();
            wp_send_json_success(array(
                'ok'          => $resp->get_status() === 200 && empty($data['error']),
                'http_status' => $resp->get_status(),
                'latency_ms'  => $ms,
                'data'        => $data,
                'raw_body'    => wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'headers'     => array('X-MCP-Server' => 'Affronter-WordPress-BuiltIn'),
                'curl'        => self::build_curl_preview(rest_url('mcp-connector/v1/mcp'), $method, $params ?: array(), true),
            ));
        }

        $connector = MCP_Connector_Database::get_connector($connector_id);
        if (!$connector) {
            wp_send_json_error(array('message' => 'Connector nicht gefunden.'));
        }

        $res = MCP_Connector_Client::jsonrpc_call($connector, $method, is_array($params) ? $params : array());
        $res['curl'] = self::build_curl_preview($connector->endpoint, $method, $params ?: array(), !empty($connector->api_key));
        wp_send_json_success($res);
    }

    private static function build_curl_preview($url, $method, $params, $has_auth) {
        $payload = wp_json_encode(array(
            'jsonrpc' => '2.0',
            'id'      => 1,
            'method'  => $method,
            'params'  => empty($params) ? (object) array() : $params,
        ), JSON_UNESCAPED_SLASHES);
        $cmd = "curl -X POST '" . esc_url_raw($url) . "' \\\n";
        $cmd .= "  -H 'Content-Type: application/json' \\\n";
        $cmd .= "  -H 'Accept: application/json, text/event-stream' \\\n";
        if ($has_auth) {
            $cmd .= "  -H 'Authorization: Bearer \$MCP_API_TOKEN' \\\n";
        }
        $cmd .= "  -d '" . str_replace("'", "'\\''", $payload) . "'";
        return $cmd;
    }

    public function ajax_install_blueprint() {
        $this->verify_ajax_admin();
        $bp_id = sanitize_key($_POST['blueprint_id'] ?? '');
        $bp    = MCP_Connector_Presets::get_blueprint_by_id($bp_id);
        if (!$bp) {
            wp_send_json_error(array('message' => 'Blueprint nicht gefunden.'));
        }
        $new_id = MCP_Connector_Database::add_connector(array(
            'name'        => $bp['name'],
            'type'        => $bp['type'],
            'transport'   => $bp['transport'],
            'endpoint'    => $bp['endpoint'],
            'auth_type'   => $bp['auth_type'],
            'auth_header' => $bp['auth_header'],
            'tags'        => $bp['tags'],
            'description' => $bp['description'],
            'status'      => ($bp['auth_type'] === 'none') ? 'active' : 'inactive',
        ));
        if ($new_id) {
            wp_send_json_success(array(
                'id'            => $new_id,
                'auth_required' => ($bp['auth_type'] !== 'none'),
                'message'       => sprintf('„%s“ installiert!%s', $bp['name'], ($bp['auth_type'] !== 'none') ? ' (Benötigt Auth-Token — klicke auf 🔑 Token setzen)' : ''),
            ));
        }
        wp_send_json_error(array('message' => 'Installation fehlgeschlagen.'));
    }

    /**
     * High-speed chunked batch-install from the 5,000-connector catalog using multi-row SQL INSERT.
     * Supports modes: all_5000, all_500 (alias), zero_auth, category, ids — with offset/limit chunking!
     */
    public function ajax_install_blueprint_batch() {
        $this->verify_ajax_admin();
        $mode     = sanitize_key($_POST['mode'] ?? 'ids');
        $category = sanitize_text_field(wp_unslash($_POST['category'] ?? ''));
        $ids      = isset($_POST['ids']) ? array_map('sanitize_key', (array) $_POST['ids']) : array();
        $offset   = max(0, intval($_POST['offset'] ?? 0));
        $limit    = max(50, min(2000, intval($_POST['limit'] ?? 1000)));

        $all = MCP_Connector_Presets::get_blueprints();
        $selected = array();

        if ($mode === 'all_5000' || $mode === 'all_500') {
            $selected = $all;
        } elseif ($mode === 'zero_auth') {
            $selected = array_values(array_filter($all, function($b) {
                return ($b['auth_type'] ?? '') === 'none';
            }));
        } elseif ($mode === 'category' && $category !== '') {
            $selected = array_values(array_filter($all, function($b) use ($category) {
                return ($b['category'] ?? '') === $category;
            }));
        } elseif (!empty($ids)) {
            $id_set = array_flip($ids);
            $selected = array_values(array_filter($all, function($b) use ($id_set) {
                return isset($id_set[$b['id'] ?? '']);
            }));
        }

        $total_selected = count($selected);
        if ($total_selected === 0) {
            wp_send_json_error(array('message' => 'Keine passenden Katalog-Einträge gefunden.'));
        }

        $slice = array_slice($selected, $offset, $limit);
        $res   = MCP_Connector_Database::bulk_insert_connectors($slice);
        $next_offset = $offset + count($slice);
        $has_more    = $next_offset < $total_selected;

        wp_send_json_success(array(
            'installed'   => $res['installed'],
            'skipped'     => $res['skipped'],
            'processed'   => $next_offset,
            'total'       => $total_selected,
            'has_more'    => $has_more,
            'next_offset' => $next_offset,
            'message'     => sprintf('%d neu installiert (%d bereits vorhanden übersprungen) — %d / %d verarbeitet.', $res['installed'], $res['skipped'], $next_offset, $total_selected),
        ));
    }

    /**
     * Quick-Set Authorization Token for any connector (solves 401 in 1 step) and optionally probes immediately.
     */
    public function ajax_quick_set_token() {
        $this->verify_ajax_admin();
        $id          = intval($_POST['id'] ?? 0);
        $token       = trim((string) wp_unslash($_POST['api_key'] ?? ''));
        $auth_type   = sanitize_key($_POST['auth_type'] ?? 'bearer');
        $auth_header = sanitize_text_field(wp_unslash($_POST['auth_header'] ?? 'Authorization'));
        $auto_probe  = !empty($_POST['auto_probe']);

        $existing = MCP_Connector_Database::get_connector($id);
        if (!$existing) {
            wp_send_json_error(array('message' => 'Connector nicht gefunden.'));
        }
        if ($token === '') {
            wp_send_json_error(array('message' => 'Bitte einen gültigen Token / API-Key eingeben.'));
        }

        if ($auth_type === 'bearer') {
            $token = preg_replace('/^Bearer\s+/i', '', $token);
        }

        $ok = MCP_Connector_Database::update_connector($id, array(
            'api_key'     => $token,
            'auth_type'   => $auth_type,
            'auth_header' => $auth_header ?: 'Authorization',
            'status'      => 'active',
        ));
        if (!$ok) {
            wp_send_json_error(array('message' => 'Token konnte nicht gespeichert werden.'));
        }

        $probe_result = null;
        if ($auto_probe) {
            $probe_result = MCP_Connector_Client::probe_and_discover($id);
        }

        wp_send_json_success(array(
            'message' => 'Authorization-Token verschlüsselt (AES-256-CBC) gespeichert!',
            'probe'   => is_wp_error($probe_result) ? null : $probe_result,
        ));
    }

    /**
     * Server-side paginated search/filter over all 5,000 catalog blueprints (returns only current page!).
     */
    public function ajax_query_catalog() {
        $this->verify_ajax_admin();
        $res = MCP_Connector_Presets::query_catalog(array(
            'search'      => wp_unslash($_POST['search'] ?? ''),
            'category'    => wp_unslash($_POST['category'] ?? 'all'),
            'auth_filter' => sanitize_key($_POST['auth_filter'] ?? 'all'),
            'transport'   => sanitize_text_field($_POST['transport'] ?? 'all'),
            'page'        => intval($_POST['page'] ?? 1),
            'per_page'    => intval($_POST['per_page'] ?? 24),
        ));
        wp_send_json_success($res);
    }

    /**
     * Server-side paginated search/filter over up to 5,000+ installed connectors in MySQL.
     */
    public function ajax_query_fleet() {
        $this->verify_ajax_admin();
        $res = MCP_Connector_Database::get_connectors_paginated(array(
            'search'      => wp_unslash($_POST['search'] ?? ''),
            'transport'   => sanitize_text_field($_POST['transport'] ?? 'all'),
            'status'      => sanitize_text_field($_POST['status'] ?? 'all'),
            'auth_state'  => sanitize_key($_POST['auth_state'] ?? 'all'),
            'page'        => intval($_POST['page'] ?? 1),
            'per_page'    => intval($_POST['per_page'] ?? 25),
        ));

        $clean = array();
        foreach ($res['items'] as $c) {
            $s = MCP_Connector_Database::sanitize_connector_for_output($c, false);
            $clean[] = array(
                'id'             => intval($s->id),
                'name'           => $s->name,
                'type'           => $s->type,
                'transport'      => $s->transport,
                'endpoint'       => $s->endpoint,
                'auth_type'      => $s->auth_type,
                'auth_header'    => $s->auth_header ?: 'Authorization',
                'has_api_key'    => (bool) $s->has_api_key,
                'api_key_masked' => $s->api_key_masked,
                'environment'    => $s->environment,
                'status'         => $s->status,
                'health_status'  => $s->health_status,
                'last_latency_ms'=> floatval($s->last_latency_ms),
                'last_sync'      => $s->last_sync,
                'description'    => $s->description,
                'is_public'      => intval($s->is_public),
                'tools_count'    => count($s->discovered_tools_decoded),
                'resources_count'=> count($s->discovered_resources_decoded),
                'prompts_count'  => count($s->discovered_prompts_decoded),
                'tools'          => array_slice($s->discovered_tools_decoded, 0, 25),
            );
        }

        wp_send_json_success(array(
            'items'       => $clean,
            'total'       => $res['total'],
            'page'        => $res['page'],
            'per_page'    => $res['per_page'],
            'total_pages' => $res['total_pages'],
        ));
    }

    /**
     * Return connector IDs for chunked batch probing (active or all, up to 5,000).
     */
    public function ajax_get_probe_ids() {
        $this->verify_ajax_admin();
        $status = sanitize_key($_POST['status'] ?? 'active');
        $limit  = max(1, min(5000, intval($_POST['limit'] ?? 500)));
        $ids    = MCP_Connector_Database::get_all_connector_ids($status, $limit);
        wp_send_json_success(array('ids' => $ids, 'count' => count($ids)));
    }

    /**
     * Legacy summary endpoint (returns summary + first 100 items to stay lightweight).
     */
    public function ajax_get_catalog_json() {
        $this->verify_ajax_admin();
        wp_send_json_success(array(
            'summary' => MCP_Connector_Presets::get_catalog_summary(),
            'items'   => array_slice(MCP_Connector_Presets::get_blueprints(), 0, 100),
        ));
    }

    public function ajax_export_bundle() {
        $this->verify_ajax_admin();
        wp_send_json_success(MCP_Connector_Database::export_connectors_bundle(false));
    }

    public function ajax_import_bundle() {
        $this->verify_ajax_admin();
        $json = wp_unslash($_POST['json'] ?? '');
        $res  = MCP_Connector_Database::import_connectors_json($json);
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }
        wp_send_json_success(array('imported' => $res, 'message' => sprintf('%d Connector(s) erfolgreich importiert!', $res)));
    }

    public function ajax_generate_config() {
        $this->verify_ajax_admin();
        $target = sanitize_key($_POST['target'] ?? 'claude');
        $config = MCP_Connector_Presets::generate_client_config($target, array(
            'only_active'     => !empty($_POST['only_active']),
            'include_wp_self' => !empty($_POST['include_wp_self']),
            'mask_secrets'    => !empty($_POST['mask_secrets']),
        ));
        wp_send_json_success(array('target' => $target, 'config' => $config));
    }

    public function ajax_get_stats() {
        $this->verify_ajax_admin();
        $days = intval($_POST['days'] ?? 7);
        wp_send_json_success(MCP_Connector_Statistics::get_live_stats($days));
    }

    public function ajax_clear_logs() {
        $this->verify_ajax_admin();
        MCP_Connector_Database::clear_logs();
        wp_send_json_success(array('message' => 'Audit-Log geleert.'));
    }

    public function ajax_export_csv() {
        $this->verify_ajax_admin();
        $days = intval($_POST['days'] ?? 30);
        wp_send_json_success(array(
            'filename' => 'affronter-mcp-telemetry-' . gmdate('Y-m-d') . '.csv',
            'csv'      => MCP_Connector_Statistics::export_csv($days),
        ));
    }

    /**
     * Direct drag-and-drop / file picker upload for the 1400x650 Computing-Planet Banner.
     */
    public function ajax_upload_banner_direct() {
        $this->verify_ajax_admin();
        if (!current_user_can('upload_files')) {
            wp_send_json_error(array('message' => 'Keine Upload-Berechtigung (upload_files).'));
        }
        if (empty($_FILES['banner_file']) || empty($_FILES['banner_file']['tmp_name'])) {
            wp_send_json_error(array('message' => 'Keine Bilddatei empfangen.'));
        }

        $file = $_FILES['banner_file'];
        $check = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
        $allowed_mimes = array('image/png', 'image/jpeg', 'image/webp', 'image/avif', 'image/gif');
        if (empty($check['type']) || !in_array($check['type'], $allowed_mimes, true)) {
            wp_send_json_error(array('message' => 'Bitte nur PNG, JPG, WebP oder AVIF hochladen (empfohlen: 1400×650 px).'));
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $uploaded = wp_handle_upload($file, array('test_form' => false));
        if (isset($uploaded['error'])) {
            wp_send_json_error(array('message' => $uploaded['error']));
        }

        $attachment = array(
            'post_mime_type' => $uploaded['type'],
            'post_title'     => sanitize_file_name(pathinfo($uploaded['file'], PATHINFO_FILENAME)),
            'post_content'   => '',
            'post_status'    => 'inherit',
        );
        $attach_id = wp_insert_attachment($attachment, $uploaded['file']);
        if (is_wp_error($attach_id)) {
            wp_send_json_error(array('message' => $attach_id->get_error_message()));
        }

        $attach_meta = wp_generate_attachment_metadata($attach_id, $uploaded['file']);
        wp_update_attachment_metadata($attach_id, $attach_meta);

        $width  = intval($attach_meta['width'] ?? 0);
        $height = intval($attach_meta['height'] ?? 0);
        $url    = $uploaded['url'];

        MCP_Connector_Database::save_settings(array(
            'banner_attachment_id' => $attach_id,
            'banner_url'           => $url,
        ));

        $exact_match = ($width === 1400 && $height === 650);
        wp_send_json_success(array(
            'attachment_id' => $attach_id,
            'url'           => $url,
            'width'         => $width,
            'height'        => $height,
            'exact_match'   => $exact_match,
            'message'       => $exact_match
                ? 'Perfekt! Computing-Planet Banner (exakt 1400×650 px) hochgeladen & aktiviert.'
                : sprintf('Banner (%d×%d px) hochgeladen & aktiviert. Zielformat ist 1400×650 px — automatisch responsiv eingepasst.', $width, $height),
        ));
    }

    public function ajax_save_banner() {
        $this->verify_ajax_admin();
        $saved = MCP_Connector_Database::save_settings(array(
            'banner_attachment_id'     => intval($_POST['banner_attachment_id'] ?? 0),
            'banner_url'               => esc_url_raw(wp_unslash($_POST['banner_url'] ?? '')),
            'banner_alt'               => sanitize_text_field(wp_unslash($_POST['banner_alt'] ?? '')),
            'banner_fit'               => sanitize_key($_POST['banner_fit'] ?? 'cover'),
            'banner_position'          => sanitize_text_field($_POST['banner_position'] ?? 'center center'),
            'banner_show_on_all_pages' => !empty($_POST['banner_show_on_all_pages']) ? 1 : 0,
            'banner_show_overlay'      => !empty($_POST['banner_show_overlay']) ? 1 : 0,
            'banner_overlay_opacity'   => intval($_POST['banner_overlay_opacity'] ?? 35),
            'banner_subtitle'          => sanitize_text_field(wp_unslash($_POST['banner_subtitle'] ?? '')),
        ));
        wp_send_json_success(array('settings' => $saved, 'message' => 'Computing-Planet Banner-Einstellungen gespeichert!'));
    }

    public function ajax_reset_banner() {
        $this->verify_ajax_admin();
        MCP_Connector_Database::save_settings(array(
            'banner_attachment_id' => 0,
            'banner_url'           => '',
        ));
        wp_send_json_success(array(
            'url'     => MCP_CONNECTOR_PLUGIN_URL . 'assets/default-computing-planet-banner.svg',
            'message' => 'Standard-Computing-Planet Mars Banner (1400×650 SVG) wiederhergestellt.',
        ));
    }

    public function ajax_save_settings() {
        $this->verify_ajax_admin();
        $input = array(
            'refresh_interval'          => intval($_POST['refresh_interval'] ?? 30),
            'enable_logging'            => !empty($_POST['enable_logging']) ? 1 : 0,
            'max_log_rows'              => intval($_POST['max_log_rows'] ?? 500),
            'request_timeout'           => intval($_POST['request_timeout'] ?? 15),
            'allow_local_endpoints'     => !empty($_POST['allow_local_endpoints']) ? 1 : 0,
            'circuit_breaker_threshold' => intval($_POST['circuit_breaker_threshold'] ?? 3),
            'circuit_cooldown_min'      => intval($_POST['circuit_cooldown_min'] ?? 10),
            'cron_watchdog_enabled'     => !empty($_POST['cron_watchdog_enabled']) ? 1 : 0,
            'cron_watchdog_interval'    => sanitize_key($_POST['cron_watchdog_interval'] ?? 'hourly'),
            'alert_webhook_url'         => esc_url_raw(wp_unslash($_POST['alert_webhook_url'] ?? '')),
            'alert_email'               => sanitize_email(wp_unslash($_POST['alert_email'] ?? '')),
            'enable_wp_mcp_server'      => !empty($_POST['enable_wp_mcp_server']) ? 1 : 0,
            'wp_mcp_server_name'        => sanitize_text_field(wp_unslash($_POST['wp_mcp_server_name'] ?? '')),
            'default_language'          => sanitize_key($_POST['default_language'] ?? 'de'),
            'theme_mode'                => sanitize_key($_POST['theme_mode'] ?? 'mars-light'),
        );
        $saved = MCP_Connector_Database::save_settings($input);
        MCP_Connector_Integration::sync_cron_schedule($saved);
        wp_send_json_success(array('settings' => $saved, 'message' => 'Alle Einstellungen gespeichert & Cron-Watchdog synchronisiert!'));
    }

    public function ajax_create_server_token() {
        $this->verify_ajax_admin();
        $label = sanitize_text_field(wp_unslash($_POST['label'] ?? 'MCP IDE Token'));
        $scope = sanitize_key($_POST['scope'] ?? 'read');
        $days  = intval($_POST['expires_days'] ?? 90);
        $res   = MCP_Connector_Database::create_server_token($label, $scope, $days);
        if (!$res) {
            wp_send_json_error(array('message' => 'Token konnte nicht erstellt werden.'));
        }
        wp_send_json_success($res);
    }

    public function ajax_revoke_server_token() {
        $this->verify_ajax_admin();
        $id = intval($_POST['id'] ?? 0);
        if (MCP_Connector_Database::revoke_server_token($id)) {
            wp_send_json_success(array('message' => 'Token widerrufen.'));
        }
        wp_send_json_error(array('message' => 'Widerruf fehlgeschlagen.'));
    }

    public function ajax_set_user_pref() {
        $this->verify_ajax_admin();
        $uid = get_current_user_id();
        if (!empty($_POST['lang']) && isset(MCP_Connector_I18n::get_languages()[$_POST['lang']])) {
            update_user_meta($uid, 'mcp_connector_lang', sanitize_key($_POST['lang']));
        }
        if (!empty($_POST['theme']) && in_array($_POST['theme'], array('mars-light', 'mars-night'), true)) {
            update_user_meta($uid, 'mcp_connector_theme', sanitize_key($_POST['theme']));
        }
        wp_send_json_success(array('message' => 'Präferenz gespeichert.'));
    }
}
