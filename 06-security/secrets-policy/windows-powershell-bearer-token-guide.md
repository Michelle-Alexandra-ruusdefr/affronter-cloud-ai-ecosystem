# Windows PowerShell & CLI Leitfaden — Bearer-Tokens sicher erzeugen & erneuern

> Pfad: `06-security/secrets-policy/windows-powershell-bearer-token-guide.md` · Status: belegt · Datum: 2026-12-29

## Grundregel [BELEGT]
- Niemals echte Tokens in GitHub-Repositories, Chats, Screenshots oder URLs speichern.
- Unterschied beachten:
  1. **Externe Anbieter (GitHub, OpenAI, Stripe, Cloudflare, Google Cloud):** Der Token muss immer vom jeweiligen Anbieter ausgestellt werden (z. B. über CLI wie `gh auth token` oder das Anbieter-Dashboard).
  2. **Eigener Affronter AI-Workspace / WordPress MCP-Server:** Eigene kryptografisch zufällige 256-Bit Bearer-Tokens erzeugt man direkt im Plugin-Vault (*Client Configs & Server*) oder per Windows PowerShell.

## 1. Frischen GitHub MCP Bearer-Token per Windows PowerShell (`gh` CLI) [BELEGT]
```powershell
# Einmalig (falls gh noch nicht installiert):
winget install --id GitHub.cli -e

# Anmelden / abgelaufenen Token erneuern:
gh auth login --web

# Aktiven Bearer-Token direkt sicher in die Zwischenablage kopieren (ohne Anzeige auf dem Bildschirm):
gh auth token | Set-Clipboard
```

### Direkter MCP-Verbindungstest in Windows PowerShell:
```powershell
$token = gh auth token
Invoke-RestMethod -Uri "https://api.githubcopilot.com/mcp/" -Method Post `
  -Headers @{
    Authorization          = "Bearer $token"
    Accept                 = "application/json, text/event-stream"
    "MCP-Protocol-Version" = "2025-03-26"
  } `
  -ContentType "application/json" `
  -Body '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-03-26","capabilities":{},"clientInfo":{"name":"affronter-ps-test","version":"2.2.0"}}}'
```

## 2. Eigenen 256-Bit Bearer-Token per Windows PowerShell erzeugen (ohne Zusatztools) [BELEGT]
```powershell
$b = New-Object byte[] 32
[System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($b)
$token = "aff_mcp_" + ([System.BitConverter]::ToString($b) -replace '-','').ToLower()
$token | Set-Clipboard
Write-Host "Neuer 256-Bit Bearer-Token liegt sicher in der Zwischenablage (Länge: $($token.Length) Zeichen)."
```

## Verlauf
| Datum | Änderung | Autor oder Agent | Status |
|---|---|---|---|
| 2026-12-29 | Windows PowerShell & CLI Bearer-Token Leitfaden angelegt | Antigravity (KI-Agent) | belegt |

*Created with AI by Affronter Cloud AI-Ecosystem*
