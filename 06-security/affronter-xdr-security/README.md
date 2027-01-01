# Affronter XDR Security Suite — Microsoft Defender XDR Enterprise Edition (v2.0.0)

**Version:** 2.0.0  
**Ecosystem:** Affronter Cloud AI-Ecosystem (`affronter-group.com`, `cms-blogger.eu` & Portfolio Fortresses)  
**Company:** Affronter II | AI-Development and Digital Services GmbH  
**Head Office:** Leopoldstraße 2–8, 32051 Herford, Deutschland  
**Founder & Author:** Michelle-Sandra Affronter II  
**License:** GPL v2 or later  

---

## Overview & Microsoft Defender XDR Parity

**Affronter XDR Security Suite v2.0.0** is a full Extended Detection & Response (XDR) fortress built for WordPress, specifically hardened against live brute-force attacks using fake/non-existent usernames, credential stuffing, password spraying, XML-RPC amplification, and web application exploits.

### Core Active Defense Modules
1. **Brute-Force Terminator & Ghost-User Instant Trap (`includes/LoginProtection/LoginShield.php`)**:
   - **Ghost-User Instant Trap:** Any login attempt using a non-existent username or blacklisted honeypot username (`admin`, `administrator`, `root`, `wpadmin`, `test`, `demo`, `webmaster`, `wordpress`) triggers an immediate lockout & 24h firewall block (`T1110.001`).
   - **Automatic Attack Disruption:** Detects Password Spraying (`>= 3` distinct usernames from one IP) and automatically disrupts & contains the source IP for 72h (`T1110.003`).
   - **Invisible Login Form Honeypot:** Stops automated bots before WordPress hashes a password.
   - **Adaptive Progressive Lockout:** Escalates from 30 min → 24h → 7 days with UTC-safe timestamp enforcement and Safe Admin IP Allowlist (1-click „Add My IP“ self-lockout guard).
   - **Active Admin Session Kill-Switch:** Revoke all other administrator sessions across all devices in 1 click (`WP_Session_Tokens`).
2. **Real-Time WAF & IP/CIDR Firewall (`includes/Firewall/WafEngine.php`)**:
   - Instant HTTP `403` enforcement for manual & automated IP/CIDR blocklists.
   - Real-time signatures for **SQL Injection (`T1190`)**, **XSS (`T1059.007`)**, **PHP RCE/Wrappers (`T1059`)**, **Path Traversal & Secret Probes (`.env`, `/.git/`, `wp-config.php`, `T1083`)**, **Offensive Scanners (`sqlmap`, `nikto`, `wpscan`, `nuclei`, `hydra`, `T1595`)**, and **direct `xmlrpc.php` hard-kill**.
3. **Attack Surface Reduction — 12 Hardening Controls (`includes/Hardening/HardeningEngine.php`)**:
   - XML-RPC & `system.multicall` kill, REST API `/wp/v2/users` enumeration block, `?author=1` redirect block, generic login error masking, WP version removal, OWASP HTTP Security Headers + HSTS + `X-Powered-By` removal, Pingback kill, Uploads Webshell scanning, and optional `DISALLOW_FILE_EDIT`.
4. **Correlated Incident Center & MITRE ATT&CK Engine (`includes/Incidents/IncidentEngine.php`)**:
   - Real-time correlation of High/Critical signals into deduplicated Incidents (6h window) tagged with MITRE ATT&CK Tactics & Techniques, 1-click **„Contain & Ban IP“**, and rate-limited **Zero-Trust Webhook (Slack/Teams/Discord/JSON) & E-Mail Alerts** with optional GDPR IP masking.
5. **Microsoft-Style Secure Score (0–100 SVG Ring) & Exposure Management (`includes/SecurityScore/SecurityScoreEngine.php`)**:
   - Transparent weighted score across 4 pillars: Identity/Brute-Force (30), Hardening/ASR (30), WAF/TLS (20), Integrity/Incidents (20).
6. **Advanced Hunting Console & CSV/JSON Evidence Export (`includes/Admin/FirewallHuntingPage.php`)**:
   - Filter across all security events by full text, IP, MITRE ID, severity, and timeframe; export directly as CSV or JSON evidence bundles.
7. **File Integrity Monitoring (SHA-256) & Uploads Webshell Radar (`includes/Integrity/FileIntegrityMonitor.php`)**:
   - SHA-256 baseline for critical WordPress root/theme files + bounded heuristic scan of `wp-content/uploads/` for rogue PHP files and webshell signatures.
8. **Affronter Mars SOC Design**:
   - Mars Sol Dashboard A (5 Astronomy Magiccards + 10 Live World Clocks), Pills, Chips, 3px Hover-Lift Magiccards, 7-Day Inline SVG Threat Bar Chart, and Mars-Ocker Excel Telemetry Tables — zero external CDNs.

## Installation (Drop-In Upgrade over v1.0.0)
1. Upload `affronter-xdr-security-2.0.0.zip` via **WordPress Admin → Plugins → Add New → Upload Plugin → Replace current with uploaded**.
2. Open **Affronter XDR → 🔐 Login Shield** and click **🛡️ Meine IP auf Allowlist setzen** (so you can never lock yourself out).
3. Verify **Ghost-User Instant Trap**, **WAF**, **XML-RPC Kill**, and **REST User-Enumeration Block** are active (all enabled safely by default!).
4. Run your first **🧬 FIM & Webshell Scan** under **Affronter XDR → FIM & Webshell**.

See [CHANGELOG.md](CHANGELOG.md) and [readme.txt](readme.txt) for full version history.

---
*Created with AI by Affronter Cloud AI-Ecosystem*
