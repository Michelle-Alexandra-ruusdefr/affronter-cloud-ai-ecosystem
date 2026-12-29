# Affronter MCP Connector Integration — Computing Planet Edition (v2.0.0)

**Version:** 2.0.0  
**Ecosystem:** Affronter Cloud AI-Ecosystem  
**Company:** Affronter II | AI-Development and Digital Services GmbH  
**Head Office:** Leopoldstraße 2–8, 32051 Herford, Deutschland  
**Founder & Author:** Michelle-Sandra Affronter II  
**Associated Brand in Ecosystem:** Affronter II | Mars Cosmetics and Perfumes  
**License:** GPL v2 or later  

---

## Highlights & Power-User Features (v2.0.0)

- **Top Corporate Ecosystem Header**: Displays `Affronter Cloud AI-Ecosystem & Affronter II | AI-Development and Digital Services & Affronter II | Mars Cosmetics and Perfumes` prominently at the top of the plugin dashboard.
- **Full-Width Computing-Planet Hero Banner (1400 × 650 px)**:
  - Spans 100% of the WordPress pageview width right at the top of the dashboard.
  - Upload via **WordPress Media Library** OR **Direct Drag & Drop / File Upload** with automatic `1400 × 650 px` resolution validation.
  - Focal-point (`object-position`), fit (`cover`/`contain`), scrim opacity, all-pages toggle, and crisp built-in 1400×650 Mars Computing-Planet SVG fallback.
  - Built-in **Gemini Prompt & Metadata Modal** for 1-click prompt copying.
- **Signature Affronter Mars Sol Dashboard**:
  - **Row 1 (5 Mars & Solar System Magic Cards)** with live 1s Mars Sol Date (MSD) & Coordinated Mars Time (MTC) ticker.
  - **Row 2 (5 Operational MCP Telemetry Magic Cards)** with 3px hover lift.
  - **10 Live World Clocks** (New York, Berlin, Zürich, Johannesburg, Mexiko-Stadt, Sydney, Moskau, Wladiwostok, Südpol, Nordpol).
  - **Mars-Palette Excel-Style Tables** & **9-Language Switcher** (`de`, `en`, `ru`, `it`, `es`, `pt`, `fr`, `zh-tw`, `ja`) + **Mars Light / Mars Night** theme toggle.
- **Real MCP JSON-RPC 2.0 Engine & Capability Discovery**:
  - Supports `streamable-http` (MCP 2025-03-26), `sse`, `rest`, `stdio-bridge`, and `webhook`.
  - Automated `initialize` → `tools/list`, `resources/list`, `prompts/list` discovery and caching.
- **Interactive MCP JSON-RPC 2.0 Playground**:
  - Fire live JSON-RPC calls against any connector or the built-in WordPress MCP Server, click discovered tools to auto-populate `tools/call` arguments, inspect HTTP status/latency/JSON, and copy as `cURL`.
- **Built-in WordPress MCP Server (`/wp-json/mcp-connector/v1/mcp`)**:
  - Exposes safe WordPress tools (`wp_list_posts`, `wp_get_post`, `wp_list_categories_tags`, `wp_list_connectors`, `wp_site_health_info`, and Draft-Only `wp_create_draft`) protected by **SHA-256 Scoped Bearer Tokens** (`read` / `draft` / `admin`).
- **Universal AI IDE Client Config Generator**:
  - 1-click export for **Claude Desktop**, **Cursor**, **VS Code / GitHub Copilot**, **Google Antigravity / Gemini**, **Windsurf / Cline**, and **Docker `.env`** (secrets masked as `${ENV_VAR}` by default).
- **20+ Geek MCP Connector Blueprints & JSON/`mcpServers` Importer**:
  - 1-click templates for Affronter MCP Hub, GitHub, Cloudflare, Gemini, Anthropic, OpenAI, Firebase, Docker MCP Toolkit, n8n, Supabase, Databricks, Stripe, Notion, Slack, Linear, Hugging Face, Figma, Chrome DevTools, Sequential Thinking, and Ollama.
- **Zero-Trust Security, Circuit Breaker, Cron Watchdog & Webhook Alerts**:
  - AES-256-CBC secret encryption at rest, SSRF Guard (cloud metadata always blocked; local dev opt-in), automatic Circuit Breaker with cooldown, WP-Cron health watchdog, Slack/Discord/n8n & email alerts, and secret-redacted Audit Logs.
- **Geek Command Palette (`⌘K` / `Ctrl+K`) + Shortcodes + WP Dashboard Widget**:
  - Shortcodes: `[mcp_connector_status]`, `[mcp_mars_sol_clock]`, `[mcp_connector_directory]`.

## Installation

1. Upload `mcp-connector-integration-2.0.0.zip` via **WordPress Admin → Plugins → Add New → Upload Plugin**.
2. Activate the plugin (automatically upgrades existing v1.0.0 tables safely via `dbDelta`).
3. Open **MCP Connectors → Command Center** and upload your Gemini 1400×650 Computing-Planet Banner!
