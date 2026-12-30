<?php
/**
 * MCP Connector Presets (20+ Power-User Blueprints) & Universal AI Client Config Generator
 *
 * Generates ready-to-paste configs for Claude Desktop, Cursor, VS Code / GitHub Copilot,
 * Google Antigravity / Gemini CLI, Windsurf, Docker Compose, and Built-in WordPress MCP Server.
 */

if (!defined('ABSPATH')) {
    exit;
}

class MCP_Connector_Presets {

    private static $summary_cache = null;

    /**
     * Load a single compressed catalog shard from assets/catalog-shards/ (25-27 KB gz, 1,000 connectors).
     * Never retains all 30 shards simultaneously so PHP peak RAM stays < 4 MB.
     */
    public static function load_shard($filename) {
        $safe = basename((string) $filename);
        if ($safe === '' || substr($safe, -8) !== '.json.gz') {
            return array();
        }
        $path = MCP_CONNECTOR_PLUGIN_DIR . 'assets/catalog-shards/' . $safe;
        if (!file_exists($path)) {
            return array();
        }
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return array();
        }
        $json = function_exists('gzdecode') ? @gzdecode($raw) : false;
        if ($json === false) {
            return array();
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : array();
    }

    /**
     * Return ordered shard manifest from precomputed summary.
     */
    public static function get_shards_meta() {
        $summary = self::get_catalog_summary();
        return isset($summary['shards']) && is_array($summary['shards']) ? $summary['shards'] : array();
    }

    /**
     * Backward-compatible blueprint loader. Pass $limit > 0 (e.g. 100) to avoid loading all 30,000 into RAM.
     */
    public static function get_blueprints($limit = 0) {
        $shards = self::get_shards_meta();
        $out    = array();
        if (!empty($shards)) {
            foreach ($shards as $sh) {
                $items = self::load_shard($sh['file'] ?? '');
                foreach ($items as $item) {
                    $out[] = $item;
                    if ($limit > 0 && count($out) >= $limit) {
                        return $out;
                    }
                }
                unset($items);
            }
            return $out;
        }
        // Legacy fallback if single file exists
        $gz_path = MCP_CONNECTOR_PLUGIN_DIR . 'assets/mcp-catalog-5000.json.gz';
        if (file_exists($gz_path)) {
            $raw  = @file_get_contents($gz_path);
            $json = ($raw !== false && function_exists('gzdecode')) ? @gzdecode($raw) : false;
            if ($json !== false) {
                $decoded = json_decode($json, true);
                if (is_array($decoded)) {
                    return $limit > 0 ? array_slice($decoded, 0, $limit) : $decoded;
                }
            }
        }
        return array();
    }

    /**
     * Get single blueprint by ID using low-memory shard streaming with early exit.
     */
    public static function get_blueprint_by_id($id) {
        $id = sanitize_key($id);
        if ($id === '') {
            return null;
        }
        $shards = self::get_shards_meta();
        if (!empty($shards)) {
            foreach ($shards as $sh) {
                $items = self::load_shard($sh['file'] ?? '');
                foreach ($items as $bp) {
                    if (($bp['id'] ?? '') === $id) {
                        return $bp;
                    }
                }
                unset($items);
            }
            return null;
        }
        foreach (self::get_blueprints() as $bp) {
            if (($bp['id'] ?? '') === $id) {
                return $bp;
            }
        }
        return null;
    }

    /**
     * Ultra-fast catalog summary read from precomputed assets/mcp-catalog-summary.json (< 9 KB).
     */
    public static function get_catalog_summary() {
        if (self::$summary_cache !== null) {
            return self::$summary_cache;
        }
        $sum_path = MCP_CONNECTOR_PLUGIN_DIR . 'assets/mcp-catalog-summary.json';
        if (file_exists($sum_path)) {
            $decoded = json_decode((string) file_get_contents($sum_path), true);
            if (is_array($decoded) && !empty($decoded['total'])) {
                self::$summary_cache = $decoded;
                return self::$summary_cache;
            }
        }
        self::$summary_cache = array(
            'version'               => MCP_CONNECTOR_VERSION,
            'total'                 => 0,
            'shard_count'           => 0,
            'categories'            => array(),
            'zero_auth'             => 0,
            'mcp_native'            => 0,
            'flagship_cloud_suites' => array(),
            'shards'                => array(),
        );
        return self::$summary_cache;
    }

