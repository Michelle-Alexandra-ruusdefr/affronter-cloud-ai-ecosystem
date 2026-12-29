# MCP-Hub

> Pfad: `04-mcp-hub/` · Status: aktiv (WordPress MCP Connector Integration v2.2.0 + 5.000-Connector AI-Workspace Katalog enthalten) · Angelegt: 2026-12-24

## Zweck
MCP-Katalog, Gateway, Editor, WordPress MCP Connector Integration (5.000 Konnektoren) und Marktplatz auf affronter-group.com

## Inhalt
- [BELEGT] [wp-mcp-connector-integration/](wp-mcp-connector-integration/) – WordPress-Plugin **Affronter MCP Connector Integration — Computing Planet AI-Workspace Edition v2.2.0** (5.000 kuratierte MCP-Connectors & Integrationen in 20 Kategorien, 1.141 Zero-Auth, High-Speed Multi-Row Bulk-SQL & serverseitige Paginierung, 401 Authorization-Header-Assistent + Windows PowerShell Token-Guide, Full-Width 1400×650 Computing-Planet Banner Studio, Mars Sol Dashboard & 10 Weltuhren, JSON-RPC 2.0 Playground, Built-in WordPress MCP Server & Zero-Trust SSRF Guard).

## Unterordner
- [wp-mcp-connector-integration/](wp-mcp-connector-integration/) – WordPress-Plugin v2.2.0 (Quellcode, `mcp-catalog-5000.json.gz`, Assets, DE/EN Dokumentation)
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

*Created with AI by Affronter Cloud AI-Ecosystem*
