# Gateway

> Pfad: `04-mcp-hub/gateway/` · Status: Startinhalt (teilweise) · Angelegt: 2026-12-24

## Zweck
MCP-Server mit Katalogsuche: Werkzeuge, Tokens, Limits, Clients

## Inhalt (wird gefüllt)
- [ANGABE] Gebaut: Gateway 0.1.0, fünf lesende Werkzeuge (Betriebs- und Sicherheitsdetails im internen Register).
- [BELEGT] WordPress Easy MCP AI Gateway (`https://affronter-group.com/wp-json/easy-mcp-ai/v1/mcp`): Streamable HTTP (`POST`/`GET`/`DELETE`), RFC 9728 OAuth Discovery (`bearer_methods_supported: ["header"]`) — Doku & Client-Vorlagen siehe [`WORDPRESS-MCP-INTEGRATION.md`](./WORDPRESS-MCP-INTEGRATION.md), [`wordpress-mcp-config.example.json`](./wordpress-mcp-config.example.json) und [`vscode-mcp.example.json`](./vscode-mcp.example.json).
- Kein Token in URLs, Chats oder diesem Repository.

## Regeln für diesen Ordner
- Keine Secrets, Tokens, Zugangsdaten oder personenbezogenen Daten.
- Aussagen tragen ein Etikett: [BELEGT] · [ANGABE] · [GEPLANT] · [OFFEN].
- Änderungen mit Datum und kurzer Begründung im Abschnitt „Verlauf“ festhalten.

## Verlauf
| Datum | Änderung | Autor oder Agent | Status |
|---|---|---|---|
| 2026-12-24 | Ordner als Gerüst angelegt | Antigravity (KI-Agent) | Startinhalt |
| 2026-12-28 | Auth- und Sperrdetails bereinigt (Qodo-Review) | Antigravity (KI-Agent) | Bereinigt |
| 2026-12-29 | WordPress Easy MCP AI Gateway-Doku & secret-freie Client-Configs (`mcp_config`/`vscode`) ergänzt | Antigravity (KI-Agent) | Ergänzt |

*Created with AI by Affronter Cloud AI-Ecosystem*