    /**
     * Resolve which shards correspond to a category selector ('all', 'cloud_productivity', or exact category name).
     */
    private static function filter_shards_by_category($shards, $category, $summary) {
        if ($category === '' || $category === 'all') {
            return $shards;
        }
        if ($category === 'cloud_productivity') {
            $flagship = isset($summary['flagship_cloud_suites']) && is_array($summary['flagship_cloud_suites'])
                ? array_flip($summary['flagship_cloud_suites'])
                : array();
            return array_values(array_filter($shards, function($sh) use ($flagship) {
                return isset($flagship[$sh['category'] ?? '']);
            }));
        }
        return array_values(array_filter($shards, function($sh) use ($category) {
            return ($sh['category'] ?? '') === $category;
        }));
    }

    /**
     * Sharded server-side filter & pagination across all 30,000 catalog items.
     * Unfiltered pages load ONLY 1-2 shards in O(1) (< 5 ms). Filtered searches stream shard-by-shard (< 4 MB RAM).
     */
    public static function query_catalog($args = array()) {
        $summary   = self::get_catalog_summary();
        $shards    = self::get_shards_meta();
        $catalog_n = intval($summary['total'] ?? 0);

        $search    = strtolower(trim(sanitize_text_field($args['search'] ?? '')));
        $category  = sanitize_text_field($args['category'] ?? 'all');
        $auth_f    = sanitize_key($args['auth_filter'] ?? 'all');
        $tr_f      = sanitize_text_field($args['transport'] ?? 'all');
        $page      = max(1, intval($args['page'] ?? 1));
        $per_page  = max(1, min(250, intval($args['per_page'] ?? 24)));

        $target_shards = self::filter_shards_by_category($shards, $category, $summary);

        // FAST PATH: No search/auth/transport filters -> O(1) shard window lookup without scanning all 30 shards
        if ($search === '' && ($auth_f === '' || $auth_f === 'all') && ($tr_f === '' || $tr_f === 'all')) {
            $total = 0;
            foreach ($target_shards as $sh) {
                $total += intval($sh['count'] ?? 0);
            }
            $total_pages = max(1, (int) ceil($total / $per_page));
            if ($page > $total_pages) {
                $page = $total_pages;
            }
            $offset = ($page - 1) * $per_page;
            $slice  = array();
            $cursor = 0;

            foreach ($target_shards as $sh) {
                $cnt = intval($sh['count'] ?? 0);
                if ($cursor + $cnt <= $offset) {
                    $cursor += $cnt;
                    continue;
                }
                $items = self::load_shard($sh['file'] ?? '');
                $local_start = max(0, $offset - $cursor);
                $needed      = $per_page - count($slice);
                $part        = array_slice($items, $local_start, $needed);
                foreach ($part as $p) {
                    $slice[] = $p;
                }
                unset($items);
                $cursor += $cnt;
                if (count($slice) >= $per_page) {
                    break;
                }
            }

            return array(
                'items'       => $slice,
                'total'       => $total,
                'catalog_max' => $catalog_n,
                'page'        => $page,
                'per_page'    => $per_page,
                'total_pages' => $total_pages,
            );
        }

        // STREAMING FILTERED PATH: scan target shards one at a time, freeing each shard immediately
        $offset      = ($page - 1) * $per_page;
        $window_end  = $offset + $per_page;
        $matched_n   = 0;
        $page_items  = array();
        $first_items = array();

        foreach ($target_shards as $sh) {
            $items = self::load_shard($sh['file'] ?? '');
            foreach ($items as $item) {
                if ($auth_f === 'none' && ($item['auth_type'] ?? '') !== 'none') {
                    continue;
                }
                if ($auth_f === 'auth' && ($item['auth_type'] ?? '') === 'none') {
                    continue;
                }
                if ($tr_f !== '' && $tr_f !== 'all' && ($item['transport'] ?? '') !== $tr_f) {
                    continue;
                }
                if ($search !== '') {
                    $hay = strtolower(
                        ($item['name'] ?? '') . ' ' .
                        ($item['category'] ?? '') . ' ' .
                        ($item['type'] ?? '') . ' ' .
                        ($item['endpoint'] ?? '') . ' ' .
                        ($item['tags'] ?? '') . ' ' .
                        ($item['description'] ?? '')
                    );
                    if (strpos($hay, $search) === false) {
                        continue;
                    }
                }
                if ($matched_n < $per_page) {
                    $first_items[] = $item;
                }
                if ($matched_n >= $offset && $matched_n < $window_end) {
                    $page_items[] = $item;
                }
                $matched_n++;
            }
            unset($items);
        }

        $total_pages = max(1, (int) ceil($matched_n / $per_page));
        if ($page > $total_pages) {
            $page       = 1;
            $page_items = $first_items;
        }

        return array(
            'items'       => $page_items,
            'total'       => $matched_n,
            'catalog_max' => $catalog_n,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => $total_pages,
        );
    }

