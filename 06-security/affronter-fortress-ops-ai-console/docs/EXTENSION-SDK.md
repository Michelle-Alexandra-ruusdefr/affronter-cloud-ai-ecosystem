# Affronter Extension SDK 1.0 (Fortress v3.0.0)

Executable extensions are reviewed modules or separate WordPress plugins that pass an independent security review. The Fortress v3.0.0 core exposes these filters and dedicated Marketplace integration points:

- `affronter_fortress_extension_catalog` — register reviewed Marketplace Magiccard entries (supports `id`, `name`, `icon`, `category`, `category_label`, `accent`, `is_new`, `badges` [Pills], `chips` [Capability Chips], `capabilities`, `hooks`, `config_schema`, `default_config`).
- `affronter_fortress_dashboard_context` — add read-only, non-secret dashboard facts (including Security Posture Score & active extensions). The resulting JSON is redacted before provider transmission.
- `affronter_fortress_agent_system_prompt` — extend an agent system prompt.
- `affronter_fortress_media_generate` — return a complete file result (`filename`, `mime`, `base64`, optional `note`) or `WP_Error`; return `null` to let the core continue.
- `affronter_fortress_openai_web_tool` — override the OpenAI Responses web-tool identifier if the provider changes it.

## Built-in v3.0.0 Official Extension Suite (6 New + 4 Core)

1. `owasp-headers-shield` — OWASP Security Headers & CSP Studio (`send_headers`)
2. `integrity-watchdog` — Core & Plugin File Integrity Watchdog (SHA-256 baseline + `manifest.sha256`)
3. `mcp-workspace-bridge` — MCP Zero-Trust Workspace Bridge (`/wp-json/affronter-fortress/v1/mcp-manifest`)
4. `ai-threat-hunter` — AI Threat Hunter & Bot-Anomaly Analyzer (`wp_login_failed`, `xmlrpc_enabled`, `template_redirect`)
5. `eu-compliance-guard` — DSGVO, § 5 DDG & EU AI Act Compliance Auditor
6. `fortress-killswitch-vault` — Emergency Lockdown, Kill-Switch & SHA-256 Config Snapshot Vault

An extension must perform its own capability, nonce, privacy, endpoint, rate-limit, and billing checks. Never place secrets in the catalog or dashboard context.
