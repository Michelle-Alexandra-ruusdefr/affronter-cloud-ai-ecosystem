# MCP-Hub

> Pfad: `04-mcp-hub/` · Status: aktiv (WordPress MCP Connector Integration v2.1.0 + 500-Connector-Katalog enthalten) · Angelegt: 2026-12-24

## Zweck
MCP-Katalog, Gateway, Editor, WordPress MCP Connector Integration und Marktplatz auf affronter-group.com

## Inhalt
- [BELEGT] [wp-mcp-connector-integration/](wp-mcp-connector-integration/) – WordPress-Plugin **Affronter MCP Connector Integration — Computing Planet Edition v2.1.0** (500 kuratierte MCP-Connectors & Integrationen in 20 Kategorien, 136 Zero-Auth sofort testbar, 401 Authorization-Header-Assistent, Chunked Batch Probe, Full-Width 1400×650 Computing-Planet Banner Studio, Mars Sol Dashboard & 10 Weltuhren, JSON-RPC 2.0 Playground, Built-in WordPress MCP Server, Universal IDE Config Generator, Zero-Trust SSRF Guard & Secret Vault).

## Unterordner
- [wp-mcp-connector-integration/](wp-mcp-connector-integration/) – WordPress-Plugin v2.1.0 (Quellcode, 500-Katalog JSON, Assets, DE/EN Dokumentation)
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
| 2026-12-29 | Upgrade auf v2.1.0: 500 kuratierte MCP-Connectors & Integrationen (`assets/mcp-catalog-500.json`), 401 Auth-Assistent & Chunked Batch Probe | Antigravity (KI-Agent) | belegt |

*Created with AI by Affronter Cloud AI-Ecosystem*