    /**
     * Memory-safe sharded slicer for chunked bulk SQL installation across up to 30,000 connectors.
     * Modes: all_30000, all_5000 (alias), all_500 (alias), cloud_productivity (7 flagship suites = 7,000),
     *        zero_auth (6,000), category (1,000), ids.
     */
    public static function slice_for_batch($mode, $category = '', $ids = array(), $offset = 0, $limit = 1000) {
        $summary = self::get_catalog_summary();
        $shards  = self::get_shards_meta();
        $offset  = max(0, intval($offset));
        $limit   = max(50, min(2000, intval($limit)));

        if ($mode === 'ids') {
            $id_set = array_flip(array_filter(array_map('sanitize_key', (array) $ids)));
            if (empty($id_set)) {
                return array('items' => array(), 'total' => 0);
            }
            $found = array();
            $want  = count($id_set);
            foreach ($shards as $sh) {
                $items = self::load_shard($sh['file'] ?? '');
                foreach ($items as $bp) {
                    if (isset($id_set[$bp['id'] ?? ''])) {
                        $found[] = $bp;
                    }
                }
                unset($items);
                if (count($found) >= $want) {
                    break;
                }
            }
            return array(
                'items' => array_slice($found, $offset, $limit),
                'total' => count($found),
            );
        }

        if ($mode === 'zero_auth') {
            $total  = 0;
            $slice  = array();
            $cursor = 0;
            foreach ($shards as $sh) {
                $total += intval($sh['zero_auth'] ?? 0);
            }
            foreach ($shards as $sh) {
                $zcnt = intval($sh['zero_auth'] ?? 0);
                if ($cursor + $zcnt <= $offset) {
                    $cursor += $zcnt;
                    continue;
                }
                $items = self::load_shard($sh['file'] ?? '');
                foreach ($items as $bp) {
                    if (($bp['auth_type'] ?? '') !== 'none') {
                        continue;
                    }
                    if ($cursor >= $offset && count($slice) < $limit) {
                        $slice[] = $bp;
                    }
                    $cursor++;
                }
                unset($items);
                if (count($slice) >= $limit) {
                    break;
                }
            }
            return array('items' => $slice, 'total' => $total);
        }

        // Shard-aligned direct window modes: all_30000 / all_5000 / all_500 / cloud_productivity / category
        if ($mode === 'cloud_productivity') {
            $target_shards = self::filter_shards_by_category($shards, 'cloud_productivity', $summary);
        } elseif ($mode === 'category' && $category !== '') {
            $target_shards = self::filter_shards_by_category($shards, $category, $summary);
        } elseif ($mode === 'all_30000' || $mode === 'all_5000' || $mode === 'all_500') {
            $target_shards = $shards;
        } else {
            return array('items' => array(), 'total' => 0);
        }

        $total  = 0;
        foreach ($target_shards as $sh) {
            $total += intval($sh['count'] ?? 0);
        }
        $slice  = array();
        $cursor = 0;
        foreach ($target_shards as $sh) {
            $cnt = intval($sh['count'] ?? 0);
            if ($cursor + $cnt <= $offset) {
                $cursor += $cnt;
                continue;
            }
            $items       = self::load_shard($sh['file'] ?? '');
            $local_start = max(0, $offset - $cursor);
            $needed      = $limit - count($slice);
            foreach (array_slice($items, $local_start, $needed) as $bp) {
                $slice[] = $bp;
            }
            unset($items);
            $cursor += $cnt;
            if (count($slice) >= $limit) {
                break;
            }
        }

        return array('items' => $slice, 'total' => $total);
    }

