<?php
/**
 * MCP Connector Integration - Database Handler v2.0.0
 *
 * Handles custom tables (connectors, statistics, logs, scoped server tokens),
 * AES-256-CBC secret encryption at rest, CRUD, bulk operations, and JSON import/export.
 */

if (!defined('ABSPATH')) {
    exit;
}

class MCP_Connector_Database {

    const SCHEMA_VERSION = '2.0.0';

    /**
     * Create or upgrade database tables safely via dbDelta.
     */
    public static function create_tables() {
        global $wpdb;

        $charset_collate  = $wpdb->get_charset_collate();
        $connectors_table = $wpdb->prefix . 'mcp_connectors';
        $stats_table      = $wpdb->prefix . 'mcp_connector_stats';
        $logs_table       = $wpdb->prefix . 'mcp_connector_logs';
        $tokens_table     = $wpdb->prefix . 'mcp_server_tokens';

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // 1. Connectors table (backward-compatible with v1.0.0 + power-user v2.0.0 columns)
        $sql_connectors = "CREATE TABLE $connectors_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            slug varchar(190) DEFAULT '',
            type varchar(100) NOT NULL DEFAULT 'mcp',
            transport varchar(50) NOT NULL DEFAULT 'streamable-http',
            endpoint varchar(500) NOT NULL,
            auth_type varchar(50) NOT NULL DEFAULT 'bearer',
            auth_header varchar(100) DEFAULT 'Authorization',
            api_key text DEFAULT NULL,
            environment varchar(50) NOT NULL DEFAULT 'production',
            tags varchar(500) DEFAULT '',
            status varchar(50) NOT NULL DEFAULT 'inactive',
            health_status varchar(50) NOT NULL DEFAULT 'unknown',
            last_latency_ms float DEFAULT 0,
            consecutive_failures int(11) NOT NULL DEFAULT 0,
            circuit_open_until datetime DEFAULT NULL,
            rate_limit_rpm int(11) NOT NULL DEFAULT 60,
            timeout_sec int(11) NOT NULL DEFAULT 15,
            priority int(11) NOT NULL DEFAULT 10,
            is_public tinyint(1) NOT NULL DEFAULT 0,
            description text DEFAULT NULL,
            discovered_tools longtext DEFAULT NULL,
            discovered_resources longtext DEFAULT NULL,
            discovered_prompts longtext DEFAULT NULL,
            server_info longtext DEFAULT NULL,
            config longtext DEFAULT NULL,
            last_sync datetime DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY status (status),
            KEY type (type),
            KEY transport (transport),
            KEY environment (environment),
            KEY health_status (health_status)
        ) $charset_collate;";
        dbDelta($sql_connectors);

