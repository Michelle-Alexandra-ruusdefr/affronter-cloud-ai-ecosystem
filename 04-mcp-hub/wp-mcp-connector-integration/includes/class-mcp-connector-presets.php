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

    /**
     * Curated 20+ MCP & AI Connector Blueprints for instant 1-click deployment.
     */
    public static function get_blueprints() {
        return array(
            array(
                'id'          => 'affronter-mcp-hub',
                'category'    => 'Affronter Ecosystem',
                'name'        => 'Affronter MCP Hub Gateway',
                'type'        => 'affronter',
                'transport'   => 'streamable-http',
                'endpoint'    => 'https://affronter-group.com/wp-json/affronter-mcp/v1/mcp',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'affronter,hub,catalog,mars',
                'description' => 'Affronter Cloud AI-Ecosystem zentraler MCP-Katalog, Editor & Marketplace Gateway.',
            ),
            array(
                'id'          => 'github-mcp',
                'category'    => 'DevOps & Code',
                'name'        => 'GitHub Official MCP Server',
                'type'        => 'github',
                'transport'   => 'streamable-http',
                'endpoint'    => 'https://api.githubcopilot.com/mcp/',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'git,repos,issues,pr,actions',
                'description' => 'Remote GitHub MCP Server für Repositories, Pull Requests, Issues, Code Search & Actions.',
            ),
            array(
                'id'          => 'cloudflare-mcp',
                'category'    => 'Cloud & Edge',
                'name'        => 'Cloudflare Workers & Docs MCP',
                'type'        => 'cloudflare',
                'transport'   => 'streamable-http',
                'endpoint'    => 'https://docs.mcp.cloudflare.com/mcp',
                'auth_type'   => 'none',
                'auth_header' => 'Authorization',
                'tags'        => 'edge,workers,d1,r2,kv',
                'description' => 'Cloudflare Docs & Edge Platform MCP Server (Streamable HTTP, Zero-Auth Docs).',
            ),
            array(
                'id'          => 'google-gemini-api',
                'category'    => 'AI Models',
                'name'        => 'Google Gemini / Vertex AI Gateway',
                'type'        => 'gemini',
                'transport'   => 'rest',
                'endpoint'    => 'https://generativelanguage.googleapis.com/v1beta/models',
                'auth_type'   => 'api_key_header',
                'auth_header' => 'x-goog-api-key',
                'tags'        => 'gemini,google,llm,multimodal',
                'description' => 'Direkter Connector zur Google Gemini REST API für Modell-Discovery & Inferenz.',
            ),
            array(
                'id'          => 'anthropic-claude',
                'category'    => 'AI Models',
                'name'        => 'Anthropic Claude API / MCP Bridge',
                'type'        => 'anthropic',
                'transport'   => 'rest',
                'endpoint'    => 'https://api.anthropic.com/v1/models',
                'auth_type'   => 'api_key_header',
                'auth_header' => 'x-api-key',
                'tags'        => 'claude,anthropic,llm',
                'description' => 'Anthropic API Connector mit x-api-key Header für Agenten-Pipelines.',
            ),
            array(
                'id'          => 'openai-responses',
                'category'    => 'AI Models',
                'name'        => 'OpenAI API / Remote MCP',
                'type'        => 'openai',
                'transport'   => 'rest',
                'endpoint'    => 'https://api.openai.com/v1/models',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'openai,gpt,embeddings',
                'description' => 'OpenAI REST & Responses MCP Connector für Embeddings und Tool-Orchestrierung.',
            ),
            array(
                'id'          => 'firebase-mcp',
                'category'    => 'Cloud & Edge',
                'name'        => 'Firebase & Firestore MCP Bridge',
                'type'        => 'firebase',
                'transport'   => 'stdio-bridge',
                'endpoint'    => 'npx -y firebase-tools@latest experimental:mcp',
                'auth_type'   => 'none',
                'auth_header' => 'Authorization',
                'tags'        => 'firebase,firestore,gcp,auth',
                'description' => 'Lokaler CLI/STDIO MCP Server für Firebase Projekte, Firestore, Auth & Hosting.',
            ),
            array(
                'id'          => 'docker-mcp-toolkit',
                'category'    => 'DevOps & Code',
                'name'        => 'Docker MCP Toolkit Gateway',
                'type'        => 'docker',
                'transport'   => 'stdio-bridge',
                'endpoint'    => 'docker mcp gateway run',
                'auth_type'   => 'none',
                'auth_header' => 'Authorization',
                'tags'        => 'docker,containers,catalog,sandbox',
                'description' => 'Isoliertes Docker MCP Gateway für Container-basierte MCP-Server.',
            ),
            array(
                'id'          => 'n8n-mcp-trigger',
                'category'    => 'Automation',
                'name'        => 'n8n Workflow MCP Server',
                'type'        => 'n8n',
                'transport'   => 'sse',
                'endpoint'    => 'https://n8n.example.com/mcp/affronter/sse',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'n8n,workflows,automation,webhooks',
                'description' => 'Verbindet WordPress mit n8n MCP-Trigger-Nodes für autonome Agent-Workflows.',
            ),
            array(
                'id'          => 'supabase-mcp',
                'category'    => 'Data & Databases',
                'name'        => 'Supabase Postgres & Edge MCP',
                'type'        => 'supabase',
                'transport'   => 'streamable-http',
                'endpoint'    => 'https://mcp.supabase.com/mcp',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'postgres,sql,supabase,database',
                'description' => 'Remote Supabase MCP für SQL-Abfragen, Migrations, Storage und Edge Functions.',
            ),
            array(
                'id'          => 'databricks-mosaic',
                'category'    => 'Data & Databases',
                'name'        => 'Databricks Mosaic AI & Genie MCP',
                'type'        => 'databricks',
                'transport'   => 'streamable-http',
                'endpoint'    => 'https://workspace.cloud.databricks.com/api/2.0/mcp/functions',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'databricks,lakehouse,analytics,sql',
                'description' => 'Enterprise Unity Catalog & Databricks Genie MCP Server.',
            ),
            array(
                'id'          => 'stripe-mcp',
                'category'    => 'Commerce & SaaS',
                'name'        => 'Stripe Payments & Billing MCP',
                'type'        => 'stripe',
                'transport'   => 'streamable-http',
                'endpoint'    => 'https://mcp.stripe.com',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'stripe,payments,invoices,ecommerce',
                'description' => 'Offizieller Stripe MCP Server für Kunden, Rechnungen, Subscriptions & Payment Links.',
            ),
            array(
                'id'          => 'notion-mcp',
                'category'    => 'Productivity',
                'name'        => 'Notion Knowledge Base MCP',
                'type'        => 'notion',
                'transport'   => 'streamable-http',
                'endpoint'    => 'https://mcp.notion.com/mcp',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'notion,wiki,docs,knowledge',
                'description' => 'Notion Remote MCP für Seiten, Datenbanken und Wissensmanagement.',
            ),
            array(
                'id'          => 'slack-mcp',
                'category'    => 'Productivity',
                'name'        => 'Slack Ops & Channels MCP',
                'type'        => 'slack',
                'transport'   => 'rest',
                'endpoint'    => 'https://slack.com/api/auth.test',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'slack,chatops,alerts,team',
                'description' => 'Slack Bot API & ChatOps Connector für Team-Benachrichtigungen & Channel-Reads.',
            ),
            array(
                'id'          => 'linear-mcp',
                'category'    => 'DevOps & Code',
                'name'        => 'Linear Issue Tracker MCP',
                'type'        => 'linear',
                'transport'   => 'sse',
                'endpoint'    => 'https://mcp.linear.app/sse',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'linear,sprints,issues,roadmap',
                'description' => 'Linear MCP Server für Sprints, Roadmaps, Triage und Issue-Automatisierung.',
            ),
            array(
                'id'          => 'huggingface-mcp',
                'category'    => 'AI Models',
                'name'        => 'Hugging Face Hub MCP',
                'type'        => 'huggingface',
                'transport'   => 'streamable-http',
                'endpoint'    => 'https://huggingface.co/mcp',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'huggingface,models,datasets,spaces',
                'description' => 'Durchsuche Modelle, Datasets, Papers und Spaces direkt über Hugging Face MCP.',
            ),
            array(
                'id'          => 'figma-dev-mcp',
                'category'    => 'Design & Web',
                'name'        => 'Figma Design-to-Code MCP',
                'type'        => 'figma',
                'transport'   => 'streamable-http',
                'endpoint'    => 'https://mcp.figma.com/mcp',
                'auth_type'   => 'bearer',
                'auth_header' => 'Authorization',
                'tags'        => 'figma,design,tokens,ui',
                'description' => 'Extrahiere Design-Tokens, Layouts und Komponenten direkt aus Figma.',
            ),
            array(
                'id'          => 'chrome-devtools-mcp',
                'category'    => 'Design & Web',
                'name'        => 'Chrome DevTools & Lighthouse MCP',
                'type'        => 'devtools',
                'transport'   => 'stdio-bridge',
                'endpoint'    => 'npx -y chrome-devtools-mcp@latest',
                'auth_type'   => 'none',
                'auth_header' => 'Authorization',
                'tags'        => 'chrome,a11y,cwv,debugging,browser',
                'description' => 'Browser-Automation, LCP/CWV Performance Traces und Accessibility-Audits.',
            ),
            array(
                'id'          => 'sequential-thinking-mcp',
                'category'    => 'AI Reasoning',
                'name'        => 'Sequential Thinking Reference MCP',
                'type'        => 'reasoning',
                'transport'   => 'stdio-bridge',
                'endpoint'    => 'npx -y @modelcontextprotocol/server-sequential-thinking',
                'auth_type'   => 'none',
                'auth_header' => 'Authorization',
                'tags'        => 'reasoning,planning,mcp-reference',
                'description' => 'Strukturiertes mehrstufiges Problemlösen für komplexe Agenten-Tasks.',
            ),
            array(
                'id'          => 'ollama-local-llm',
                'category'    => 'Local / Homelab',
                'name'        => 'Ollama Local Inference Node',
                'type'        => 'ollama',
                'transport'   => 'rest',
                'endpoint'    => 'http://127.0.0.1:11434/api/tags',
                'auth_type'   => 'none',
                'auth_header' => 'Authorization',
                'tags'        => 'ollama,local,homelab,privacy',
                'description' => 'Lokaler Open-Weights LLM Server (benötigt „Lokale Endpunkte erlauben“ in den Einstellungen).',
            ),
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
