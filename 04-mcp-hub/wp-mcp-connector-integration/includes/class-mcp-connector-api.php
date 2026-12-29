<?php
/**
 * MCP Connector REST API v2.0.0
 *
 * Namespace: /wp-json/mcp-connector/v1/
 * Includes CRUD, Probe/Discovery, Telemetry, Audit Logs, Export, and Built-in WordPress MCP Server (/mcp).
 */

if (!defined('ABSPATH')) {
    exit;
}

class MCP_Connector_API {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes() {
        $namespace = 'mcp-connector/v1';

        // Built-in WordPress JSON-RPC 2.0 MCP Server endpoint (handles its own Bearer Token / Admin auth)
        register_rest_route($namespace, '/mcp', array(
            'methods'             => array('POST', 'GET'),
            'callback'            => array($this, 'handle_mcp_server'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route($namespace, '/connectors', array(
            array(
                'methods'             => 'GET',
                'callback'            => array($this, 'get_connectors'),
                'permission_callback' => array($this, 'check_permission'),
            ),
            array(
                'methods'             => 'POST',
                'callback'            => array($this, 'create_connector'),
                'permission_callback' => array($this, 'check_permission'),
            ),
        ));

        register_rest_route($namespace, '/connectors/(?P<id>\d+)', array(
            array(
                'methods'             => 'GET',
                'callback'            => array($this, 'get_connector'),
                'permission_callback' => array($this, 'check_permission'),
            ),
            array(
                'methods'             => array('PUT', 'PATCH'),
                'callback'            => array($this, 'update_connector'),
                'permission_callback' => array($this, 'check_permission'),
            ),
            array(
                'methods'             => 'DELETE',
                'callback'            => array($this, 'delete_connector'),
                'permission_callback' => array($this, 'check_permission'),
            ),
        ));

        register_rest_route($namespace, '/connectors/(?P<id>\d+)/probe', array(
            'methods'             => 'POST',
            'callback'            => array($this, 'probe_connector'),
            'permission_callback' => array($this, 'check_permission'),
        ));

        register_rest_route($namespace, '/statistics', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'get_statistics'),
            'permission_callback' => array($this, 'check_permission'),
        ));

        register_rest_route($namespace, '/logs', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'get_logs'),
            'permission_callback' => array($this, 'check_permission'),
        ));

        register_rest_route($namespace, '/export', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'export_bundle'),
            'permission_callback' => array($this, 'check_permission'),
        ));
    }

    public function check_permission() {
        return current_user_can('manage_options');
    }

    public function handle_mcp_server(WP_REST_Request $request) {
        if ($request->get_method() === 'GET') {
            $settings = MCP_Connector_Database::get_settings();
            return rest_ensure_response(array(
                'name'            => $settings['wp_mcp_server_name'],
                'protocol'        => 'MCP JSON-RPC 2.0 (Streamable HTTP)',
                'protocolVersion' => MCP_Connector_Server::PROTOCOL_VERSION,
                'endpoint'        => rest_url('mcp-connector/v1/mcp'),
                'enabled'         => !empty($settings['enable_wp_mcp_server']),
                'auth'            => 'Bearer token (aff_mcp_...) via Authorization header',
            ));
        }
        return MCP_Connector_Server::handle_request($request);
    }

    public function get_connectors($request) {
        $rows = MCP_Connector_Database::get_connectors(array(
            'status'      => $request->get_param('status'),
            'type'        => $request->get_param('type'),
            'transport'   => $request->get_param('transport'),
            'environment' => $request->get_param('environment'),
            'search'      => $request->get_param('search'),
        ));
        $sanitized = array_map(function($r) {
            return MCP_Connector_Database::sanitize_connector_for_output($r, false);
        }, $rows);
        return rest_ensure_response($sanitized);
    }

    public function get_connector($request) {
        $connector = MCP_Connector_Database::get_connector($request->get_param('id'));
        if (!$connector) {
            return new WP_Error('not_found', 'Connector not found', array('status' => 404));
        }
        return rest_ensure_response(MCP_Connector_Database::sanitize_connector_for_output($connector, false));
    }

    public function create_connector($request) {
        $data = $request->get_json_params();
        $id   = MCP_Connector_Database::add_connector($data ?: array());
        if ($id) {
            return rest_ensure_response(array('id' => $id, 'message' => 'Connector created'));
        }
        return new WP_Error('create_failed', 'Failed to create connector', array('status' => 400));
    }

    public function update_connector($request) {
        $id     = intval($request->get_param('id'));
        $data   = $request->get_json_params();
        $result = MCP_Connector_Database::update_connector($id, $data ?: array());
        if ($result) {
            return rest_ensure_response(array('id' => $id, 'message' => 'Connector updated'));
        }
        return new WP_Error('update_failed', 'Failed to update connector', array('status' => 400));
    }

    public function delete_connector($request) {
        $result = MCP_Connector_Database::delete_connector($request->get_param('id'));
        if ($result) {
            return rest_ensure_response(array('message' => 'Connector deleted'));
        }
        return new WP_Error('delete_failed', 'Failed to delete connector', array('status' => 404));
    }

    public function probe_connector($request) {
        $res = MCP_Connector_Client::probe_and_discover($request->get_param('id'));
        if (is_wp_error($res)) {
            return $res;
        }
        return rest_ensure_response($res);
    }

    public function get_statistics($request) {
        $days = intval($request->get_param('days') ?: 7);
        return rest_ensure_response(MCP_Connector_Statistics::get_live_stats($days));
    }

    public function get_logs($request) {
        return rest_ensure_response(MCP_Connector_Database::get_logs(array(
            'limit'        => intval($request->get_param('limit') ?: 50),
            'connector_id' => intval($request->get_param('connector_id') ?: 0),
        )));
    }

    public function export_bundle($request) {
        return rest_ensure_response(MCP_Connector_Database::export_connectors_bundle(false));
    }
}