        // 2. Daily aggregated statistics table
        $sql_stats = "CREATE TABLE $stats_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            connector_id bigint(20) unsigned NOT NULL,
            requests_count int(11) DEFAULT 0,
            success_count int(11) DEFAULT 0,
            error_count int(11) DEFAULT 0,
            avg_response_time float DEFAULT 0,
            min_response_time float DEFAULT 0,
            max_response_time float DEFAULT 0,
            last_request datetime DEFAULT NULL,
            date date NOT NULL,
            PRIMARY KEY  (id),
            KEY connector_id (connector_id),
            KEY date (date),
            KEY connector_date (connector_id, date)
        ) $charset_collate;";
        dbDelta($sql_stats);

        // 3. Detailed request & audit log table
        $sql_logs = "CREATE TABLE $logs_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            connector_id bigint(20) unsigned DEFAULT 0,
            connector_name varchar(255) DEFAULT '',
            direction varchar(20) NOT NULL DEFAULT 'outbound',
            method varchar(120) NOT NULL DEFAULT 'GET',
            http_status int(11) DEFAULT 0,
            latency_ms float DEFAULT 0,
            success tinyint(1) NOT NULL DEFAULT 1,
            request_preview text DEFAULT NULL,
            response_preview text DEFAULT NULL,
            error_message text DEFAULT NULL,
            actor varchar(120) DEFAULT 'system',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY connector_id (connector_id),
            KEY success (success),
            KEY direction (direction),
            KEY created_at (created_at)
        ) $charset_collate;";
        dbDelta($sql_logs);

        // 4. Built-in WordPress MCP Server scoped tokens (stored as SHA-256 hash)
        $sql_tokens = "CREATE TABLE $tokens_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            label varchar(255) NOT NULL,
            token_prefix varchar(32) NOT NULL,
            token_hash char(64) NOT NULL,
            scope varchar(50) NOT NULL DEFAULT 'read',
            status varchar(20) NOT NULL DEFAULT 'active',
            usage_count bigint(20) unsigned NOT NULL DEFAULT 0,
            last_used_at datetime DEFAULT NULL,
            expires_at datetime DEFAULT NULL,
            created_by bigint(20) unsigned DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY token_hash (token_hash),
            KEY status (status)
        ) $charset_collate;";
        dbDelta($sql_tokens);

        update_option('mcp_connector_db_version', self::SCHEMA_VERSION);
    }

    /**
     * Ensure schema is upgraded when plugin updates without deactivation/reactivation.
     */
    public static function maybe_upgrade() {
        $installed = get_option('mcp_connector_db_version', '1.0.0');
        if (version_compare($installed, self::SCHEMA_VERSION, '<')) {
            self::create_tables();
        }
    }

    /**
     * Encrypt a secret (API key) at rest using WordPress salts.
     */
    public static function encrypt_secret($plaintext) {
        $plaintext = (string) $plaintext;
        if ($plaintext === '') {
            return '';
        }
        // Avoid double encryption
        if (strpos($plaintext, 'enc::v1::') === 0) {
            return $plaintext;
        }
        if (!function_exists('openssl_encrypt')) {
            return $plaintext;
        }
        $key = hash('sha256', wp_salt('auth') . '|affronter_mcp_vault', true);
        $iv  = random_bytes(16);
        $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            return $plaintext;
        }
        return 'enc::v1::' . base64_encode($iv . $cipher);
    }

    /**
     * Decrypt a stored secret (supports legacy v1.0.0 plaintext gracefully).
     */
    public static function decrypt_secret($stored) {
        $stored = (string) $stored;
        if ($stored === '') {
            return '';
        }
        if (strpos($stored, 'enc::v1::') !== 0) {
            return $stored;
        }
        if (!function_exists('openssl_decrypt')) {
            return '';
        }
        $raw = base64_decode(substr($stored, 9), true);
        if ($raw === false || strlen($raw) <= 16) {
            return '';
        }
        $iv     = substr($raw, 0, 16);
        $cipher = substr($raw, 16);
        $key    = hash('sha256', wp_salt('auth') . '|affronter_mcp_vault', true);
        $plain  = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return $plain === false ? '' : $plain;
    }

    /**
     * Return a masked display version of an API key (never expose raw secret in HTML).
     */
    public static function mask_secret($stored) {
        $plain = self::decrypt_secret($stored);
        $len   = strlen($plain);
        if ($len === 0) {
            return '';
        }
        if ($len <= 8) {
            return str_repeat('•', $len);
        }
        return substr($plain, 0, 4) . '••••••••' . substr($plain, -4);
    }

    /**
     * Sanitize connector object for API/UI output (never returns raw API key by default).
     */
    public static function sanitize_connector_for_output($row, $include_raw_secret = false) {
        if (!$row) {
            return null;
        }
        $out = clone $row;
        $raw = self::decrypt_secret($row->api_key ?? '');
        $out->has_api_key    = $raw !== '';
        $out->api_key_masked = self::mask_secret($row->api_key ?? '');
        if ($include_raw_secret) {
            $out->api_key = $raw;
        } else {
            unset($out->api_key);
        }
        $out->config_decoded               = json_decode($row->config ?? '{}', true) ?: array();
        $out->discovered_tools_decoded     = json_decode($row->discovered_tools ?? '[]', true) ?: array();
        $out->discovered_resources_decoded = json_decode($row->discovered_resources ?? '[]', true) ?: array();
        $out->discovered_prompts_decoded   = json_decode($row->discovered_prompts ?? '[]', true) ?: array();
        $out->server_info_decoded          = json_decode($row->server_info ?? '{}', true) ?: array();
        return $out;
    }

    /**
     * Get all connectors with optional filters.
     */
    public static function get_connectors($args = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_connectors';

        // Backward compatibility: string argument was $status in v1.0.0
        if (is_string($args)) {
            $args = array('status' => $args);
        }
        if (!is_array($args)) {
            $args = array();
        }

        $where  = array('1=1');
        $params = array();

        if (!empty($args['status']) && $args['status'] !== 'all') {
            $where[]  = 'status = %s';
            $params[] = sanitize_text_field($args['status']);
        }
        if (!empty($args['type']) && $args['type'] !== 'all') {
            $where[]  = 'type = %s';
            $params[] = sanitize_text_field($args['type']);
        }
        if (!empty($args['transport']) && $args['transport'] !== 'all') {
            $where[]  = 'transport = %s';
            $params[] = sanitize_text_field($args['transport']);
        }
        if (!empty($args['environment']) && $args['environment'] !== 'all') {
            $where[]  = 'environment = %s';
            $params[] = sanitize_text_field($args['environment']);
        }
        if (isset($args['is_public'])) {
            $where[]  = 'is_public = %d';
            $params[] = intval($args['is_public']);
        }
        if (!empty($args['search'])) {
            $like     = '%' . $wpdb->esc_like(sanitize_text_field($args['search'])) . '%';
            $where[]  = '(name LIKE %s OR type LIKE %s OR endpoint LIKE %s OR tags LIKE %s OR description LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT * FROM $table WHERE " . implode(' AND ', $where) . " ORDER BY priority ASC, created_at DESC";
        if (!empty($args['limit'])) {
            $sql .= $wpdb->prepare(' LIMIT %d OFFSET %d', max(1, intval($args['limit'])), max(0, intval($args['offset'] ?? 0)));
        }
        if (!empty($params)) {
            $sql = $wpdb->prepare($sql, $params);
        }
        return $wpdb->get_results($sql);
    }

    /**
     * Server-side paginated connector query for 5,000+ scale without memory/DOM bloat.
     */
    public static function get_connectors_paginated($args = array()) {
        global $wpdb;
        $table    = $wpdb->prefix . 'mcp_connectors';
        $page     = max(1, intval($args['page'] ?? 1));
        $per_page = max(1, min(500, intval($args['per_page'] ?? 25)));
        $offset   = ($page - 1) * $per_page;

        $where  = array('1=1');
        $params = array();

        if (!empty($args['status']) && $args['status'] !== 'all') {
            $where[]  = 'status = %s';
            $params[] = sanitize_text_field($args['status']);
        }
        if (!empty($args['transport']) && $args['transport'] !== 'all') {
            $where[]  = 'transport = %s';
            $params[] = sanitize_text_field($args['transport']);
        }
        if (!empty($args['environment']) && $args['environment'] !== 'all') {
            $where[]  = 'environment = %s';
            $params[] = sanitize_text_field($args['environment']);
        }
        if (!empty($args['auth_state']) && $args['auth_state'] !== 'all') {
            if ($args['auth_state'] === 'none') {
                $where[] = "auth_type = 'none'";
            } elseif ($args['auth_state'] === 'missing') {
                $where[] = "auth_type != 'none' AND (api_key IS NULL OR api_key = '')";
            } elseif ($args['auth_state'] === 'configured') {
                $where[] = "auth_type != 'none' AND api_key IS NOT NULL AND api_key != ''";
            }
        }
        if (!empty($args['search'])) {
            $like     = '%' . $wpdb->esc_like(sanitize_text_field($args['search'])) . '%';
            $where[]  = '(name LIKE %s OR type LIKE %s OR endpoint LIKE %s OR tags LIKE %s OR description LIKE %s OR health_status LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where_sql = implode(' AND ', $where);
        $count_sql = "SELECT COUNT(*) FROM $table WHERE $where_sql";
        if (!empty($params)) {
            $count_sql = $wpdb->prepare($count_sql, $params);
        }
        $total = intval($wpdb->get_var($count_sql));

        $rows_params   = $params;
        $rows_params[] = $per_page;
        $rows_params[] = $offset;
        $rows_sql      = $wpdb->prepare(
            "SELECT * FROM $table WHERE $where_sql ORDER BY priority ASC, id DESC LIMIT %d OFFSET %d",
            $rows_params
        );
        $items = $wpdb->get_results($rows_sql);

        return array(
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => max(1, (int) ceil($total / $per_page)),
        );
    }

    /**
     * Fast query returning only connector IDs for chunked batch probing across up to 30,000+ rows.
     */
    public static function get_all_connector_ids($status = 'all', $limit = 30000) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_connectors';
        $limit = max(1, min(35000, intval($limit)));
        if ($status && $status !== 'all') {
            return array_map('intval', $wpdb->get_col($wpdb->prepare(
                "SELECT id FROM $table WHERE status = %s ORDER BY priority ASC, id DESC LIMIT %d",
                sanitize_text_field($status),
                $limit
            )));
        }
        return array_map('intval', $wpdb->get_col($wpdb->prepare(
            "SELECT id FROM $table ORDER BY priority ASC, id DESC LIMIT %d",
            $limit
        )));
    }

    /**
     * High-speed batched multi-row SQL INSERT (250 rows/query) with low-RAM MD5 deduplication.
     * Scales smoothly to 30,000+ connectors without hitting PHP memory_limit or max_execution_time.
     */
    public static function bulk_insert_connectors($rows) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_connectors';
        if (empty($rows) || !is_array($rows)) {
            return array('installed' => 0, 'skipped' => 0);
        }

        // Load compact 32-byte MD5 hashes of existing (name|endpoint) pairs directly from MySQL
        $existing_hashes = $wpdb->get_col("SELECT MD5(CONCAT(LOWER(TRIM(name)), '|', LOWER(TRIM(endpoint)))) FROM $table");
        $seen = is_array($existing_hashes) ? array_flip($existing_hashes) : array();
        unset($existing_hashes);

        $to_insert = array();
        $skipped   = 0;
        foreach ($rows as $bp) {
            $name = sanitize_text_field($bp['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $transport = self::sanitize_transport($bp['transport'] ?? 'streamable-http');
            $endpoint  = self::sanitize_endpoint($bp['endpoint'] ?? '', $transport);
            $key       = md5(strtolower(trim($name)) . '|' . strtolower(trim($endpoint)));
            if (isset($seen[$key])) {
                $skipped++;
                continue;
            }
            $seen[$key] = true;
            $auth_type  = self::sanitize_auth_type($bp['auth_type'] ?? 'bearer');
            $to_insert[] = array(
                'name'           => $name,
                'slug'           => sanitize_title($bp['id'] ?? $name),
                'type'           => sanitize_key($bp['type'] ?? 'mcp') ?: 'mcp',
                'transport'      => $transport,
                'endpoint'       => $endpoint,
                'auth_type'      => $auth_type,
                'auth_header'    => sanitize_text_field($bp['auth_header'] ?? 'Authorization'),
                'api_key'        => '',
                'environment'    => self::sanitize_environment($bp['environment'] ?? 'production'),
                'tags'           => sanitize_text_field($bp['tags'] ?? ''),
                'status'         => ($auth_type === 'none') ? 'active' : 'inactive',
                'rate_limit_rpm' => 60,
                'timeout_sec'    => 15,
                'priority'       => 10,
                'is_public'      => 0,
                'description'    => sanitize_textarea_field($bp['description'] ?? ''),
                'config'         => '{}',
            );
        }

        $installed = 0;
        $chunks = array_chunk($to_insert, 250);
        foreach ($chunks as $chunk) {
            $placeholders = array();
            $values       = array();
            foreach ($chunk as $r) {
                $placeholders[] = '(%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%d,%d,%d,%d,%s,%s)';
                $values[] = $r['name'];
                $values[] = $r['slug'];
                $values[] = $r['type'];
                $values[] = $r['transport'];
                $values[] = $r['endpoint'];
                $values[] = $r['auth_type'];
                $values[] = $r['auth_header'];
                $values[] = $r['api_key'];
                $values[] = $r['environment'];
                $values[] = $r['tags'];
                $values[] = $r['status'];
                $values[] = $r['rate_limit_rpm'];
                $values[] = $r['timeout_sec'];
                $values[] = $r['priority'];
                $values[] = $r['is_public'];
                $values[] = $r['description'];
                $values[] = $r['config'];
            }
            $sql = "INSERT INTO $table
                (name, slug, type, transport, endpoint, auth_type, auth_header, api_key, environment, tags, status, rate_limit_rpm, timeout_sec, priority, is_public, description, config)
                VALUES " . implode(', ', $placeholders);
            $res = $wpdb->query($wpdb->prepare($sql, $values));
            if ($res !== false) {
                $installed += intval($res);
            }
        }

        return array('installed' => $installed, 'skipped' => $skipped);
    }

    /**
     * Get connector by ID.
     */
    public static function get_connector($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_connectors';
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", intval($id)));
    }

    /**
     * Add connector.
     */
    public static function add_connector($data) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_connectors';

        $name = sanitize_text_field($data['name'] ?? '');
        if ($name === '') {
            return false;
        }

        $slug = !empty($data['slug']) ? sanitize_title($data['slug']) : sanitize_title($name);
        $config = $data['config'] ?? array();
        if (is_string($config)) {
            $decoded = json_decode($config, true);
            $config  = is_array($decoded) ? $decoded : array();
        }

        $api_key_raw = isset($data['api_key']) ? trim((string) $data['api_key']) : '';

        $row = array(
            'name'          => $name,
            'slug'          => $slug,
            'type'          => sanitize_key($data['type'] ?? 'mcp') ?: 'mcp',
            'transport'     => self::sanitize_transport($data['transport'] ?? 'streamable-http'),
            'endpoint'      => self::sanitize_endpoint($data['endpoint'] ?? '', $data['transport'] ?? 'streamable-http'),
            'auth_type'     => self::sanitize_auth_type($data['auth_type'] ?? 'bearer'),
            'auth_header'   => sanitize_text_field($data['auth_header'] ?? 'Authorization'),
            'api_key'       => self::encrypt_secret($api_key_raw),
            'environment'   => self::sanitize_environment($data['environment'] ?? 'production'),
            'tags'          => sanitize_text_field($data['tags'] ?? ''),
            'status'        => self::sanitize_status($data['status'] ?? 'inactive'),
            'rate_limit_rpm'=> max(1, intval($data['rate_limit_rpm'] ?? 60)),
            'timeout_sec'   => max(2, min(120, intval($data['timeout_sec'] ?? 15))),
            'priority'      => intval($data['priority'] ?? 10),
            'is_public'     => !empty($data['is_public']) ? 1 : 0,
            'description'   => sanitize_textarea_field($data['description'] ?? ''),
            'config'        => wp_json_encode($config),
        );

        $formats = array('%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%d','%d','%d','%d','%s','%s');
        $inserted = $wpdb->insert($table, $row, $formats);
        return $inserted ? $wpdb->insert_id : false;
    }

    /**
     * Update connector (preserves existing encrypted API key if blank and keep_api_key is true).
     */
    public static function update_connector($id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_connectors';
        $id    = intval($id);
        $existing = self::get_connector($id);
        if (!$existing) {
            return false;
        }

        $config = $data['config'] ?? json_decode($existing->config ?? '{}', true);
        if (is_string($config)) {
            $decoded = json_decode($config, true);
            $config  = is_array($decoded) ? $decoded : array();
        }

        $clear_key = !empty($data['clear_api_key']);
        $new_key   = isset($data['api_key']) ? trim((string) $data['api_key']) : '';
        if ($clear_key) {
            $stored_key = '';
        } elseif ($new_key !== '') {
            $stored_key = self::encrypt_secret($new_key);
        } else {
            $stored_key = $existing->api_key;
        }

        $name = sanitize_text_field($data['name'] ?? $existing->name);
        $transport = self::sanitize_transport($data['transport'] ?? $existing->transport);

        $row = array(
            'name'          => $name,
            'slug'          => !empty($data['slug']) ? sanitize_title($data['slug']) : sanitize_title($name),
            'type'          => sanitize_key($data['type'] ?? $existing->type) ?: 'mcp',
            'transport'     => $transport,
            'endpoint'      => isset($data['endpoint']) ? self::sanitize_endpoint($data['endpoint'], $transport) : $existing->endpoint,
            'auth_type'     => self::sanitize_auth_type($data['auth_type'] ?? $existing->auth_type),
            'auth_header'   => sanitize_text_field($data['auth_header'] ?? $existing->auth_header),
            'api_key'       => $stored_key,
            'environment'   => self::sanitize_environment($data['environment'] ?? $existing->environment),
            'tags'          => isset($data['tags']) ? sanitize_text_field($data['tags']) : $existing->tags,
            'status'        => self::sanitize_status($data['status'] ?? $existing->status),
            'rate_limit_rpm'=> isset($data['rate_limit_rpm']) ? max(1, intval($data['rate_limit_rpm'])) : intval($existing->rate_limit_rpm),
            'timeout_sec'   => isset($data['timeout_sec']) ? max(2, min(120, intval($data['timeout_sec']))) : intval($existing->timeout_sec),
            'priority'      => isset($data['priority']) ? intval($data['priority']) : intval($existing->priority),
            'is_public'     => isset($data['is_public']) ? (!empty($data['is_public']) ? 1 : 0) : intval($existing->is_public),
            'description'   => isset($data['description']) ? sanitize_textarea_field($data['description']) : $existing->description,
            'config'        => wp_json_encode($config),
        );

        $formats = array('%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%d','%d','%d','%d','%s','%s');
        $updated = $wpdb->update($table, $row, array('id' => $id), $formats, array('%d'));
        return $updated !== false;
    }

    /**
     * Save health probe + discovered MCP capabilities for a connector.
     */
    public static function update_health_and_discovery($id, $health_data) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_connectors';
        $fields  = array();
        $formats = array();

        if (isset($health_data['health_status'])) {
            $fields['health_status'] = sanitize_key($health_data['health_status']);
            $formats[] = '%s';
        }
        if (isset($health_data['last_latency_ms'])) {
            $fields['last_latency_ms'] = floatval($health_data['last_latency_ms']);
            $formats[] = '%f';
        }
        if (isset($health_data['consecutive_failures'])) {
            $fields['consecutive_failures'] = intval($health_data['consecutive_failures']);
            $formats[] = '%d';
        }
        if (array_key_exists('circuit_open_until', $health_data)) {
            $fields['circuit_open_until'] = $health_data['circuit_open_until'];
            $formats[] = '%s';
        }
        if (isset($health_data['discovered_tools'])) {
            $fields['discovered_tools'] = wp_json_encode($health_data['discovered_tools']);
            $formats[] = '%s';
        }
        if (isset($health_data['discovered_resources'])) {
            $fields['discovered_resources'] = wp_json_encode($health_data['discovered_resources']);
            $formats[] = '%s';
        }
        if (isset($health_data['discovered_prompts'])) {
            $fields['discovered_prompts'] = wp_json_encode($health_data['discovered_prompts']);
            $formats[] = '%s';
        }
        if (isset($health_data['server_info'])) {
            $fields['server_info'] = wp_json_encode($health_data['server_info']);
            $formats[] = '%s';
        }
        $fields['last_sync'] = current_time('mysql');
        $formats[] = '%s';

        return $wpdb->update($table, $fields, array('id' => intval($id)), $formats, array('%d'));
    }

    /**
     * Delete connector and cascade stats cleanup.
     */
    public static function delete_connector($id) {
        global $wpdb;
        $id = intval($id);
        $wpdb->delete($wpdb->prefix . 'mcp_connector_stats', array('connector_id' => $id), array('%d'));
        return $wpdb->delete($wpdb->prefix . 'mcp_connectors', array('id' => $id), array('%d'));
    }

    /**
     * Update connector status.
     */
    public static function update_status($id, $status) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_connectors';
        return $wpdb->update(
            $table,
            array('status' => self::sanitize_status($status)),
            array('id' => intval($id)),
            array('%s'),
            array('%d')
        );
    }

    /**
     * Bulk actions on connectors: activate, deactivate, delete, reset_circuit.
     */
    public static function bulk_action($action, $ids) {
        $ids = array_filter(array_map('intval', (array) $ids));
        if (empty($ids)) {
            return 0;
        }
        $count = 0;
        foreach ($ids as $id) {
            if ($action === 'activate') {
                if (self::update_status($id, 'active') !== false) $count++;
            } elseif ($action === 'deactivate') {
                if (self::update_status($id, 'inactive') !== false) $count++;
            } elseif ($action === 'delete') {
                if (self::delete_connector($id)) $count++;
            } elseif ($action === 'reset_circuit') {
                self::update_health_and_discovery($id, array(
                    'consecutive_failures' => 0,
                    'circuit_open_until'   => null,
                    'health_status'        => 'unknown',
                ));
                $count++;
            }
        }
        return $count;
    }

    /**
     * Record a detailed audit/request log entry (respects enable_logging setting & auto-prunes).
     */
    public static function add_log($entry) {
        $settings = self::get_settings();
        if (empty($settings['enable_logging'])) {
            return false;
        }
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_connector_logs';

        $user = wp_get_current_user();
        $actor = !empty($entry['actor']) ? $entry['actor'] : ($user && $user->ID ? $user->user_login : 'system');

        $wpdb->insert(
            $table,
            array(
                'connector_id'     => intval($entry['connector_id'] ?? 0),
                'connector_name'   => sanitize_text_field($entry['connector_name'] ?? ''),
                'direction'        => in_array($entry['direction'] ?? 'outbound', array('outbound', 'inbound', 'system'), true) ? $entry['direction'] : 'outbound',
                'method'           => sanitize_text_field($entry['method'] ?? 'GET'),
                'http_status'      => intval($entry['http_status'] ?? 0),
                'latency_ms'       => round(floatval($entry['latency_ms'] ?? 0), 2),
                'success'          => !empty($entry['success']) ? 1 : 0,
                'request_preview'  => self::truncate_and_redact($entry['request_preview'] ?? ''),
                'response_preview' => self::truncate_and_redact($entry['response_preview'] ?? ''),
                'error_message'    => sanitize_text_field(substr((string) ($entry['error_message'] ?? ''), 0, 500)),
                'actor'            => sanitize_text_field($actor),
                'created_at'       => current_time('mysql'),
            ),
            array('%d','%s','%s','%s','%d','%f','%d','%s','%s','%s','%s','%s')
        );

        // Keep log table bounded (max_log_rows, default 500)
        $max_rows = max(50, intval($settings['max_log_rows'] ?? 500));
        $total = intval($wpdb->get_var("SELECT COUNT(*) FROM $table"));
        if ($total > $max_rows + 50) {
            $offset = $max_rows;
            $cutoff_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table ORDER BY id DESC LIMIT 1 OFFSET %d", $offset));
            if ($cutoff_id) {
                $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE id < %d", intval($cutoff_id)));
            }
        }

        return $wpdb->insert_id;
    }

    /**
     * Get recent logs with optional filtering.
     */
    public static function get_logs($args = array()) {
        global $wpdb;
        $table  = $wpdb->prefix . 'mcp_connector_logs';
        $limit  = max(1, min(500, intval($args['limit'] ?? 50)));
        $where  = array('1=1');
        $params = array();

        if (!empty($args['connector_id'])) {
            $where[]  = 'connector_id = %d';
            $params[] = intval($args['connector_id']);
        }
        if (isset($args['success']) && $args['success'] !== '' && $args['success'] !== 'all') {
            $where[]  = 'success = %d';
            $params[] = intval($args['success']);
        }
        if (!empty($args['direction']) && $args['direction'] !== 'all') {
            $where[]  = 'direction = %s';
            $params[] = sanitize_key($args['direction']);
        }

        $params[] = $limit;
        $sql = "SELECT * FROM $table WHERE " . implode(' AND ', $where) . " ORDER BY id DESC LIMIT %d";
        return $wpdb->get_results($wpdb->prepare($sql, $params));
    }

    /**
     * Clear all audit logs.
     */
    public static function clear_logs() {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_connector_logs';
        return $wpdb->query("TRUNCATE TABLE $table");
    }

    /**
     * Create a scoped Bearer token for the Built-in WordPress MCP Server.
     * Returns array with plaintext token ONCE (only SHA-256 hash is stored).
     */
    public static function create_server_token($label, $scope = 'read', $expires_days = 0) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_server_tokens';

        $allowed_scopes = array('read', 'draft', 'admin');
        if (!in_array($scope, $allowed_scopes, true)) {
            $scope = 'read';
        }

        $raw_token = 'aff_mcp_' . bin2hex(random_bytes(24));
        $prefix    = substr($raw_token, 0, 14) . '…';
        $hash      = hash('sha256', $raw_token);
        $expires   = $expires_days > 0 ? gmdate('Y-m-d H:i:s', time() + ($expires_days * DAY_IN_SECONDS)) : null;

        $ok = $wpdb->insert(
            $table,
            array(
                'label'        => sanitize_text_field($label ?: 'MCP Client Token'),
                'token_prefix' => $prefix,
                'token_hash'   => $hash,
                'scope'        => $scope,
                'status'       => 'active',
                'expires_at'   => $expires,
                'created_by'   => get_current_user_id(),
                'created_at'   => current_time('mysql'),
            ),
            array('%s','%s','%s','%s','%s','%s','%d','%s')
        );

        if (!$ok) {
            return false;
        }

        return array(
            'id'           => $wpdb->insert_id,
            'token'        => $raw_token,
            'token_prefix' => $prefix,
            'scope'        => $scope,
            'expires_at'   => $expires,
        );
    }

    /**
     * Verify a raw Bearer token against stored SHA-256 hashes.
     */
    public static function verify_server_token($raw_token) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_server_tokens';
        $hash  = hash('sha256', trim((string) $raw_token));
        $row   = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE token_hash = %s AND status = 'active'",
            $hash
        ));
        if (!$row) {
            return null;
        }
        if (!empty($row->expires_at) && strtotime($row->expires_at) < time()) {
            return null;
        }
        $wpdb->update(
            $table,
            array(
                'usage_count'  => intval($row->usage_count) + 1,
                'last_used_at' => current_time('mysql'),
            ),
            array('id' => intval($row->id)),
            array('%d', '%s'),
            array('%d')
        );
        return $row;
    }

    /**
     * List all built-in MCP server tokens (hashes omitted).
     */
    public static function get_server_tokens() {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_server_tokens';
        return $wpdb->get_results("SELECT id, label, token_prefix, scope, status, usage_count, last_used_at, expires_at, created_at FROM $table ORDER BY id DESC");
    }

    /**
     * Revoke / delete a server token.
     */
    public static function revoke_server_token($id) {
        global $wpdb;
        $table = $wpdb->prefix . 'mcp_server_tokens';
        return $wpdb->delete($table, array('id' => intval($id)), array('%d'));
    }

    /**
     * Get plugin settings merged with defaults.
     */
    public static function get_settings() {
        $defaults = array(
            'refresh_interval'          => 30,
            'enable_logging'            => 1,
            'max_log_rows'              => 500,
            'request_timeout'           => 15,
            'allow_local_endpoints'     => 0,
            'circuit_breaker_threshold' => 3,
            'circuit_cooldown_min'      => 10,
            'cron_watchdog_enabled'     => 0,
            'cron_watchdog_interval'    => 'hourly',
            'alert_webhook_url'         => '',
            'alert_email'               => '',
            'enable_wp_mcp_server'      => 1,
            'wp_mcp_server_name'        => 'Affronter WordPress MCP Gateway',
            'default_language'          => 'de',
            'theme_mode'                => 'mars-light',
            // Computing-Planet Banner (1400x650 full-width)
            'banner_attachment_id'      => 0,
            'banner_url'                => '',
            'banner_alt'                => 'Computing Planet Mars — Affronter Cloud AI-Ecosystem Banner (1400×650)',
            'banner_fit'                => 'cover',
            'banner_position'           => 'center center',
            'banner_show_on_all_pages'  => 1,
            'banner_show_overlay'       => 1,
            'banner_overlay_opacity'    => 35,
            'banner_subtitle'           => 'Computing Planet Mars · Model Context Protocol Command Center',
        );
        $saved = get_option('mcp_connector_settings', array());
        if (!is_array($saved)) {
            $saved = array();
        }
        return array_merge($defaults, $saved);
    }

    /**
     * Save plugin settings cleanly.
     */
    public static function save_settings($input) {
        $current = self::get_settings();
        $clean   = $current;

        if (isset($input['refresh_interval'])) {
            $clean['refresh_interval'] = max(5, min(600, intval($input['refresh_interval'])));
        }
        if (array_key_exists('enable_logging', $input)) {
            $clean['enable_logging'] = !empty($input['enable_logging']) ? 1 : 0;
        }
        if (isset($input['max_log_rows'])) {
            $clean['max_log_rows'] = max(50, min(5000, intval($input['max_log_rows'])));
        }
        if (isset($input['request_timeout'])) {
            $clean['request_timeout'] = max(2, min(120, intval($input['request_timeout'])));
        }
        if (array_key_exists('allow_local_endpoints', $input)) {
            $clean['allow_local_endpoints'] = !empty($input['allow_local_endpoints']) ? 1 : 0;
        }
        if (isset($input['circuit_breaker_threshold'])) {
            $clean['circuit_breaker_threshold'] = max(1, min(20, intval($input['circuit_breaker_threshold'])));
        }
        if (isset($input['circuit_cooldown_min'])) {
            $clean['circuit_cooldown_min'] = max(1, min(1440, intval($input['circuit_cooldown_min'])));
        }
        if (array_key_exists('cron_watchdog_enabled', $input)) {
            $clean['cron_watchdog_enabled'] = !empty($input['cron_watchdog_enabled']) ? 1 : 0;
        }
        if (isset($input['cron_watchdog_interval'])) {
            $allowed_int = array('mcp_every_15min', 'hourly', 'twicedaily', 'daily');
            $clean['cron_watchdog_interval'] = in_array($input['cron_watchdog_interval'], $allowed_int, true) ? $input['cron_watchdog_interval'] : 'hourly';
        }
        if (isset($input['alert_webhook_url'])) {
            $clean['alert_webhook_url'] = esc_url_raw(trim($input['alert_webhook_url']));
        }
        if (isset($input['alert_email'])) {
            $clean['alert_email'] = sanitize_email($input['alert_email']);
        }
        if (array_key_exists('enable_wp_mcp_server', $input)) {
            $clean['enable_wp_mcp_server'] = !empty($input['enable_wp_mcp_server']) ? 1 : 0;
        }
        if (isset($input['wp_mcp_server_name'])) {
            $clean['wp_mcp_server_name'] = sanitize_text_field($input['wp_mcp_server_name']);
        }
        if (isset($input['default_language'])) {
            $clean['default_language'] = sanitize_key($input['default_language']);
        }
        if (isset($input['theme_mode'])) {
            $clean['theme_mode'] = in_array($input['theme_mode'], array('mars-light', 'mars-night'), true) ? $input['theme_mode'] : 'mars-light';
        }
        // Banner fields
        if (isset($input['banner_attachment_id'])) {
            $clean['banner_attachment_id'] = intval($input['banner_attachment_id']);
        }
        if (isset($input['banner_url'])) {
            $clean['banner_url'] = esc_url_raw(trim($input['banner_url']));
        }
        if (isset($input['banner_alt'])) {
            $clean['banner_alt'] = sanitize_text_field($input['banner_alt']);
        }
        if (isset($input['banner_fit'])) {
            $clean['banner_fit'] = in_array($input['banner_fit'], array('cover', 'contain'), true) ? $input['banner_fit'] : 'cover';
        }
        if (isset($input['banner_position'])) {
            $allowed_pos = array('center top', 'center center', 'center bottom', 'left center', 'right center');
            $clean['banner_position'] = in_array($input['banner_position'], $allowed_pos, true) ? $input['banner_position'] : 'center center';
        }
        if (array_key_exists('banner_show_on_all_pages', $input)) {
            $clean['banner_show_on_all_pages'] = !empty($input['banner_show_on_all_pages']) ? 1 : 0;
        }
        if (array_key_exists('banner_show_overlay', $input)) {
            $clean['banner_show_overlay'] = !empty($input['banner_show_overlay']) ? 1 : 0;
        }
        if (isset($input['banner_overlay_opacity'])) {
            $clean['banner_overlay_opacity'] = max(0, min(85, intval($input['banner_overlay_opacity'])));
        }
        if (isset($input['banner_subtitle'])) {
            $clean['banner_subtitle'] = sanitize_text_field($input['banner_subtitle']);
        }

        update_option('mcp_connector_settings', $clean);
        return $clean;
    }

    /**
     * Export connectors as a portable JSON bundle (secrets redacted by default).
     */
    public static function export_connectors_bundle($include_secrets = false) {
        $connectors = self::get_connectors();
        $items = array();
        foreach ($connectors as $c) {
            $items[] = array(
                'name'           => $c->name,
                'slug'           => $c->slug,
                'type'           => $c->type,
                'transport'      => $c->transport,
                'endpoint'       => $c->endpoint,
                'auth_type'      => $c->auth_type,
                'auth_header'    => $c->auth_header,
                'api_key'        => $include_secrets ? self::decrypt_secret($c->api_key) : '',
                'environment'    => $c->environment,
                'tags'           => $c->tags,
                'status'         => $c->status,
                'rate_limit_rpm' => intval($c->rate_limit_rpm),
                'timeout_sec'    => intval($c->timeout_sec),
                'priority'       => intval($c->priority),
                'is_public'      => intval($c->is_public),
                'description'    => $c->description,
                'config'         => json_decode($c->config ?? '{}', true) ?: array(),
            );
        }
        return array(
            'schema'      => 'affronter-mcp-connectors/v2',
            'exported_at' => gmdate('c'),
            'site'        => home_url(),
            'count'       => count($items),
            'connectors'  => $items,
        );
    }

    /**
     * Import connectors from either Affronter Bundle JSON or standard mcpServers (Claude/Cursor/VS Code) JSON!
     */
    public static function import_connectors_json($json_string) {
        $decoded = json_decode((string) $json_string, true);
        if (!is_array($decoded)) {
            return new WP_Error('invalid_json', 'Invalid JSON payload');
        }

        $imported = 0;

        // Format A: Affronter Bundle ({ connectors: [...] })
        if (!empty($decoded['connectors']) && is_array($decoded['connectors'])) {
            foreach ($decoded['connectors'] as $item) {
                if (empty($item['name']) || empty($item['endpoint'])) {
                    continue;
                }
                if (self::add_connector($item)) {
                    $imported++;
                }
            }
            return $imported;
        }

        // Format B: Standard MCP Host JSON ({ mcpServers: { ... } } or { servers: { ... } })
        $servers = $decoded['mcpServers'] ?? ($decoded['servers'] ?? null);
        if (is_array($servers)) {
            foreach ($servers as $server_name => $cfg) {
                if (!is_array($cfg)) {
                    continue;
                }
                $url = $cfg['url'] ?? ($cfg['serverUrl'] ?? ($cfg['endpoint'] ?? ''));
                $cmd = $cfg['command'] ?? '';
                $args = isset($cfg['args']) && is_array($cfg['args']) ? implode(' ', $cfg['args']) : '';

                if ($url !== '') {
                    $transport = (stripos($url, '/sse') !== false || ($cfg['type'] ?? '') === 'sse') ? 'sse' : 'streamable-http';
                    $endpoint  = $url;
                } elseif ($cmd !== '') {
                    $transport = 'stdio-bridge';
                    $endpoint  = trim($cmd . ' ' . $args);
                } else {
                    continue;
                }

                $headers = $cfg['headers'] ?? array();
                $auth_type = 'none';
                $api_key = '';
                $auth_header = 'Authorization';
                if (!empty($headers['Authorization'])) {
                    $auth_val = (string) $headers['Authorization'];
                    if (stripos($auth_val, 'Bearer ') === 0) {
                        $auth_type = 'bearer';
                        $api_key   = trim(substr($auth_val, 7));
                    } else {
                        $auth_type = 'api_key_header';
                        $api_key   = $auth_val;
                    }
                } elseif (!empty($headers)) {
                    $first_k = array_key_first($headers);
                    $auth_type   = 'api_key_header';
                    $auth_header = $first_k;
                    $api_key     = (string) $headers[$first_k];
                }

                $ok = self::add_connector(array(
                    'name'        => sanitize_text_field($server_name),
                    'type'        => 'mcp',
                    'transport'   => $transport,
                    'endpoint'    => $endpoint,
                    'auth_type'   => $auth_type,
                    'auth_header' => $auth_header,
                    'api_key'     => (strpos($api_key, '${') === 0) ? '' : $api_key,
                    'status'      => 'inactive',
                    'tags'        => 'imported,mcp-host',
                    'description' => 'Imported from MCP client config JSON',
                    'config'      => $cfg,
                ));
                if ($ok) {
                    $imported++;
                }
            }
            return $imported;
        }

        return new WP_Error('unsupported_format', 'JSON must contain either "connectors" or "mcpServers" / "servers".');
    }

    private static function sanitize_transport($val) {
        $allowed = array('streamable-http', 'sse', 'rest', 'stdio-bridge', 'webhook');
        return in_array($val, $allowed, true) ? $val : 'streamable-http';
    }

    private static function sanitize_auth_type($val) {
        $allowed = array('bearer', 'api_key_header', 'basic', 'none');
        return in_array($val, $allowed, true) ? $val : 'bearer';
    }

    private static function sanitize_environment($val) {
        $allowed = array('production', 'staging', 'development', 'local');
        return in_array($val, $allowed, true) ? $val : 'production';
    }

    private static function sanitize_status($val) {
        $allowed = array('active', 'inactive', 'pending', 'maintenance');
        return in_array($val, $allowed, true) ? $val : 'inactive';
    }

    private static function sanitize_endpoint($endpoint, $transport) {
        $endpoint = trim((string) $endpoint);
        if ($transport === 'stdio-bridge') {
            return sanitize_text_field($endpoint);
        }
        return esc_url_raw($endpoint);
    }

    private static function truncate_and_redact($text) {
        $text = (string) $text;
        $text = preg_replace('/(Bearer\s+)[A-Za-z0-9\-._~+\/=]+/i', '$1[REDACTED]', $text);
        $text = preg_replace('/(aff_mcp_|sk-|ghp_|glpat-)[A-Za-z0-9_\-]+/i', '$1[REDACTED]', $text);
        return substr($text, 0, 1200);
    }
}
