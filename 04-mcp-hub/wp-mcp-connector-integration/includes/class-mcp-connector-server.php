<?php
/**
 * Built-in WordPress MCP Server (JSON-RPC 2.0 over Streamable HTTP)
 *
 * Exposes this WordPress site as a spec-compliant MCP Server at:
 *   POST /wp-json/mcp-connector/v1/mcp
 *
 * Protected by Scoped Bearer Tokens (read / draft / admin) or authenticated WP Admin.
 * Safe by default: content creation tool ONLY creates drafts (zero accidental publishing).
 */

if (!defined('ABSPATH')) {
    exit;
}

class MCP_Connector_Server {

    const PROTOCOL_VERSION = '2025-03-26';

    /**
     * Handle incoming JSON-RPC 2.0 MCP request.
     */
    public static function handle_request(WP_REST_Request $request) {
        $start    = microtime(true);
        $settings = MCP_Connector_Database::get_settings();

        if (empty($settings['enable_wp_mcp_server'])) {
            return new WP_REST_Response(array(
                'jsonrpc' => '2.0',
                'id'      => null,
                'error'   => array('code' => -32000, 'message' => 'Built-in WordPress MCP Server is disabled in plugin settings.'),
            ), 403);
        }

        // Authenticate via Scoped Bearer Token OR logged-in manage_options user
        $scope = self::resolve_auth_scope($request);
        if (!$scope) {
            return new WP_REST_Response(array(
                'jsonrpc' => '2.0',
                'id'      => null,
                'error'   => array('code' => -32001, 'message' => 'Unauthorized: Provide a valid Bearer token (aff_mcp_...) created in MCP Settings.'),
            ), 401);
        }

        $body = $request->get_json_params();
        if (!is_array($body) || empty($body['method'])) {
            return new WP_REST_Response(array(
                'jsonrpc' => '2.0',
                'id'      => $body['id'] ?? null,
                'error'   => array('code' => -32600, 'message' => 'Invalid JSON-RPC 2.0 Request'),
            ), 400);
        }

        $id     = $body['id'] ?? null;
        $method = (string) $body['method'];
        $params = isset($body['params']) && is_array($body['params']) ? $body['params'] : array();

        $result = null;
        $error  = null;

        switch ($method) {
            case 'initialize':
                $result = array(
                    'protocolVersion' => self::PROTOCOL_VERSION,
                    'capabilities'    => array(
                        'tools'     => array('listChanged' => false),
                        'resources' => array('subscribe' => false, 'listChanged' => false),
                        'prompts'   => array('listChanged' => false),
                    ),
                    'serverInfo'      => array(
                        'name'    => $settings['wp_mcp_server_name'] ?: 'Affronter WordPress MCP Gateway',
                        'version' => MCP_CONNECTOR_VERSION,
                    ),
                );
                break;

            case 'notifications/initialized':
                return new WP_REST_Response(null, 204);

            case 'ping':
                $result = array(
                    'status' => 'ok',
                    'time'   => gmdate('c'),
                    'planet' => 'Mars Computing Planet Node',
                );
                break;

            case 'tools/list':
                $result = array('tools' => self::get_tools_schema($scope));
                break;

            case 'tools/call':
                $tool_name = sanitize_key($params['name'] ?? '');
                $tool_args = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : array();
                $call_res  = self::execute_tool($tool_name, $tool_args, $scope);
                if (is_wp_error($call_res)) {
                    $error = array('code' => -32602, 'message' => $call_res->get_error_message());
                } else {
                    $result = array(
                        'content' => array(
                            array(
                                'type' => 'text',
                                'text' => wp_json_encode($call_res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                            ),
                        ),
                    );
                }
                break;

            case 'resources/list':
                $result = array(
                    'resources' => array(
                        array(
                            'uri'         => 'wordpress://site/info',
                            'name'        => 'WordPress Site Info & Mars Sol Telemetry',
                            'description' => 'Site metadata, active version, and real-time Mars Sol Date (MSD).',
                            'mimeType'    => 'application/json',
                        ),
                        array(
                            'uri'         => 'wordpress://mcp/connectors',
                            'name'        => 'Configured MCP Connectors (Sanitized)',
                            'description' => 'List of registered MCP connectors without secrets.',
                            'mimeType'    => 'application/json',
                        ),
                    ),
                );
                break;

            case 'resources/read':
                $uri = (string) ($params['uri'] ?? '');
                if ($uri === 'wordpress://site/info') {
                    $data = self::tool_site_health_info();
                } elseif ($uri === 'wordpress://mcp/connectors') {
                    $data = self::tool_list_connectors(array());
                } else {
                    $error = array('code' => -32002, 'message' => 'Resource not found: ' . $uri);
                    $data  = null;
                }
                if (!$error) {
                    $result = array(
                        'contents' => array(
                            array(
                                'uri'      => $uri,
                                'mimeType' => 'application/json',
                                'text'     => wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
                            ),
                        ),
                    );
                }
                break;

            case 'prompts/list':
                $result = array(
                    'prompts' => array(
                        array(
                            'name'        => 'affronter_editorial_draft',
                            'description' => 'Draft a WordPress article following Affronter Mars Sol & SEO standards.',
                            'arguments'   => array(
                                array('name' => 'topic', 'description' => 'Article topic', 'required' => true),
                                array('name' => 'language', 'description' => 'de or en', 'required' => false),
                            ),
                        ),
                    ),
                );
                break;

            default:
                $error = array('code' => -32601, 'message' => 'Method not found: ' . $method);
                break;
        }

        $latency = round((microtime(true) - $start) * 1000, 2);
        MCP_Connector_Database::add_log(array(
            'connector_id'     => 0,
            'connector_name'   => 'WP Built-in MCP Server',
            'direction'        => 'inbound',
            'method'           => $method,
            'http_status'      => $error ? 400 : 200,
            'latency_ms'       => $latency,
            'success'          => $error ? 0 : 1,
            'request_preview'  => wp_json_encode($body),
            'response_preview' => wp_json_encode($error ? $error : $result),
            'error_message'    => $error ? ($error['message'] ?? '') : '',
            'actor'            => 'mcp-token:' . $scope,
        ));

        $payload = array(
            'jsonrpc' => '2.0',
            'id'      => $id,
        );
        if ($error) {
            $payload['error'] = $error;
        } else {
            $payload['result'] = $result;
        }

        return new WP_REST_Response($payload, 200);
    }

    /**
     * Resolve caller scope from Bearer token or WP Admin session.
     */
    private static function resolve_auth_scope(WP_REST_Request $request) {
        $auth_header = $request->get_header('authorization');
        if ($auth_header && stripos($auth_header, 'Bearer ') === 0) {
            $raw = trim(substr($auth_header, 7));
            $row = MCP_Connector_Database::verify_server_token($raw);
            if ($row) {
                return $row->scope;
            }
            return null;
        }
        if (current_user_can('manage_options')) {
            return 'admin';
        }
        return null;
    }

    /**
     * List MCP tool schemas filtered by caller scope.
     */
    public static function get_tools_schema($scope = 'read') {
        $tools = array(
            array(
                'name'        => 'wp_list_posts',
                'description' => 'Search and list WordPress posts or pages (read-only).',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'post_type' => array('type' => 'string', 'enum' => array('post', 'page'), 'default' => 'post'),
                        'search'    => array('type' => 'string', 'description' => 'Optional search keyword'),
                        'limit'     => array('type' => 'integer', 'default' => 10, 'maximum' => 50),
                    ),
                ),
            ),
            array(
                'name'        => 'wp_get_post',
                'description' => 'Retrieve full title, excerpt, status, and content of a WordPress post or page by ID.',
                'inputSchema' => array(
                    'type'       => 'object',
                    'required'   => array('id'),
                    'properties' => array(
                        'id' => array('type' => 'integer'),
                    ),
                ),
            ),
            array(
                'name'        => 'wp_list_categories_tags',
                'description' => 'List WordPress categories and tags with post counts.',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'taxonomy' => array('type' => 'string', 'enum' => array('category', 'post_tag'), 'default' => 'category'),
                    ),
                ),
            ),
            array(
                'name'        => 'wp_list_connectors',
                'description' => 'List configured Affronter MCP connectors with health, transport, and latency (secrets redacted).',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'status' => array('type' => 'string', 'enum' => array('all', 'active', 'inactive'), 'default' => 'all'),
                    ),
                ),
            ),
            array(
                'name'        => 'wp_site_health_info',
                'description' => 'Get WordPress site metadata, PHP/WP versions, connector counts, and live Mars Sol Date (MSD).',
                'inputSchema' => array('type' => 'object', 'properties' => (object) array()),
            ),
        );

        if (in_array($scope, array('draft', 'admin'), true)) {
            $tools[] = array(
                'name'        => 'wp_create_draft',
                'description' => 'Safely create a WordPress DRAFT post or page (never publishes automatically).',
                'inputSchema' => array(
                    'type'       => 'object',
                    'required'   => array('title', 'content'),
                    'properties' => array(
                        'title'     => array('type' => 'string'),
                        'content'   => array('type' => 'string'),
                        'post_type' => array('type' => 'string', 'enum' => array('post', 'page'), 'default' => 'post'),
                        'excerpt'   => array('type' => 'string'),
                    ),
                ),
            );
        }

        return $tools;
    }

    /**
     * Execute one of the built-in MCP tools.
     */
    private static function execute_tool($name, $args, $scope) {
        switch ($name) {
            case 'wp_list_posts':
                $post_type = in_array($args['post_type'] ?? 'post', array('post', 'page'), true) ? $args['post_type'] : 'post';
                $limit     = max(1, min(50, intval($args['limit'] ?? 10)));
                $query     = new WP_Query(array(
                    'post_type'      => $post_type,
                    'post_status'    => ($scope === 'admin') ? array('publish', 'draft') : 'publish',
                    'posts_per_page' => $limit,
                    's'              => sanitize_text_field($args['search'] ?? ''),
                    'no_found_rows'  => true,
                ));
                $items = array();
                foreach ($query->posts as $p) {
                    $items[] = array(
                        'id'       => $p->ID,
                        'title'    => $p->post_title,
                        'slug'     => $p->post_name,
                        'status'   => $p->post_status,
                        'date'     => $p->post_date_gmt,
                        'url'      => get_permalink($p->ID),
                    );
                }
                return array('count' => count($items), 'items' => $items);

            case 'wp_get_post':
                $post = get_post(intval($args['id'] ?? 0));
                if (!$post || ($post->post_status !== 'publish' && $scope === 'read')) {
                    return new WP_Error('not_found', 'Post not found or not accessible with current scope.');
                }
                return array(
                    'id'      => $post->ID,
                    'title'   => $post->post_title,
                    'status'  => $post->post_status,
                    'type'    => $post->post_type,
                    'excerpt' => $post->post_excerpt,
                    'content' => wp_strip_all_tags($post->post_content),
                    'url'     => get_permalink($post->ID),
                );

            case 'wp_list_categories_tags':
                $tax = in_array($args['taxonomy'] ?? 'category', array('category', 'post_tag'), true) ? $args['taxonomy'] : 'category';
                $terms = get_terms(array('taxonomy' => $tax, 'hide_empty' => false, 'number' => 100));
                if (is_wp_error($terms)) {
                    return $terms;
                }
                return array_map(function($t) {
                    return array('id' => $t->term_id, 'name' => $t->name, 'slug' => $t->slug, 'count' => $t->count);
                }, $terms);

            case 'wp_list_connectors':
                return self::tool_list_connectors($args);

            case 'wp_site_health_info':
                return self::tool_site_health_info();

            case 'wp_create_draft':
                if (!in_array($scope, array('draft', 'admin'), true)) {
                    return new WP_Error('forbidden_scope', 'This token only has "read" scope. Create a "draft" or "admin" token.');
                }
                $title   = sanitize_text_field($args['title'] ?? '');
                $content = wp_kses_post($args['content'] ?? '');
                if ($title === '') {
                    return new WP_Error('missing_title', 'Title is required.');
                }
                $ptype = in_array($args['post_type'] ?? 'post', array('post', 'page'), true) ? $args['post_type'] : 'post';
                $post_id = wp_insert_post(array(
                    'post_title'   => $title,
                    'post_content' => $content,
                    'post_excerpt' => sanitize_textarea_field($args['excerpt'] ?? ''),
                    'post_status'  => 'draft', // Always draft!
                    'post_type'    => $ptype,
                ), true);
                if (is_wp_error($post_id)) {
                    return $post_id;
                }
                return array(
                    'created'  => true,
                    'id'       => $post_id,
                    'status'   => 'draft',
                    'edit_url' => admin_url('post.php?post=' . $post_id . '&action=edit'),
                );

            default:
                return new WP_Error('unknown_tool', 'Unknown tool: ' . $name);
        }
    }

    private static function tool_list_connectors($args) {
        $rows = MCP_Connector_Database::get_connectors(array('status' => $args['status'] ?? 'all'));
        return array_map(function($r) {
            $s = MCP_Connector_Database::sanitize_connector_for_output($r, false);
            return array(
                'id'            => intval($s->id),
                'name'          => $s->name,
                'type'          => $s->type,
                'transport'     => $s->transport,
                'endpoint'      => $s->endpoint,
                'status'        => $s->status,
                'health_status' => $s->health_status,
                'latency_ms'    => floatval($s->last_latency_ms),
                'tools_count'   => count($s->discovered_tools_decoded),
            );
        }, $rows);
    }

    private static function tool_site_health_info() {
        $jd_utc = (time() / 86400.0) + 2440587.5;
        $jd_tt  = $jd_utc + (69.184 / 86400.0);
        $msd    = (($jd_tt - 2451549.5) / 1.0274912517) + 44796.0 - 0.0009626;
        return array(
            'site_name'       => get_bloginfo('name'),
            'site_url'        => home_url(),
            'wp_version'      => get_bloginfo('version'),
            'php_version'     => PHP_VERSION,
            'plugin_version'  => MCP_CONNECTOR_VERSION,
            'ecosystem'       => 'Affronter Cloud AI-Ecosystem',
            'mars_sol_date'   => round($msd, 5),
            'connectors_total'=> count(MCP_Connector_Database::get_connectors()),
            'timestamp_utc'   => gmdate('c'),
        );
    }
}
