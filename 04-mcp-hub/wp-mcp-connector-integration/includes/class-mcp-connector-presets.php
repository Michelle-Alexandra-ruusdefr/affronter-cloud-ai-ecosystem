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

    private static $catalog_cache = null;

    /**
     * Load curated 500 MCP & AI Connector Blueprints from assets/mcp-catalog-500.json.
     */
    public static function get_blueprints() {
        if (self::$catalog_cache !== null) {
            return self::$catalog_cache;
        }
        $path = MCP_CONNECTOR_PLUGIN_DIR . 'assets/mcp-catalog-500.json';
        if (file_exists($path)) {
            $raw = file_get_contents($path);
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded) && !empty($decoded)) {
                self::$catalog_cache = $decoded;
                return self::$catalog_cache;
            }
        }
        self::$catalog_cache = array();
        return self::$catalog_cache;
    }

    /**
     * Get single blueprint by ID.
     */
    public static function get_blueprint_by_id($id) {
        $id = sanitize_key($id);
        foreach (self::get_blueprints() as $bp) {
            if (($bp['id'] ?? '') === $id) {
                return $bp;
            }
        }
        return null;
    }

    /**
     * Get catalog summary counts (total, categories, zero-auth count).
     */
    public static function get_catalog_summary() {
        $all = self::get_blueprints();
        $cats = array();
        $zero_auth = 0;
        $mcp_native = 0;
        foreach ($all as $item) {
            $cat = $item['category'] ?? 'Other';
            if (!isset($cats[$cat])) {
                $cats[$cat] = 0;
            }
            $cats[$cat]++;
            if (($item['auth_type'] ?? '') === 'none') {
                $zero_auth++;
            }
            if (in_array($item['transport'] ?? '', array('streamable-http', 'sse', 'stdio-bridge'), true)) {
                $mcp_native++;
            }
        }
        return array(
            'total'       => count($all),
            'categories'  => $cats,
            'zero_auth'   => $zero_auth,
            'mcp_native'  => $mcp_native,
        );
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
