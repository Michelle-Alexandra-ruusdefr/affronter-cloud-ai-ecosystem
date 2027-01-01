=== Affronter XDR Security Suite ===
Contributors: affronter
Tags: security, xdr, brute-force, waf, firewall, mitre-attack, hardening, file-integrity
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Microsoft Defender XDR-inspired Security Fortress for WordPress by Affronter II | AI-Development and Digital Services GmbH (Leopoldstraße 2–8, 32051 Herford, Deutschland).

== Description ==

Affronter XDR Security Suite transforms WordPress into an Enterprise Zero-Trust Fortress with active brute-force termination, real-time WAF, MITRE ATT&CK incident correlation, Microsoft-style 0–100 Secure Score, Advanced Hunting, File Integrity & Uploads Webshell scanning, and the Affronter Mars Sol SOC Dashboard.

Key features:
* **Ghost-User Instant Trap:** Immediately locks and blocks IPs probing non-existent or blacklisted honeypot usernames (`admin`, `root`, `wpadmin`, `test`, etc.).
* **Automatic Attack Disruption:** Detects Password Spraying (>= 3 distinct usernames/IP) and blocks the attacker for 72 hours automatically.
* **Real-Time WAF & IP/CIDR Blocklist:** Stops SQLi, XSS, LFI/Secret Probes (`.env`, `/.git/`, `wp-config.php`), PHP RCE wrappers, offensive scanners (`sqlmap`, `nikto`, `wpscan`, `nuclei`), and direct `xmlrpc.php` abuse.
* **12 Attack Surface Reduction (ASR) Controls:** XML-RPC kill, REST `/wp/v2/users` enumeration block, `?author=` redirect block, generic login errors, OWASP Security Headers + HSTS, Pingback kill, WP version hiding.
* **Correlated Incident Center (MITRE ATT&CK):** Deduplicated incidents with MITRE Tactics & Techniques, 1-click Contain & Ban IP, and Slack/Teams/Discord/Email Webhook alerts with optional GDPR IP masking.
* **Advanced Hunting & CSV/JSON Evidence Export:** Query events by severity, MITRE ID, IP, username, or text and export evidence bundles.
* **SHA-256 File Integrity & Uploads Webshell Radar:** Monitors critical root/theme files and scans `wp-content/uploads/` for rogue PHP files.
* **Active Admin Sessions Kill-Switch:** Revoke all other administrator sessions in 1 click.

== Installation ==

1. Upload `affronter-xdr-security-2.0.0.zip` under Plugins -> Add New -> Upload Plugin (choose "Replace current with uploaded" if upgrading from v1.0.0).
2. Activate the plugin. Database tables (`afxdr_incidents`, `afxdr_blocklist`, and MITRE telemetry columns) upgrade automatically.
3. Go to **Affronter XDR -> Login Shield** and click **Add My IP to Allowlist**.
4. Run an initial **FIM & Webshell Scan** under **Affronter XDR -> FIM & Webshell**.

== Changelog ==

= 2.0.0 - 2027-01-01 =
* **Critical Bug Fixes from v1.0.0:**
  * Fixed missing `wp_afxdr_incidents` table creation in `Database/Installer.php` and added automatic `maybe_upgrade()` migration.
  * Fixed `Core/Bootstrap.php` never loading or booting `HardeningEngine` and `HardeningSettings` (all hardening controls now active!).
  * Fixed broken `<form>` tags in `Admin/IntegrityPage.php` and `Admin/HardeningSettings.php` that prevented saving settings and running FIM scans.
  * Fixed UTC timezone drift in `LoginShield::is_ip_locked()` by enforcing explicit `UTC` timestamp evaluation.
  * Eliminated duplicate login event logging caused by redundant `LoginMonitor` hooks.
  * Removed 50+ leftover `.bak`, `.rc-*`, `.before-*`, `.corrupted`, and `.save` backup files from the production package (major OWASP source-exposure fix!).
  * Removed hardcoded `cms-blogger.eu` label and jarring 8-second forced page reload on `AdminMenu`.
* **New Microsoft Defender XDR Enterprise Features:**
  * Added `Firewall/WafEngine.php` with real-time SQLi, XSS, LFI, RCE, scanner, XML-RPC kill, and IP/CIDR blocklist enforcement (`wp_afxdr_blocklist`).
  * Upgraded `LoginShield.php` with Ghost-User Instant Trap, Honeypot Blacklist Usernames, invisible login form honeypot, adaptive progressive lockouts (30m -> 24h -> 7d), Password-Spray Automatic Attack Disruption (72h), and Active Admin Session Kill-Switch.
  * Upgraded `HardeningEngine.php` to 12 ASR controls including REST `/wp/v2/users` enumeration block, `system.multicall` kill, HSTS & `X-Powered-By` removal.
  * Upgraded `IncidentEngine.php` with real-time MITRE ATT&CK Tactic/Technique correlation, 6-hour deduplication, and rate-limited Slack/Teams/Discord/Email Webhook alerts (with GDPR IP masking option).
  * Added `Admin/FirewallHuntingPage.php` with Advanced Hunting Console and CSV/JSON Evidence Export.
  * Upgraded `FileIntegrityMonitor.php` with `wp-content/uploads/` Webshell Heuristic Scanner.
  * Upgraded `SecurityScoreEngine.php` to 4-pillar Microsoft-style 0–100 Secure Score with inline SVG Ring and actionable remediation links.
  * Unified Affronter Mars SOC Design across all 7 consoles: Mars Sol Dashboard A (5 Astronomy Magiccards + 10 Live World Clocks), Pills, Chips, 3px Hover-Lift Magiccards, 7-Day SVG Threat Chart, and Mars-Ocker Excel tables.

= 1.0.0 - 2026-12-24 =
* Initial release with basic login monitoring, event table, traffic monitor, and prototype analytics.
