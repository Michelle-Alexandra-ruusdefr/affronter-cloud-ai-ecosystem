# MCP-Hub

> Pfad: `04-mcp-hub/` · Status: aktiv (WordPress MCP Connector Integration v3.0.0 + 30.000-Connector Sharded Hyper-Scale Katalog enthalten) · Angelegt: 2026-12-24

## Zweck
MCP-Katalog, Gateway, Editor, WordPress MCP Connector Integration (30.000 Konnektoren in 30 Shards) und Marktplatz auf affronter-group.com

## Inhalt
- [BELEGT] [wp-mcp-connector-integration/](wp-mcp-connector-integration/) – WordPress-Plugin **Affronter MCP Connector Integration — Computing Planet Hyper-Scale Edition v3.0.0** (30.000 kuratierte MCP-Connectors & Cloud-Productivity-Integrationen in 30 komprimierten Shards à 1.000 Einträge, 771,6 KB gesamt; inkl. 7.000 Flagship Cloud-Suites für AWS, Microsoft 365/Azure/Copilot, Google Cloud/Workspace/Gemini, Slack, Atlassian, Claude.ai & ChatGPT, 6.000 Zero-Auth, 12.000 native MCP-Module, O(1) Sharded Streaming-Engine < 8 MB Peak-RAM, MD5-dedupliziertes Bulk-SQL, 401 Authorization-Header-Assistent, 1400×650 Computing-Planet Banner Studio, Mars Sol Dashboard & Built-in WordPress MCP Server).

## Unterordner
- [wp-mcp-connector-integration/](wp-mcp-connector-integration/) – WordPress-Plugin v3.0.0 (Quellcode, 30 Shards unter `assets/catalog-shards/`, `mcp-catalog-summary.json`, Assets, DE/EN Dokumentation)
- [catalog-and-sources/](catalog-and-sources/) – Hub, Quellen (offizielle Registry, GitHub, Docker), Sync, Cron
- [explorer-categories-tags/](explorer-categories-tags/) – Explorer, deutsche Kategorien und Tags, Regeln der Einordnung
- [health-reachability/](health-reachability/) – Erreichbarkeitsprüfung, SSRF-Schutz, Status-Bedeutungen
- [docker-source/](docker-source/) – Einmal-Import des Docker-Katalogs, Zuordnung der Felder
- [access-roles/](access-roles/) – Rollen, Rechte, Matrix Wer darf was
- [gateway/](gateway/) – MCP-Server mit Katalogsuche: Werkzeuge, Tokens, Limits, Clients
- [editor/](editor/) – Redaktions-MCP: nur Entwürfe, Werkzeuge, Prüfablauf
- [deduplication/](deduplication/) – Deduplizierung nach Repository: Regeln und Messbericht
- [marketplace-frontend/](marketplace-frontend/) – Marktplatz-Seiten, SEO-URLs, Karten, Kopier-Fenster
- [registry-copilot/](registry-copilot/) – Registry nach v0.1 für GitHub Copilot, Voraussetzungen

## Regeln für diesen Ordner
- Keine Secrets, Tokens, Zugangsdaten oder personenbezogenen Daten.
- Aussagen tragen ein Etikett: [BELEGT] · [ANGABE] · [GEPLANT] · [OFFEN].
- Änderungen mit Datum und kurzer Begründung im Abschnitt „Verlauf“ festhalten.

## Verlauf
| Datum | Änderung | Autor oder Agent | Status |
|---|---|---|---|
| 2026-12-24 | Ordner als Gerüst angelegt | Antigravity (KI-Agent) | leer |
| 2026-12-29 | WordPress-Plugin `wp-mcp-connector-integration` v2.0.0 nach Secret-/OWASP-Prüfung eingepflegt | Antigravity (KI-Agent) | belegt |
| 2026-12-29 | Upgrade auf v2.1.0: 500 kuratierte MCP-Connectors & Integrationen, 401 Auth-Assistent & Chunked Batch Probe | Antigravity (KI-Agent) | belegt |
| 2026-12-29 | Upgrade auf v2.2.0 (AI-Workspace Finale): 5.000 MCP-Connectors (`mcp-catalog-5000.json.gz`), Bulk-SQL, serverseitige Paginierung & Windows PowerShell Token-Guide | Antigravity (KI-Agent) | belegt |
| 2026-12-30 | Upgrade auf v3.0.0 (30.000 Hyper-Scale Premiere): 30.000 Connectors in 30 Shards (inkl. 7.000 Flagship Cloud-Suites AWS/Microsoft/Google/Slack/Atlassian/Claude.ai/ChatGPT), O(1) Streaming-Engine & MD5 Bulk-SQL | Antigravity (KI-Agent) | belegt |

*Created with AI by Affronter Cloud AI-Ecosystem*
