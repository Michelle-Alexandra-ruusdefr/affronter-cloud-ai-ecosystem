# Release-Eintrag — Affronter MCP Connector Integration v2.0.0

> Pfad: `12-release-ops/version-register/mcp-connector-integration-v2.0.0.md` · Status: freigegeben · Datum: 2026-12-29

## Release-Metadaten [BELEGT]
| Feld | Wert |
|---|---|
| Paket | `mcp-connector-integration` (WordPress-Plugin) |
| Version | `2.0.0` (Upgrade von `1.0.0`) |
| Quellpfad im Repo | `04-mcp-hub/wp-mcp-connector-integration/` |
| Release-Archiv | `mcp-connector-integration-2.0.0.zip` |
| SHA-256 (ZIP) | `98ed76c5b30f54014da376dc17843c001128e360ba1f0cec63e989b5cd12ec57` |
| Voraussetzungen | WordPress 6.0+, PHP 8.0+, MySQL 5.7+ / MariaDB 10.2+ |
| Unternehmen | Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Deutschland |

## Test- und Prüfnachweise [BELEGT]
- **PHP 8.3 Lint (`php -l`):** Alle 16 `.php`-Dateien ohne Syntaxfehler bestanden.
- **JavaScript Check (`node --check`):** `admin/js/admin-script.js` ohne Syntaxfehler bestanden.
- **SVG XML Validation:** `assets/default-computing-planet-banner.svg` valide.
- **Secret- & PII-Audit:** Bestanden (0 Geheimdaten/Tokens/PII — siehe `06-security/owasp-release-gate/mcp-connector-integration-v2.0.0-audit.md`).

## Wesentliche Änderungen (1.0.0 → 2.0.0) [BELEGT]
- Top-Corporate-Header & vollbreites 1400×650 Computing-Planet Banner Studio (Drag & Drop + WP-Mediathek).
- Affronter Mars Sol Dashboard (5 Mars-Karten + 5 MCP-Karten + 10 Weltuhren + 9 Sprachen + Mars Night Mode).
- Echte MCP JSON-RPC 2.0 Engine (`streamable-http`, `sse`, `rest`, `stdio-bridge`), Capability Discovery & Live Playground.
- Built-in WordPress MCP Server (`/wp-json/mcp-connector/v1/mcp`) mit SHA-256 Scoped Bearer Tokens & Draft-Only-Schutz.
- Universal AI-IDE Client Config Generator (Claude Desktop, Cursor, VS Code, Antigravity, Windsurf, Docker `.env`).
- 20+ Geek Blueprints, `mcpServers`-Importer, Circuit Breaker, WP-Cron Watchdog, SVG-Charts, CSV-Export, `⌘K` Command Palette & Shortcodes.

## Verlauf
| Datum | Änderung | Autor oder Agent | Status |
|---|---|---|---|
| 2026-12-29 | Release v2.0.0 registriert und Prüfnachweise dokumentiert | Antigravity (KI-Agent) | freigegeben |

*Created with AI by Affronter Cloud AI-Ecosystem*
