# Changelog — Affronter XDR Security Suite

All notable changes to **Affronter XDR Security Suite** by **Affronter II | AI-Development and Digital Services GmbH** (`Leopoldstraße 2–8, 32051 Herford, Deutschland`) are documented in this file.

## [2.0.0] — 2027-01-01 (Microsoft Defender XDR Enterprise Edition)

### Security & Critical Fixes (from v1.0.0 Audit)
- **Removed 50+ leftover `.bak` / `.rc-*` / `.before-*` / `.corrupted` / `.save` files** from the plugin directory (eliminates raw PHP source exposure risk).
- **Fixed missing `wp_afxdr_incidents` DB table** in `Database/Installer.php` and added automatic `maybe_upgrade()` migration + daily retention pruning (`afxdr_daily_prune`).
- **Booted `HardeningEngine` & `HardeningSettings`** in `Core/Bootstrap.php` (were completely inactive in v1.0.0!).
- **Fixed broken `<form>` opening tags** in `Admin/IntegrityPage.php` and `Admin/HardeningSettings.php`.
- **Fixed UTC timezone bug** in `LoginShield::is_ip_locked()` so lockouts enforce exact duration on non-UTC servers.
- **Eliminated duplicate login event rows** previously double-logged by `LoginMonitor` + `LoginShield`.
- **Removed hardcoded `cms-blogger.eu` title** and jarring 8-second forced page reload in `AdminMenu.php`.

### Added
- **Ghost-User Instant Trap (`LoginShield.php`)**: Instant lockout & 24h firewall ban when attackers probe non-existent or blacklisted honeypot usernames (`admin`, `root`, `wpadmin`, `test`, etc.).
- **Automatic Attack Disruption**: Detects Password Spraying (`>= 3` distinct usernames from one IP) and automatically blocks the IP for 72h with a Critical MITRE `T1110.003` incident.
- **Invisible Login Form Honeypot**: Traps automated credential-stuffing bots before password hashing.
- **Real-Time WAF & IP/CIDR Blocklist (`Firewall/WafEngine.php`, `wp_afxdr_blocklist`)**: Blocks SQLi (`T1190`), XSS (`T1059.007`), PHP RCE/Wrappers (`T1059`), Path Traversal / `.env` / `/.git/` / `wp-config.php` (`T1083`), offensive scanners (`T1595`), and direct `xmlrpc.php` probes.
- **12 Attack Surface Reduction (ASR) Controls (`HardeningEngine.php`)**: Added REST `/wp/v2/users` enumeration block, `system.multicall` & Pingback kill, HSTS & `X-Powered-By` removal, and 1-Click „Fortress Optimal Baseline“ preset.
- **MITRE ATT&CK Incident Correlation & Zero-Trust Alerts (`IncidentEngine.php`)**: Real-time correlation, 6-hour attack deduplication, 1-click **Contain & Ban IP**, and Slack/Teams/Discord/Email Webhook alerts with GDPR IP masking option.
- **Advanced Hunting & Evidence Export (`Admin/FirewallHuntingPage.php`)**: Multi-filter event hunting + 1-click CSV & JSON export.
- **Uploads Webshell Heuristic Radar (`FileIntegrityMonitor.php`)**: Scans `wp-content/uploads/` for rogue PHP files and webshell signatures.
- **Active Admin Session Kill-Switch (`LoginShieldPage.php`)**: Terminate all other administrator sessions in 1 click + 1-click „Add My IP to Allowlist“ self-lockout guard.
- **Affronter Mars SOC Design (`UiHelper.php`, `assets/afxdr-admin.css`, `assets/afxdr-admin.js`)**: Mars Sol Dashboard A (5 Astronomy Magiccards + 10 World Clocks), SVG Secure Score Ring (0–100), 7-Day Inline SVG Threat Bar Chart, Pills, Chips, 3px Hover-Lift Magiccards, and Mars-Ocker Excel tables.

## [1.0.0] — 2026-12-24
- Initial prototype with basic login lockout, traffic logger, event table, and threat analytics page.

---
*Created with AI by Affronter Cloud AI-Ecosystem*
