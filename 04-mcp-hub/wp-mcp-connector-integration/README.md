# Affronter MCP Connector Integration — Computing Planet Edition (v2.1.0)

**Version:** 2.1.0  
**Ecosystem:** Affronter Cloud AI-Ecosystem  
**Company:** Affronter II | AI-Development and Digital Services GmbH  
**Head Office:** Leopoldstraße 2–8, 32051 Herford, Deutschland  
**Founder & Author:** Michelle-Sandra Affronter II  
**Associated Brand in Ecosystem:** Affronter II | Mars Cosmetics and Perfumes  
**License:** GPL v2 or later  

---

## Highlights & Power-User Features (v2.1.0)

- **500 Curated MCP Connectors & Integrations Mega-Catalog (`assets/mcp-catalog-500.json`)**:
  - 500 unique real-world connectors across **20 categories** (25 per category), including **136 Zero-Auth endpoints** ready to test immediately (`200 OK` without API keys).
  - Full client-side search, auth/transport filters, pagination (`24 / 60 / 120 / All 500`), 1-click single install, category install (25), Zero-Auth Pack install (136), multi-select batch install, or All-500 install with automatic deduplication.
- **Smart 401 Authorization Header Assistant & GitHub MCP Fix**:
  - Automatically sends `MCP-Protocol-Version: 2025-03-26`, auto-strips accidental duplicate `Bearer ` prefixes, flags auth-missing connectors with a `🔑 Token fehlt` badge, and opens a 1-click AES-256-CBC Quick-Token modal when HTTP 401/403 occurs (without falsely tripping the Circuit Breaker).
- **Chunked Async Batch Probe**:
  - Probes up to 500+ installed connectors in parallel batches of 4 with live progress bar and Stop control — zero PHP execution timeouts.
- **Top Corporate Ecosystem Header & Full-Width 1400 × 650 Computing-Planet Banner Studio**:
  - Displays `Affronter Cloud AI-Ecosystem & Affronter II | AI-Development and Digital Services & Affronter II | Mars Cosmetics and Perfumes` at the top, followed by the full-width 1400×650 banner with Drag & Drop + WP Media Library upload and built-in Gemini Prompt Modal.
- **Affronter Mars Sol Dashboard + 10 World Clocks + 9 Languages + Mars Night Mode**.
- **Interactive JSON-RPC 2.0 Playground, Built-in WordPress MCP Server (`/wp-json/mcp-connector/v1/mcp`), Universal AI-IDE Config Generator, Zero-Trust SSRF Guard, Circuit Breaker, Cron Watchdog, SVG Telemetry Charts & `⌘K` Command Palette**.

## Installation

1. Upload `mcp-connector-integration-2.1.0.zip` via **WordPress Admin → Plugins → Add New → Upload Plugin** (or replace v2.0.0 directly).
2. Activate the plugin and open **MCP Connectors → Command Center**.
