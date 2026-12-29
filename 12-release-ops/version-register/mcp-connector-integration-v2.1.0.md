# Release-Eintrag — Affronter MCP Connector Integration v2.1.0

> Pfad: `12-release-ops/version-register/mcp-connector-integration-v2.1.0.md` · Status: freigegeben · Datum: 2026-12-29

## Release-Metadaten [BELEGT]
| Feld | Wert |
|---|---|
| Paket | `mcp-connector-integration` (WordPress-Plugin) |
| Version | `2.1.0` (Upgrade von `2.0.0`) |
| Quellpfad im Repo | `04-mcp-hub/wp-mcp-connector-integration/` |
| Release-Archiv | `mcp-connector-integration-2.1.0.zip` (140 KB) |
| SHA-256 (ZIP) | `8ba2b68d50595c11117e0d692984adb3c06d9dc953947fe8bfebf1fc9992a7a0` |
| Katalogumfang | **500 kuratierte MCP-Connectors & Integrationen** in 20 Kategorien (136 Zero-Auth sofort testbar) |
| Unternehmen | Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Deutschland |

## Test- und Prüfnachweise [BELEGT]
- **PHP 8.3 Lint (`php -l`):** Alle 16 `.php`-Dateien ohne Syntaxfehler bestanden.
- **JavaScript Check (`node --check`):** `admin/js/admin-script.js` ohne Syntaxfehler bestanden.
- **JSON-Katalog-Validierung:** `assets/mcp-catalog-500.json` valide (exakt 500 eindeutige IDs, 20 Kategorien × 25 Einträge).
- **Secret- & PII-Audit:** Bestanden (0 Geheimdaten, 0 echte Tokens, 0 persönliche E-Mails in allen 22 Plugin-Dateien).

## Änderungen in v2.1.0 [BELEGT]
- **500 MCP-Connectors & Integrationen Mega-Katalog** (`assets/mcp-catalog-500.json`): Live-Suche, Auth-/Transport-Filter, Paginierung (`24/60/120/500`), Kategorie-Install (25), Zero-Auth-Pack-Install (136), Multi-Select-Install & All-500-Install mit automatischer Duplikatsprüfung.
- **401 Authorization-Header Quick-Setup-Assistent**: Sendet `MCP-Protocol-Version: 2025-03-26`, bereinigt versehentliche doppelte `Bearer `-Präfixe, zeigt `🔑 Token fehlt`-Badges und öffnet bei HTTP 401/403 (z. B. GitHub Official MCP Server) direkt den verschlüsselten Quick-Token-Dialog ohne Fehl-Auslösung des Circuit Breakers.
- **Chunked Async Batch Probe**: Testet bis zu 500+ Connectors in 4er-Batches mit Live-Fortschrittsbalken und Stopp-Button ohne PHP-Timeout.
- **Paginierte 500+ Flotten- & Dashboard-Matrix**: Flüssige Darstellung für bis zu 500+ installierte Connectors (`25/50/100/250/500` pro Seite).

## Verlauf
| Datum | Änderung | Autor oder Agent | Status |
|---|---|---|---|
| 2026-12-29 | Release v2.1.0 (500-Connector-Katalog & 401 Auth-Assistent) registriert | Antigravity (KI-Agent) | freigegeben |

*Created with AI by Affronter Cloud AI-Ecosystem*