    /**
     * Generate ready-to-paste client configs for popular MCP hosts.
     */
    public static function generate_client_config($target = 'claude', $options = array()) {
        $only_active     = !isset($options['only_active']) || !empty($options['only_active']);
        $include_wp_self = !empty($options['include_wp_self']);
        $mask_secrets    = !isset($options['mask_secrets']) || !empty($options['mask_secrets']);

        $connectors = MCP_Connector_Database::get_connectors($only_active ? array('status' => 'active') : array());
        $servers    = array();

        if ($include_wp_self) {
            $settings = MCP_Connector_Database::get_settings();
            $wp_entry = array(
                'url'     => rest_url('mcp-connector/v1/mcp'),
                'headers' => array(
                    'Authorization' => 'Bearer ${AFFRONTER_WP_MCP_TOKEN}',
                ),
            );
            if ($target === 'vscode') {
                $wp_entry['type'] = 'http';
            } elseif ($target === 'antigravity') {
                $wp_entry['serverUrl'] = $wp_entry['url'];
                unset($wp_entry['url']);
            }
            $servers['affronter-wordpress-mcp'] = $wp_entry;
        }

        foreach ($connectors as $c) {
            $key_name = sanitize_title($c->slug ?: $c->name);
            if ($key_name === '') {
                $key_name = 'connector-' . $c->id;
            }
            $env_var = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', $key_name)) . '_API_KEY';
            $raw_key = MCP_Connector_Database::decrypt_secret($c->api_key);
            $secret_val = ($raw_key !== '') ? ($mask_secrets ? '${' . $env_var . '}' : $raw_key) : '';

            if ($c->transport === 'stdio-bridge') {
                $parts = preg_split('/\s+/', trim($c->endpoint));
                $cmd   = array_shift($parts) ?: 'npx';
                $entry = array(
                    'command' => $cmd,
                    'args'    => $parts,
                );
                if ($secret_val !== '') {
                    $entry['env'] = array($env_var => $secret_val);
                }
                if ($target === 'vscode') {
                    $entry['type'] = 'stdio';
                }
                $servers[$key_name] = $entry;
                continue;
            }

            // HTTP / SSE / REST connector
            $headers = array();
            if ($c->auth_type === 'bearer' && $secret_val !== '') {
                $headers['Authorization'] = 'Bearer ' . $secret_val;
            } elseif ($c->auth_type === 'api_key_header' && $secret_val !== '') {
                $headers[$c->auth_header ?: 'X-API-Key'] = $secret_val;
            } elseif ($c->auth_type === 'basic' && $secret_val !== '') {
                $headers['Authorization'] = 'Basic ' . $secret_val;
            }

            if ($target === 'vscode') {
                $entry = array(
                    'type' => ($c->transport === 'sse') ? 'sse' : 'http',
                    'url'  => $c->endpoint,
                );
                if (!empty($headers)) {
                    $entry['headers'] = $headers;
                }
            } elseif ($target === 'antigravity') {
                $entry = array(
                    'serverUrl' => $c->endpoint,
                );
                if (!empty($headers)) {
                    $entry['headers'] = $headers;
                }
            } elseif ($target === 'claude') {
                // Claude Desktop supports remote URLs via mcp-remote bridge cleanly
                $args = array('-y', 'mcp-remote', $c->endpoint);
                foreach ($headers as $hk => $hv) {
                    $args[] = '--header';
                    $args[] = $hk . ':' . $hv;
                }
                $entry = array(
                    'command' => 'npx',
                    'args'    => $args,
                );
            } else {
                // Cursor / Windsurf / Gemini CLI / Generic MCP JSON
                $entry = array(
                    'url' => $c->endpoint,
                );
                if (!empty($headers)) {
                    $entry['headers'] = $headers;
                }
            }

            $servers[$key_name] = $entry;
        }

        if ($target === 'vscode') {
            return wp_json_encode(array('servers' => $servers), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }
        if ($target === 'docker-env') {
            $lines = array(
                '# Affronter Cloud AI-Ecosystem — MCP Connector Environment Variables',
                '# Generated: ' . gmdate('Y-m-d H:i:s') . ' UTC',
                'AFFRONTER_WP_MCP_ENDPOINT="' . rest_url('mcp-connector/v1/mcp') . '"',
                'AFFRONTER_WP_MCP_TOKEN="replace-with-scoped-token"',
                '',
            );
            foreach ($connectors as $c) {
                $slug = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', sanitize_title($c->slug ?: $c->name)));
                $lines[] = '# ' . $c->name . ' (' . $c->transport . ')';
                $lines[] = $slug . '_ENDPOINT="' . $c->endpoint . '"';
                if (!empty($c->api_key)) {
                    $lines[] = $slug . '_API_KEY="' . ($mask_secrets ? 'CHANGE_ME' : MCP_Connector_Database::decrypt_secret($c->api_key)) . '"';
                }
            }
            return implode("\n", $lines);
        }

        return wp_json_encode(array('mcpServers' => $servers), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Built-in Gemini Banner Prompt & Metadata pack (1400x650 Computing-Planet Banner).
     */
    public static function get_gemini_banner_pack() {
        return array(
            'dimensions'   => '1400 × 650 px',
            'aspect_ratio' => '28:13 (~2.15:1 Ultrawide Hero)',
            'format'       => 'WebP (Quality 88–92) oder PNG-24 (< 350 KB empfohlen)',
            'filename'     => 'affronter-computing-planet-mars-banner-1400x650.webp',
            'alt_de'       => 'Computing Planet Mars — Futuristisches KI-Rechenzentrum auf dem Mars im Affronter Cloud AI-Ecosystem (1400×650)',
            'alt_en'       => 'Computing Planet Mars — Futuristic AI planetary compute hub on Mars for Affronter Cloud AI-Ecosystem (1400×650)',
            'title'        => 'Computing Planet Mars — Affronter Cloud AI-Ecosystem Hero Banner',
            'palette'      => '#C1272D (Mars-Rot), #0B1530 (Tiefblau), #D97706 (Mars-Ocker), #38BDF8 (Quantum-Cyan), #F8FAFC (Polar-Weiß)',
            'safe_zone'    => 'Obere 90 px und linke 40 % ruhiger halten für Corporate-Header & Kontrast-Overlay',
            'prompt_en'    => 'Ultra-wide cinematic sci-fi editorial hero banner (exact 1400x650 aspect ratio, ~2.15:1 panoramic framing) depicting a futuristic "Computing Planet Mars": a breathtaking orbital-to-surface vista of the red planet Mars transformed into a luminous planetary AI supercomputer. Glowing neural fiber-optic data highways in warm Mars ochre (#D97706), crimson Martian red (#C1272D), and crisp quantum cyan (#38BDF8) weave seamlessly across Olympus Mons, deep Martian canyons, and sleek glass-and-obsidian geodesic data domes. Above the curved Martian horizon, a subtle constellation of orbital MCP satellite relay nodes beams delicate light threads down to the planetary grid against a deep cosmic midnight navy sky (#0B1530) with faint starlight. Clean negative space in the upper-left and top band for web header typography. Photorealistic architectural sci-fi concept art, volumetric atmospheric haze, razor-sharp 8k detail, balanced high contrast, zero text, zero watermarks, zero logos, no frames or borders.',
            'prompt_de'    => 'Ultrabreites, filmisches Sci-Fi-Hero-Banner im exakten Panorama-Format 1400×650 px (Seitenverhältnis ca. 2,15:1) mit dem Motiv „Computing Planet Mars“: Eine atemberaubende Perspektive vom Mars-Orbit bis zur Oberfläche des Roten Planeten, der in einen leuchtenden planetaren KI-Supercomputer verwandelt wurde. Leuchtende neuronale Glasfaser-Datenströme in Mars-Ocker (#D97706), Mars-Rot (#C1272D) und Quantum-Cyan (#38BDF8) ziehen sich über den Olympus Mons, tiefe Mars-Canyons und futuristische geodätische Rechenzentrums-Kuppeln aus Glas und Obsidian. Über dem gekrümmten Mars-Horizont schwebt eine dezente Konstellation orbitaler MCP-Satellitenknoten vor einem tiefblauen Weltraumhimmel (#0B1530). Ruhiger Negativraum im oberen und oberen linken Bereich für Dashboard-Header-Text. Fotorealistische Sci-Fi-Konzeptkunst, atmosphärischer Dunst, gestochen scharfe Details, KEIN Text, KEINE Wasserzeichen, KEINE Logos, KEIN Rahmen.',
        );
    }
}
