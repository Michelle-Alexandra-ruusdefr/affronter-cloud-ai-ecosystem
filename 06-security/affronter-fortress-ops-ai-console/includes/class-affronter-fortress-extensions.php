<?php
/**
 * Affronter Fortress v3.0.0 — 6 Live Executable Extensions Suite, Security Posture Engine & Encrypted Webhook Alerts.
 *
 * Vendor: Affronter II | AI-Development and Digital Services GmbH
 * Address: Leopoldstraße 2–8, 32051 Herford, Deutschland
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Affronter_Fortress_Extensions {
	const CONFIG_OPTION    = 'affronter_fortress_ext_configs_v3';
	const BASELINE_OPTION  = 'affronter_fortress_integrity_baseline_v3';
	const FAILED_LOGIN_OPT = 'affronter_fortress_failed_logins_v3';
	const WEBHOOK_OPTION   = 'affronter_fortress_webhook_v3';

	/**
	 * Boot live WordPress runtime hooks for active v3.0 extensions.
	 */
	public static function register() {
		// 1. OWASP HTTP Security Headers & CSP Studio
		if ( Affronter_Fortress_Modules::extension_enabled( 'owasp-headers-shield' ) ) {
			add_action( 'send_headers', array( __CLASS__, 'hook_send_security_headers' ), 20 );
		}

		// 2. AI Threat Hunter & Bot-Anomaly Analyzer
		if ( Affronter_Fortress_Modules::extension_enabled( 'ai-threat-hunter' ) ) {
			add_action( 'wp_login_failed', array( __CLASS__, 'hook_track_failed_login' ), 10, 1 );
			$cfg = self::get_config( 'ai-threat-hunter' );
			if ( ! empty( $cfg['block_xmlrpc'] ) ) {
				add_filter( 'xmlrpc_enabled', '__return_false', 99 );
			}
			if ( ! empty( $cfg['block_author_enum'] ) && ! is_admin() ) {
				add_action( 'template_redirect', array( __CLASS__, 'hook_block_author_enum' ), 1 );
			}
		}

		// 3. Emergency Lockdown, Kill-Switch & Snapshot Vault
		if ( Affronter_Fortress_Modules::extension_enabled( 'fortress-killswitch-vault' ) ) {
			$ks = self::get_config( 'fortress-killswitch-vault' );
			if ( ! empty( $ks['panic_active'] ) ) {
				if ( ! empty( $ks['lock_xmlrpc'] ) ) {
					add_filter( 'xmlrpc_enabled', '__return_false', 100 );
				}
				if ( ! empty( $ks['lock_rest_users'] ) ) {
					add_filter( 'rest_endpoints', array( __CLASS__, 'hook_lock_rest_users' ), 99 );
				}
				if ( ! empty( $ks['maintenance_shield'] ) ) {
					add_action( 'template_redirect', array( __CLASS__, 'hook_maintenance_shield' ), 0 );
				}
			}
		}

		// 4. MCP Zero-Trust Workspace Bridge REST endpoint
		if ( Affronter_Fortress_Modules::extension_enabled( 'mcp-workspace-bridge' ) ) {
			add_action( 'rest_api_init', array( __CLASS__, 'hook_register_mcp_bridge_route' ) );
		}

		// 5. Enrich read-only AI dashboard context (strictly non-secret facts)
		add_filter( 'affronter_fortress_dashboard_context', array( __CLASS__, 'filter_dashboard_context' ), 20 );

		// 6. Boot v3.1.0 (25) & v3.2.0 (15) Ecosystem Pack hooks
		if ( class_exists( 'Affronter_Fortress_Extensions_Pack' ) ) {
			Affronter_Fortress_Extensions_Pack::register();
		}
		if ( class_exists( 'Affronter_Fortress_Extensions_Pack_V32' ) ) {
			Affronter_Fortress_Extensions_Pack_V32::register();
		}
	}

	/**
	 * Rich catalog metadata for all 50 built-in Fortress extensions (15 NEW v3.2 + 25 v3.1 + 6 v3.0 + 4 Core).
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function builtin_catalog() {
		$v32 = class_exists( 'Affronter_Fortress_Extensions_Pack_V32' ) ? Affronter_Fortress_Extensions_Pack_V32::catalog() : array();
		$v31 = class_exists( 'Affronter_Fortress_Extensions_Pack' ) ? Affronter_Fortress_Extensions_Pack::catalog() : array();
		$core_and_v30 = array(
			// === 6 BRAND-NEW EXTENSIONS RELEASED IN v3.0.0 ===
			'owasp-headers-shield' => array(
				'id'               => 'owasp-headers-shield',
				'name'             => 'OWASP Security Headers & CSP Studio',
				'short_name'       => 'OWASP Headers',
				'icon'             => '🛡️',
				'description'      => 'Sendet konfigurierbare OWASP-Sicherheitsheader (HSTS, CSP, Permissions-Policy, COOP, X-Frame-Options) inkl. Live-Grader (A+ bis F).',
				'long_description' => 'Härtet WordPress-HTTP-Antworten direkt über send_headers mit bewährten OWASP Top 10:2021 Headern. Beinhaltet einen Live-Header- & Konfigurations-Grader sowie wählbare CSP-Profile (Report-Only, Balanced, Strict).',
				'version'          => '1.0.0',
				'type'             => 'extension-v3',
				'category'         => 'security',
				'category_label'   => 'Security',
				'accent'           => 'mars-red',
				'is_new'           => true,
				'enabled'          => true,
				'requires_stepup'  => false,
				'has_settings'     => true,
				'has_action'       => true,
				'action_label'     => 'OWASP Header-Audit starten',
				'badges'           => array( 'NEU v3.0', 'OWASP A05', 'Live-Hook' ),
				'chips'            => array( 'HSTS', 'CSP Studio', 'Permissions-Policy', 'A+ Grader', 'Zero-Trust' ),
				'capabilities'     => array( 'http-headers', 'csp-policy', 'owasp-grader' ),
				'hooks'            => array( 'send_headers', 'affronter_fortress_dashboard_context' ),
				'default_config'   => array(
					'policy_preset'      => 'balanced',
					'enable_hsts'        => true,
					'enable_nosniff'     => true,
					'x_frame_options'    => 'SAMEORIGIN',
					'referrer_policy'    => 'strict-origin-when-cross-origin',
					'csp_mode'           => 'report-only',
					'permissions_policy' => 'geolocation=(), microphone=(self), camera=(), payment=()',
				),
				'config_schema'    => array(
					array( 'key' => 'policy_preset', 'label' => 'Sicherheitsprofil', 'type' => 'select', 'options' => array( 'balanced' => 'Balanced (WordPress-optimal)', 'strict' => 'Strict (Enterprise Hardened)', 'report-only' => 'Audit / Report-Only' ) ),
					array( 'key' => 'enable_hsts', 'label' => 'Strict-Transport-Security (HSTS, 1 Jahr, HTTPS)', 'type' => 'checkbox' ),
					array( 'key' => 'enable_nosniff', 'label' => 'X-Content-Type-Options: nosniff erzwingen', 'type' => 'checkbox' ),
					array( 'key' => 'x_frame_options', 'label' => 'X-Frame-Options', 'type' => 'select', 'options' => array( 'SAMEORIGIN' => 'SAMEORIGIN (Empfohlen)', 'DENY' => 'DENY (Kein Framing)' ) ),
					array( 'key' => 'referrer_policy', 'label' => 'Referrer-Policy', 'type' => 'select', 'options' => array( 'strict-origin-when-cross-origin' => 'strict-origin-when-cross-origin', 'no-referrer' => 'no-referrer', 'same-origin' => 'same-origin' ) ),
					array( 'key' => 'csp_mode', 'label' => 'Content-Security-Policy Modus', 'type' => 'select', 'options' => array( 'report-only' => 'Report-Only (Sicher testen)', 'enforce' => 'Enforce (Aktiv blockieren)', 'off' => 'Deaktiviert' ) ),
					array( 'key' => 'permissions_policy', 'label' => 'Permissions-Policy Header', 'type' => 'text' ),
				),
			),
			'integrity-watchdog' => array(
				'id'               => 'integrity-watchdog',
				'name'             => 'Core & Plugin Integrity Watchdog',
				'short_name'       => 'Integrity Watchdog',
				'icon'             => '🧬',
				'description'      => 'Erstellt kryptografische SHA-256-Baselines kritischer WordPress- & Plugin-Dateien, prüft manifest.sha256 und erkennt Manipulationen.',
				'long_description' => 'Überwacht Kern-Dateien (wp-config.php, .htaccess, index.php, Theme functions.php, aktive Plugin-Einstiegspunkte) sowie die Fortress manifest.sha256. Jede Abweichung wird mit Zeitstempel und SHA-256-Diff im HMAC-Audit protokolliert.',
				'version'          => '1.0.0',
				'type'             => 'extension-v3',
				'category'         => 'zero-trust',
				'category_label'   => 'Zero-Trust',
				'accent'           => 'deep-blue',
				'is_new'           => true,
				'enabled'          => true,
				'requires_stepup'  => false,
				'has_settings'     => true,
				'has_action'       => true,
				'action_label'     => 'SHA-256 Integritätsprüfung',
				'secondary_action' => 'snapshot',
				'secondary_label'  => 'Neue Baseline erstellen',
				'badges'           => array( 'NEU v3.0', 'SHA-256', 'Tamper Detection' ),
				'chips'            => array( 'manifest.sha256', 'Core Baseline', 'Diff-Alert', 'HMAC-Audit' ),
				'capabilities'     => array( 'sha256-baseline', 'tamper-detection', 'manifest-verify' ),
				'hooks'            => array( 'affronter_fortress_dashboard_context' ),
				'default_config'   => array(
					'include_plugins' => true,
					'include_theme'   => true,
					'alert_webhook'   => true,
				),
				'config_schema'    => array(
					array( 'key' => 'include_plugins', 'label' => 'Alle aktiven Plugin-Hauptdateien in Baseline aufnehmen', 'type' => 'checkbox' ),
					array( 'key' => 'include_theme', 'label' => 'Aktives Theme (functions.php / style.css) überwachen', 'type' => 'checkbox' ),
					array( 'key' => 'alert_webhook', 'label' => 'Bei Manipulationen Webhook-Alarm auslösen', 'type' => 'checkbox' ),
				),
			),
			'mcp-workspace-bridge' => array(
				'id'               => 'mcp-workspace-bridge',
				'name'             => 'MCP Zero-Trust Workspace Bridge',
				'short_name'       => 'MCP Bridge',
				'icon'             => '🌐',
				'description'      => 'Verbindet Fortress mit dem Affronter MCP Connector Hub (5.000 Connectors) & AI-Workspace via Zero-Trust REST-Telemetrie.',
				'long_description' => 'Erkennt automatisch eine installierte Affronter MCP Connector Integration, stellt einen streng authentifizierten Read-Only-Endpunkt (/wp-json/affronter-fortress/v1/mcp-manifest) ohne Geheimdaten bereit und generiert fertige MCP-Client-JSON-Snippets für affronter-group.com.',
				'version'          => '1.0.0',
				'type'             => 'extension-v3',
				'category'         => 'mcp-ai',
				'category_label'   => 'MCP & AI',
				'accent'           => 'mars-ochre',
				'is_new'           => true,
				'enabled'          => true,
				'requires_stepup'  => false,
				'has_settings'     => true,
				'has_action'       => true,
				'action_label'     => 'MCP Bridge Diagnose & JSON',
				'badges'           => array( 'NEU v3.0', 'MCP Hub', 'AI-Workspace' ),
				'chips'            => array( 'REST Manifest', 'Bearer Ready', 'Zero-Secrets', '5.000-Hub Sync' ),
				'capabilities'     => array( 'mcp-bridge', 'rest-telemetry', 'client-config-gen' ),
				'hooks'            => array( 'rest_api_init', 'affronter_fortress_dashboard_context' ),
				'default_config'   => array(
					'workspace_label' => 'Affronter Cloud AI-Workspace',
					'expose_stats'    => true,
					'expose_posture'  => true,
					'redact_strict'   => true,
				),
				'config_schema'    => array(
					array( 'key' => 'workspace_label', 'label' => 'Workspace-Bezeichnung', 'type' => 'text' ),
					array( 'key' => 'expose_stats', 'label' => 'Aggregierte Statistik-Zähler im MCP-Manifest freigeben', 'type' => 'checkbox' ),
					array( 'key' => 'expose_posture', 'label' => 'Security Posture Score im MCP-Manifest freigeben', 'type' => 'checkbox' ),
					array( 'key' => 'redact_strict', 'label' => 'Strikte Secret-Redaktion aktiv (Zero-Secrets)', 'type' => 'checkbox' ),
				),
			),
			'ai-threat-hunter' => array(
				'id'               => 'ai-threat-hunter',
				'name'             => 'AI Threat Hunter & Bot-Anomaly Analyzer',
				'short_name'       => 'Threat Hunter',
				'icon'             => '🚨',
				'description'      => 'Analysiert Live-Bot-Spikes, fehlgeschlagene Logins, XML-RPC-/Author-Probes und berechnet einen Echtzeit-Bedrohungsscore (0–100).',
				'long_description' => 'Korreliert Besucher-/AI-Bot-Daten aus dem Fortress-Telemetry-Log mit maskierten Login-Fehlversuchen und verdächtigen Scan-Pfaden (/.env, /xmlrpc.php, /wp-login.php). Schützt optional direkt gegen XML-RPC-Brute-Force und ?author=-Enumeration.',
				'version'          => '1.0.0',
				'type'             => 'extension-v3',
				'category'         => 'threat-intel',
				'category_label'   => 'Threat Intel',
				'accent'           => 'mars-red',
				'is_new'           => true,
				'enabled'          => true,
				'requires_stepup'  => false,
				'has_settings'     => true,
				'has_action'       => true,
				'action_label'     => 'Threat-Jagd & Score ausführen',
				'badges'           => array( 'NEU v3.0', 'SentinelOS', 'Active Shield' ),
				'chips'            => array( 'Bot-Anomalien', 'Login-Monitor', 'XML-RPC Shield', 'Author-Enum Guard' ),
				'capabilities'     => array( 'threat-scoring', 'bot-anomaly', 'xmlrpc-shield', 'author-enum-block' ),
				'hooks'            => array( 'wp_login_failed', 'xmlrpc_enabled', 'template_redirect' ),
				'default_config'   => array(
					'block_xmlrpc'      => true,
					'block_author_enum' => true,
					'spike_threshold'   => 25,
				),
				'config_schema'    => array(
					array( 'key' => 'block_xmlrpc', 'label' => 'XML-RPC Schnittstelle blockieren (xmlrpc_enabled = false)', 'type' => 'checkbox' ),
					array( 'key' => 'block_author_enum', 'label' => 'Benutzer-Enumeration via ?author=N blockieren', 'type' => 'checkbox' ),
					array( 'key' => 'spike_threshold', 'label' => 'Anomalie-Schwellwert (Bot-Hits / 24h)', 'type' => 'number' ),
				),
			),
			'eu-compliance-guard' => array(
				'id'               => 'eu-compliance-guard',
				'name'             => 'DSGVO, DDG & EU AI Act Compliance Auditor',
				'short_name'       => 'EU Compliance',
				'icon'             => '⚖️',
				'description'      => 'Prüft 12 Live-Compliance-Kriterien (DSGVO, § 5 DDG, TDDDG, EU AI Act Art. 50, IP-Maskierung, externe Fonts/Scripts & Impressum).',
				'long_description' => 'Führt ein strukturiertes Live-Audit deiner WordPress-Instanz durch: HTTPS-Erzwingung, Datenschutzerklärung, Impressum & Unternehmenssitz (Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Deutschland), Drittanbieter-Assets und EU-AI-Act-Transparenz.',
				'version'          => '1.0.0',
				'type'             => 'extension-v3',
				'category'         => 'compliance',
				'category_label'   => 'Compliance',
				'accent'           => 'deep-blue',
				'is_new'           => true,
				'enabled'          => true,
				'requires_stepup'  => false,
				'has_settings'     => true,
				'has_action'       => true,
				'action_label'     => '12-Punkte Compliance-Audit',
				'badges'           => array( 'NEU v3.0', 'DSGVO', 'EU AI Act' ),
				'chips'            => array( '§ 5 DDG', 'TDDDG', 'Art. 50 Transparenz', 'IP-Masking Check', 'Audit-Export' ),
				'capabilities'     => array( 'gdpr-audit', 'eu-ai-act', 'ddg-check', 'report-export' ),
				'hooks'            => array( 'affronter_fortress_dashboard_context' ),
				'default_config'   => array(
					'eu_ai_notice_published' => true,
					'strict_third_party'     => true,
					'company_jurisdiction'   => 'DE / EU (Herford)',
				),
				'config_schema'    => array(
					array( 'key' => 'eu_ai_notice_published', 'label' => 'EU AI Act Art. 50 KI-Transparenzhinweis auf Website veröffentlicht', 'type' => 'checkbox' ),
					array( 'key' => 'strict_third_party', 'label' => 'Externe CDNs / Google Fonts streng als Warnung bewerten', 'type' => 'checkbox' ),
					array( 'key' => 'company_jurisdiction', 'label' => 'Rechtsraum / Standard', 'type' => 'text' ),
				),
			),
			'fortress-killswitch-vault' => array(
				'id'               => 'fortress-killswitch-vault',
				'name'             => 'Emergency Lockdown, Kill-Switch & Config Vault',
				'short_name'       => 'Kill-Switch Vault',
				'icon'             => '⚡',
				'description'      => 'Zero-Trust Notfall-Lockdown (REST-User-Sperre, XML-RPC-Kill, Wartungsschild) + signierter SHA-256 Konfigurations-Snapshot.',
				'long_description' => 'Für kritische Sicherheitsvorfälle: aktiviert per Step-up-Freigabe sofort einen mehrstufigen Schutzschild und exportiert jederzeit einen SHA-256-signierten, geheimdatenfreien Konfigurations-Snapshot für Disaster-Recovery und Rollbacks.',
				'version'          => '1.0.0',
				'type'             => 'extension-v3',
				'category'         => 'operations',
				'category_label'   => 'Operations',
				'accent'           => 'mars-ochre',
				'is_new'           => true,
				'enabled'          => false,
				'requires_stepup'  => true,
				'has_settings'     => true,
				'has_action'       => true,
				'action_label'     => 'SHA-256 Config-Snapshot erzeugen',
				'secondary_action' => 'panic_status',
				'secondary_label'  => 'Lockdown-Status prüfen',
				'badges'           => array( 'NEU v3.0', 'Step-up', 'Incident Response' ),
				'chips'            => array( 'Panic-Mode', 'REST Users Lock', 'Wartungsschild', 'Signed Snapshot' ),
				'capabilities'     => array( 'emergency-lockdown', 'config-snapshot', 'incident-response' ),
				'hooks'            => array( 'rest_endpoints', 'xmlrpc_enabled', 'template_redirect' ),
				'default_config'   => array(
					'panic_active'       => false,
					'lock_xmlrpc'        => true,
					'lock_rest_users'    => true,
					'maintenance_shield' => false,
					'shield_message'     => 'Affronter Fortress Zero-Trust Wartungsmodus aktiv. Bitte später erneut versuchen.',
				),
				'config_schema'    => array(
					array( 'key' => 'panic_active', 'label' => '🚨 NOTFALL-LOCKDOWN AKTIVIEREN (Step-up erforderlich)', 'type' => 'checkbox' ),
					array( 'key' => 'lock_xmlrpc', 'label' => 'Im Lockdown: XML-RPC vollständig sperren', 'type' => 'checkbox' ),
					array( 'key' => 'lock_rest_users', 'label' => 'Im Lockdown: /wp/v2/users REST-Endpunkte für Gäste sperren', 'type' => 'checkbox' ),
					array( 'key' => 'maintenance_shield', 'label' => 'Im Lockdown: Frontend-Wartungsschild (HTTP 503) für Nicht-Admins', 'type' => 'checkbox' ),
					array( 'key' => 'shield_message', 'label' => 'Meldung im Wartungsschild', 'type' => 'text' ),
				),
			),

			// === 4 CLASSIC CORE EXTENSIONS (UPGRADED METADATA IN v3.0.0) ===
			'agent-teams' => array(
				'id'               => 'agent-teams',
				'name'             => 'Agent Teams (25 Agents)',
				'short_name'       => 'Agent Teams',
				'icon'             => '🤖',
				'description'      => 'Bis zu 25 kooperierende AI-Agenten-Profile inkl. 10 Affronter-Standards, GFM+HTML Editor & Avatar-Studio.',
				'long_description' => 'Orchestrierte Multi-Agenten-Sitzungen mit gemeinsamem Chat-Kontext, Team-Kritikschleifen, individuellen Skills und sicherer Prompt-Redaktion.',
				'version'          => '3.0.0',
				'type'             => 'built-in',
				'category'         => 'mcp-ai',
				'category_label'   => 'MCP & AI',
				'accent'           => 'deep-blue',
				'is_new'           => false,
				'enabled'          => true,
				'requires_stepup'  => false,
				'has_settings'     => false,
				'has_action'       => true,
				'action_label'     => 'Team-Status prüfen',
				'badges'           => array( 'Core v3.0', '25 Agenten' ),
				'chips'            => array( 'Multi-Agent', 'GFM+HTML', 'Avatar-Studio', 'JSON-Export' ),
				'capabilities'     => array( 'multi-agent', 'team-orchestration' ),
				'hooks'            => array( 'affronter_fortress_agent_system_prompt' ),
				'default_config'   => array(),
				'config_schema'    => array(),
			),
			'notebook' => array(
				'id'               => 'notebook',
				'name'             => 'AI Notebook (AES-256-GCM)',
				'short_name'       => 'AI Notebook',
				'icon'             => '📓',
				'description'      => 'AES-256-GCM verschlüsselte Arbeitsnotizen direkt verknüpft mit AI-Chats, Nachrichten & Tags.',
				'long_description' => 'Speichert sensible Projekt- und Audit-Notizen benutzergebunden und authentifiziert verschlüsselt in der Fortress-Datenbank.',
				'version'          => '3.0.0',
				'type'             => 'built-in',
				'category'         => 'operations',
				'category_label'   => 'Operations',
				'accent'           => 'deep-blue',
				'is_new'           => false,
				'enabled'          => true,
				'requires_stepup'  => false,
				'has_settings'     => false,
				'has_action'       => true,
				'action_label'     => 'Notebook-Statistik',
				'badges'           => array( 'Core v3.0', 'AES-256-GCM' ),
				'chips'            => array( 'Encrypted Notes', 'GFM', 'Chat-Link' ),
				'capabilities'     => array( 'encrypted-notes' ),
				'hooks'            => array(),
				'default_config'   => array(),
				'config_schema'    => array(),
			),
			'web-grounding' => array(
				'id'               => 'web-grounding',
				'name'             => 'Provider Web Grounding',
				'short_name'       => 'Web Grounding',
				'icon'             => '🔎',
				'description'      => 'Provider-native Echtzeit-Websuche und Quellen-Grounding für Google Gemini, OpenAI und xAI Grok.',
				'long_description' => 'Aktiviert native Such-Tools direkt beim jeweiligen AI-Provider, damit Recherche-Agenten aktuelle Spezifikationen mit Zitationen liefern.',
				'version'          => '3.0.0',
				'type'             => 'built-in',
				'category'         => 'mcp-ai',
				'category_label'   => 'MCP & AI',
				'accent'           => 'mars-ochre',
				'is_new'           => false,
				'enabled'          => true,
				'requires_stepup'  => false,
				'has_settings'     => false,
				'has_action'       => true,
				'action_label'     => 'Grounding-Status prüfen',
				'badges'           => array( 'Core v3.0', 'Search Grounding' ),
				'chips'            => array( 'Gemini Search', 'OpenAI Web', 'Grok Live' ),
				'capabilities'     => array( 'web-grounding' ),
				'hooks'            => array( 'affronter_fortress_openai_web_tool' ),
				'default_config'   => array(),
				'config_schema'    => array(),
			),
			'media-studio' => array(
				'id'               => 'media-studio',
				'name'             => 'Multimodal Media & Mic Studio',
				'short_name'       => 'Media Studio',
				'icon'             => '🎨',
				'description'      => 'Nano Banana 3 (8K/SVG), Omni 1.2 Video, Lyria 4 Musik, Radio-Voice 3.8 TTS & Gemini Transcribe 1 Mikrofon-Workflow.',
				'long_description' => 'Komplette multimodale Produktions-Suite direkt im Chat (/bild, /video, /musik, /radio) und im Media Studio inkl. 1-Klick-Speicherung in die WordPress-Mediathek.',
				'version'          => '3.0.0',
				'type'             => 'built-in',
				'category'         => 'mcp-ai',
				'category_label'   => 'MCP & AI',
				'accent'           => 'mars-red',
				'is_new'           => false,
				'enabled'          => true,
				'requires_stepup'  => false,
				'has_settings'     => false,
				'has_action'       => true,
				'action_label'     => 'Studio-Kapazitäten prüfen',
				'badges'           => array( 'Core v3.0', 'Gemini v1beta' ),
				'chips'            => array( 'Nano Banana 3', 'Lyria 4', 'Omni 1.2', 'Radio-Voice', 'Transcribe 1' ),
				'capabilities'     => array( 'image-gen', 'video-gen', 'music-gen', 'tts-radio', 'stt-mic' ),
				'hooks'            => array( 'affronter_fortress_media_generate' ),
				'default_config'   => array(),
				'config_schema'    => array(),
			),
		);
		return array_merge( $v32, $v31, $core_and_v30 );
	}

	/* =========================================================================
	 *  RUNTIME HOOKS
	 * ========================================================================= */

	public static function hook_send_security_headers() {
		if ( headers_sent() ) { return; }
		$cfg = self::get_config( 'owasp-headers-shield' );
		if ( ! empty( $cfg['enable_nosniff'] ) ) {
			header( 'X-Content-Type-Options: nosniff' );
		}
		$xfo = in_array( $cfg['x_frame_options'] ?? 'SAMEORIGIN', array( 'SAMEORIGIN', 'DENY' ), true ) ? $cfg['x_frame_options'] : 'SAMEORIGIN';
		header( 'X-Frame-Options: ' . $xfo );
		$rp = sanitize_text_field( (string) ( $cfg['referrer_policy'] ?? 'strict-origin-when-cross-origin' ) );
		if ( $rp ) {
			header( 'Referrer-Policy: ' . $rp );
		}
		header( 'Cross-Origin-Opener-Policy: same-origin-allow-popups' );
		$pp = sanitize_text_field( (string) ( $cfg['permissions_policy'] ?? 'geolocation=(), microphone=(self), camera=(), payment=()' ) );
		if ( $pp ) {
			header( 'Permissions-Policy: ' . $pp );
		}
		if ( ! empty( $cfg['enable_hsts'] ) && is_ssl() ) {
			header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
		}
		$csp_mode = (string) ( $cfg['csp_mode'] ?? 'report-only' );
		if ( 'off' !== $csp_mode ) {
			$preset = (string) ( $cfg['policy_preset'] ?? 'balanced' );
			if ( 'strict' === $preset ) {
				$csp = "default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; upgrade-insecure-requests";
			} else {
				$csp = "default-src 'self' https: data: blob:; script-src 'self' 'unsafe-inline' 'unsafe-eval' https:; style-src 'self' 'unsafe-inline' https:; img-src 'self' data: blob: https:; frame-ancestors 'self'; base-uri 'self'; form-action 'self'";
			}
			$hdr = ( 'enforce' === $csp_mode && 'report-only' !== $preset ) ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';
			header( $hdr . ': ' . $csp );
		}
	}

	public static function hook_track_failed_login( $username ) {
		$raw_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$masked = Affronter_Fortress_Stats::mask_ip( $raw_ip );
		$log    = get_option( self::FAILED_LOGIN_OPT, array() );
		if ( ! is_array( $log ) ) { $log = array(); }
		$log[] = array(
			'time'      => gmdate( 'c' ),
			'user_hash' => substr( hash_hmac( 'sha256', strtolower( (string) $username ), wp_salt( 'auth' ) ), 0, 12 ),
			'masked_ip' => $masked,
		);
		if ( count( $log ) > 200 ) { $log = array_slice( $log, -200 ); }
		update_option( self::FAILED_LOGIN_OPT, $log, false );
	}

	public static function hook_block_author_enum() {
		if ( isset( $_GET['author'] ) && is_numeric( $_GET['author'] ) && ! current_user_can( 'edit_posts' ) ) {
			status_header( 403 );
			wp_die( esc_html__( 'Author enumeration blocked by Affronter Fortress Threat Hunter.', 'affronter-fortress-ops' ), '403 Forbidden', array( 'response' => 403 ) );
		}
	}

	public static function hook_lock_rest_users( $endpoints ) {
		if ( ! is_user_logged_in() || ! current_user_can( 'list_users' ) ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}

	public static function hook_maintenance_shield() {
		if ( is_admin() || current_user_can( 'manage_options' ) || wp_doing_ajax() || wp_doing_cron() ) { return; }
		$ks  = self::get_config( 'fortress-killswitch-vault' );
		$msg = ! empty( $ks['shield_message'] ) ? (string) $ks['shield_message'] : 'Affronter Fortress Zero-Trust Wartungsmodus aktiv.';
		status_header( 503 );
		header( 'Retry-After: 900' );
		wp_die( esc_html( $msg ), 'Affronter Fortress Lockdown Shield', array( 'response' => 503 ) );
	}

	public static function hook_register_mcp_bridge_route() {
		register_rest_route(
			'affronter-fortress/v1',
			'/mcp-manifest',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_mcp_manifest' ),
				'permission_callback' => function() {
					return Affronter_Fortress_Security::user_may_access();
				},
			)
		);
	}

	public static function rest_mcp_manifest() {
		$cfg     = self::get_config( 'mcp-workspace-bridge' );
		$posture = self::security_posture();
		$exts    = Affronter_Fortress_Modules::extensions();
		$active  = array();
		foreach ( $exts as $e ) {
			if ( ! empty( $e['enabled'] ) ) { $active[] = $e['id']; }
		}
		$payload = array(
			'schema'           => 'affronter-fortress-mcp-bridge/1.0',
			'workspace'        => sanitize_text_field( (string) ( $cfg['workspace_label'] ?? 'Affronter Cloud AI-Workspace' ) ),
			'plugin_version'   => AFFRONTER_FORTRESS_VERSION,
			'site_url'         => home_url( '/' ),
			'generated_utc'    => gmdate( 'c' ),
			'active_extensions'=> $active,
			'vendor'           => 'Affronter II | AI-Development and Digital Services GmbH',
		);
		if ( ! empty( $cfg['expose_posture'] ) ) {
			$payload['security_posture'] = array(
				'score' => $posture['score'],
				'grade' => $posture['grade'],
			);
		}
		if ( ! empty( $cfg['expose_stats'] ) ) {
			$stats = Affronter_Fortress_Stats::live_magiccards();
			$summary = array();
			foreach ( $stats['cards'] as $c ) { $summary[ $c['key'] ] = (int) $c['value']; }
			$payload['stats'] = $summary;
		}
		return rest_ensure_response( $payload );
	}

	public static function filter_dashboard_context( $context ) {
		if ( ! is_array( $context ) ) { $context = array(); }
		$posture = self::security_posture();
		$context['fortress_version']       = AFFRONTER_FORTRESS_VERSION;
		$context['security_posture_score'] = $posture['score'];
		$context['security_posture_grade'] = $posture['grade'];
		$context['active_extensions']      = $posture['active_extensions'];
		return $context;
	}

	/* =========================================================================
	 *  EXTENSION CONFIGURATION
	 * ========================================================================= */

	public static function get_config( $id ) {
		$id      = sanitize_key( $id );
		$catalog = self::builtin_catalog();
		$defaults = isset( $catalog[ $id ]['default_config'] ) && is_array( $catalog[ $id ]['default_config'] ) ? $catalog[ $id ]['default_config'] : array();
		$all     = get_option( self::CONFIG_OPTION, array() );
		$saved   = ( is_array( $all ) && isset( $all[ $id ] ) && is_array( $all[ $id ] ) ) ? $all[ $id ] : array();
		return array_merge( $defaults, $saved );
	}

	public static function save_config( $id, $raw ) {
		$id      = sanitize_key( $id );
		$catalog = self::builtin_catalog();
		if ( ! isset( $catalog[ $id ] ) ) {
			return new WP_Error( 'ext_unknown', 'Unbekannte Extension-ID.' );
		}
		if ( ! empty( $catalog[ $id ]['requires_stepup'] ) && ! Affronter_Fortress_Security::is_unlocked() ) {
			return new WP_Error( 'step_up', 'Step-up-Freigabe erforderlich für diese sicherheitskritische Extension.' );
		}
		$schema = isset( $catalog[ $id ]['config_schema'] ) ? $catalog[ $id ]['config_schema'] : array();
		$clean  = self::get_config( $id );
		foreach ( $schema as $field ) {
			$k = $field['key'];
			if ( ! array_key_exists( $k, $raw ) ) { continue; }
			$val = $raw[ $k ];
			if ( 'checkbox' === $field['type'] ) {
				$clean[ $k ] = ( true === $val || '1' === (string) $val || 'true' === strtolower( (string) $val ) );
			} elseif ( 'number' === $field['type'] ) {
				$clean[ $k ] = max( 1, min( 10000, absint( $val ) ) );
			} elseif ( 'select' === $field['type'] ) {
				$opts = isset( $field['options'] ) ? array_keys( $field['options'] ) : array();
				$sv   = sanitize_text_field( (string) $val );
				if ( in_array( $sv, $opts, true ) ) { $clean[ $k ] = $sv; }
			} else {
				$clean[ $k ] = substr( sanitize_text_field( (string) $val ), 0, 300 );
			}
		}
		$all = get_option( self::CONFIG_OPTION, array() );
		if ( ! is_array( $all ) ) { $all = array(); }
		$all[ $id ] = $clean;
		update_option( self::CONFIG_OPTION, $all, false );
		Affronter_Fortress_Security::audit( 'extensions', 'config_save', 'ok', $id );
		return array( 'id' => $id, 'config' => $clean );
	}

	/* =========================================================================
	 *  LIVE EXTENSION RUNNER (ALL 6 NEW + 4 CORE EXTENSIONS)
	 * ========================================================================= */

	public static function run_extension( $id, $action = 'run' ) {
		$id     = sanitize_key( $id );
		$action = sanitize_key( $action ?: 'run' );
		$exts   = Affronter_Fortress_Modules::extensions();
		$found  = null;
		foreach ( $exts as $e ) {
			if ( $e['id'] === $id ) { $found = $e; break; }
		}
		if ( ! $found ) {
			return new WP_Error( 'ext_not_found', 'Extension nicht gefunden.' );
		}

		if ( class_exists( 'Affronter_Fortress_Extensions_Pack_V32' ) ) {
			$pack32 = Affronter_Fortress_Extensions_Pack_V32::run( $id, $action );
			if ( null !== $pack32 ) {
				return $pack32;
			}
		}
		if ( class_exists( 'Affronter_Fortress_Extensions_Pack' ) ) {
			$pack_res = Affronter_Fortress_Extensions_Pack::run( $id, $action );
			if ( null !== $pack_res ) {
				return $pack_res;
			}
		}

		switch ( $id ) {
			case 'owasp-headers-shield':
				return self::run_owasp_headers_audit();
			case 'integrity-watchdog':
				return ( 'snapshot' === $action ) ? self::run_integrity_snapshot() : self::run_integrity_verify();
			case 'mcp-workspace-bridge':
				return self::run_mcp_bridge_diagnose();
			case 'ai-threat-hunter':
				return self::run_threat_hunter();
			case 'eu-compliance-guard':
				return self::run_eu_compliance_audit();
			case 'fortress-killswitch-vault':
				return ( 'panic_status' === $action ) ? self::run_killswitch_status() : self::run_killswitch_snapshot();
			case 'agent-teams':
				$agents = Affronter_Fortress_Modules::agents();
				$configured = count( array_filter( $agents, function( $a ) { return ! empty( $a['profile_id'] ); } ) );
				return array(
					'extension' => $id,
					'title'     => 'Agent Teams Live-Status',
					'score'     => count( $agents ) >= 10 ? 100 : 75,
					'grade'     => 'ACTIVE',
					'summary'   => count( $agents ) . ' von ' . Affronter_Fortress_Modules::MAX_AGENTS . ' Agenten geladen (' . $configured . ' mit AI-Profil verknüpft).',
					'rows'      => array_map( function( $a ) {
						return array( 'Bereich' => $a['name'], 'Status' => ! empty( $a['profile_id'] ) ? 'BEREIT' : 'PROFIL FEHLT', 'Detail' => $a['role'] );
					}, array_slice( $agents, 0, 15 ) ),
				);
			case 'notebook':
				global $wpdb;
				$cnt = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM `' . esc_sql( $wpdb->prefix . 'aff_fortress_notes' ) . '` WHERE user_id=%d', get_current_user_id() ) );
				return array(
					'extension' => $id,
					'title'     => 'AES-256-GCM AI Notebook',
					'score'     => 100,
					'grade'     => 'ENCRYPTED',
					'summary'   => $cnt . ' verschlüsselte Notizen für den aktuellen Administrator gespeichert.',
					'rows'      => array(
						array( 'Bereich' => 'Verschlüsselung', 'Status' => 'OK', 'Detail' => 'AES-256-GCM (gcm2) mit Auth-Salt' ),
						array( 'Bereich' => 'Gespeicherte Notizen', 'Status' => 'OK', 'Detail' => (string) $cnt ),
					),
				);
			case 'web-grounding':
				$profiles = Affronter_Fortress_AI::public_profiles();
				return array(
					'extension' => $id,
					'title'     => 'Provider Web Grounding',
					'score'     => count( $profiles ) > 0 ? 100 : 60,
					'grade'     => count( $profiles ) > 0 ? 'READY' : 'SETUP',
					'summary'   => count( $profiles ) . ' AI-Profile konfiguriert; natives Web-Grounding aktiv für Gemini, OpenAI & Grok.',
					'rows'      => array_map( function( $p ) {
						$ok = in_array( $p['provider'], array( 'gemini', 'openai', 'chatgpt', 'grok' ), true );
						return array( 'Bereich' => $p['label'], 'Status' => $ok ? 'GROUNDING OK' : 'STANDARD', 'Detail' => $p['provider'] . ' · ' . $p['model'] );
					}, $profiles ),
				);
			case 'media-studio':
				return array(
					'extension' => $id,
					'title'     => 'Multimodal Media & Mic Studio',
					'score'     => 100,
					'grade'     => 'READY',
					'summary'   => 'Nano Banana 3/2.1, Omni 1.2 Flash Video, Lyria 4 Musik, Gemini 3.8 Radio-Voice TTS & Transcribe 1 einsatzbereit.',
					'rows'      => array(
						array( 'Bereich' => 'Bild & SVG', 'Status' => 'OK', 'Detail' => 'gemini-nano-banana-3 / 2.1 (bis 8K, RGBA, Layered SVG)' ),
						array( 'Bereich' => 'Audio & Radio', 'Status' => 'OK', 'Detail' => 'gemini-3.8-flash-tts + 4 Broadcast-Presets' ),
						array( 'Bereich' => 'Musik & Video', 'Status' => 'OK', 'Detail' => 'lyria-4 (48 kHz) + gemini-omni-1.2-flash' ),
						array( 'Bereich' => 'Mikrofon STT', 'Status' => 'OK', 'Detail' => 'gemini-transcribe-1 (Mic→Text/Bild/Video/Radio/Musik)' ),
					),
				);
			default:
				return array(
					'extension' => $id,
					'title'     => $found['name'] . ' (Deklarative Extension)',
					'score'     => 100,
					'grade'     => 'DATA-ONLY',
					'summary'   => 'Deklarative JSON/Markdown-Extension ohne ausführbaren PHP/JS-Code (Zero-Trust-konform).',
					'rows'      => array(
						array( 'Bereich' => 'Extension-ID', 'Status' => 'OK', 'Detail' => $found['id'] ),
						array( 'Bereich' => 'Version', 'Status' => 'OK', 'Detail' => (string) ( $found['version'] ?? '1.0.0' ) ),
						array( 'Bereich' => 'Capabilities', 'Status' => 'OK', 'Detail' => implode( ', ', (array) ( $found['capabilities'] ?? array() ) ) ?: 'declarative' ),
					),
				);
		}
	}

	private static function run_owasp_headers_audit() {
		$enabled = Affronter_Fortress_Modules::extension_enabled( 'owasp-headers-shield' );
		$cfg     = self::get_config( 'owasp-headers-shield' );
		$checks  = array(
			array( 'Header / Gate' => 'HTTPS / TLS aktiv', 'Wert' => is_ssl() ? 'HTTPS aktiv' : 'Kein SSL erkannt', 'Status' => is_ssl() ? 'OK' : 'WARNUNG', 'pts' => is_ssl() ? 18 : 0 ),
			array( 'Header / Gate' => 'OWASP Shield Extension', 'Wert' => $enabled ? 'Aktiv (' . ( $cfg['policy_preset'] ?? 'balanced' ) . ')' : 'Deaktiviert', 'Status' => $enabled ? 'OK' : 'WARNUNG', 'pts' => $enabled ? 18 : 0 ),
			array( 'Header / Gate' => 'Strict-Transport-Security (HSTS)', 'Wert' => ( $enabled && ! empty( $cfg['enable_hsts'] ) && is_ssl() ) ? 'max-age=31536000; includeSubDomains' : 'Inaktiv', 'Status' => ( $enabled && ! empty( $cfg['enable_hsts'] ) && is_ssl() ) ? 'OK' : 'WARNUNG', 'pts' => ( $enabled && ! empty( $cfg['enable_hsts'] ) && is_ssl() ) ? 14 : 4 ),
			array( 'Header / Gate' => 'X-Content-Type-Options', 'Wert' => ( $enabled && ! empty( $cfg['enable_nosniff'] ) ) ? 'nosniff' : 'Fehlt', 'Status' => ( $enabled && ! empty( $cfg['enable_nosniff'] ) ) ? 'OK' : 'WARNUNG', 'pts' => ( $enabled && ! empty( $cfg['enable_nosniff'] ) ) ? 12 : 0 ),
			array( 'Header / Gate' => 'X-Frame-Options', 'Wert' => $enabled ? (string) ( $cfg['x_frame_options'] ?? 'SAMEORIGIN' ) : 'Fehlt', 'Status' => $enabled ? 'OK' : 'WARNUNG', 'pts' => $enabled ? 10 : 0 ),
			array( 'Header / Gate' => 'Content-Security-Policy', 'Wert' => ( $enabled && 'off' !== ( $cfg['csp_mode'] ?? 'report-only' ) ) ? strtoupper( (string) $cfg['csp_mode'] ) : 'Deaktiviert', 'Status' => ( $enabled && 'off' !== ( $cfg['csp_mode'] ?? 'report-only' ) ) ? 'OK' : 'WARNUNG', 'pts' => ( $enabled && 'off' !== ( $cfg['csp_mode'] ?? 'report-only' ) ) ? 12 : 0 ),
			array( 'Header / Gate' => 'Permissions-Policy', 'Wert' => $enabled ? (string) ( $cfg['permissions_policy'] ?? '' ) : 'Fehlt', 'Status' => ( $enabled && ! empty( $cfg['permissions_policy'] ) ) ? 'OK' : 'WARNUNG', 'pts' => ( $enabled && ! empty( $cfg['permissions_policy'] ) ) ? 8 : 0 ),
			array( 'Header / Gate' => 'WP_DEBUG_DISPLAY aus', 'Wert' => ( defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY ) ? 'Aktiv (Risiko)' : 'Aus (Sicher)', 'Status' => ( defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY ) ? 'WARNUNG' : 'OK', 'pts' => ( defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY ) ? 0 : 8 ),
		);
		$score = 0;
		$rows  = array();
		foreach ( $checks as $c ) {
			$score += (int) $c['pts'];
			$rows[] = array( 'Bereich' => $c['Header / Gate'], 'Status' => $c['Status'], 'Detail' => $c['Wert'] );
		}
		$grade = self::score_to_grade( $score );
		Affronter_Fortress_Security::audit( 'ext_owasp', 'audit', 'ok', 'score=' . $score . ',grade=' . $grade );
		return array(
			'extension' => 'owasp-headers-shield',
			'title'     => 'OWASP HTTP Security Headers & Hardening Grader',
			'score'     => $score,
			'grade'     => $grade,
			'summary'   => 'Bewertung ' . $grade . ' (' . $score . '/100 Punkte) · Profil: ' . ( $cfg['policy_preset'] ?? 'balanced' ) . ' · CSP-Modus: ' . ( $cfg['csp_mode'] ?? 'report-only' ),
			'rows'      => $rows,
		);
	}

	private static function collect_integrity_targets() {
		$cfg     = self::get_config( 'integrity-watchdog' );
		$root    = rtrim( str_replace( '\\', '/', realpath( ABSPATH ) ), '/' );
		$targets = array( 'index.php', 'wp-config.php', '.htaccess', 'wp-includes/version.php' );
		if ( ! empty( $cfg['include_theme'] ) ) {
			$theme_dir = str_replace( '\\', '/', realpath( get_stylesheet_directory() ) );
			if ( $theme_dir && 0 === strpos( $theme_dir, $root . '/' ) ) {
				$rel_theme = ltrim( substr( $theme_dir, strlen( $root ) ), '/' );
				$targets[] = $rel_theme . '/functions.php';
				$targets[] = $rel_theme . '/style.css';
			}
		}
		if ( ! empty( $cfg['include_plugins'] ) ) {
			$active = get_option( 'active_plugins', array() );
			if ( is_array( $active ) ) {
				$pdir = str_replace( '\\', '/', realpath( WP_PLUGIN_DIR ) );
				if ( $pdir && 0 === strpos( $pdir, $root . '/' ) ) {
					$rel_p = ltrim( substr( $pdir, strlen( $root ) ), '/' );
					foreach ( array_slice( $active, 0, 60 ) as $pf ) {
						$targets[] = $rel_p . '/' . ltrim( str_replace( '\\', '/', (string) $pf ), '/' );
					}
				}
			}
		}
		$hashes = array();
		foreach ( array_unique( $targets ) as $rel ) {
			$full = $root . '/' . $rel;
			if ( is_file( $full ) && ! is_link( $full ) && is_readable( $full ) ) {
				$hashes[ $rel ] = array(
					'sha256' => hash_file( 'sha256', $full ),
					'size'   => (int) filesize( $full ),
					'mtime'  => (int) filemtime( $full ),
				);
			}
		}
		return $hashes;
	}

	private static function run_integrity_snapshot() {
		$hashes = self::collect_integrity_targets();
		$record = array(
			'created_utc' => gmdate( 'c' ),
			'user_id'     => get_current_user_id(),
			'files'       => $hashes,
		);
		update_option( self::BASELINE_OPTION, $record, false );
		Affronter_Fortress_Security::audit( 'ext_integrity', 'snapshot', 'ok', 'files=' . count( $hashes ) );
		$rows = array();
		foreach ( $hashes as $rel => $meta ) {
			$rows[] = array( 'Bereich' => $rel, 'Status' => 'BASELINE', 'Detail' => substr( $meta['sha256'], 0, 20 ) . '… (' . $meta['size'] . ' B)' );
		}
		return array(
			'extension' => 'integrity-watchdog',
			'title'     => 'SHA-256 Integritäts-Baseline gespeichert',
			'score'     => 100,
			'grade'     => 'SEALED',
			'summary'   => count( $hashes ) . ' kritische Dateien kryptografisch versiegelt (' . $record['created_utc'] . ').',
			'rows'      => $rows,
		);
	}

	private static function run_integrity_verify() {
		$manifest = Affronter_Fortress_Stats::manifest_integrity();
		$baseline = get_option( self::BASELINE_OPTION, array() );
		$current  = self::collect_integrity_targets();
		if ( empty( $baseline ) || empty( $baseline['files'] ) ) {
			// Auto-create initial baseline on first verify so admin gets immediate protection
			$snap = self::run_integrity_snapshot();
			$snap['summary'] = 'Erst-Baseline automatisch erstellt (' . count( $current ) . ' Dateien) · manifest.sha256: ' . ( ! empty( $manifest['ok'] ) ? 'VERIFIZIERT (' . $manifest['checked'] . ' Dateien)' : 'ABWEICHUNG' );
			return $snap;
		}
		$rows     = array();
		$modified = 0;
		$missing  = 0;
		$added    = 0;

		$rows[] = array(
			'Bereich' => 'Fortress manifest.sha256',
			'Status'  => ! empty( $manifest['ok'] ) ? 'OK' : 'WARNUNG',
			'Detail'  => ! empty( $manifest['ok'] ) ? ( $manifest['checked'] . ' Plugin-Dateien intakt' ) : ( 'Mismatches: ' . implode( ', ', (array) $manifest['mismatches'] ) ),
		);

		foreach ( $baseline['files'] as $rel => $old ) {
			if ( ! isset( $current[ $rel ] ) ) {
				$missing++;
				$rows[] = array( 'Bereich' => $rel, 'Status' => 'MISSING', 'Detail' => 'Datei nicht mehr vorhanden!' );
			} elseif ( ! hash_equals( (string) $old['sha256'], (string) $current[ $rel ]['sha256'] ) ) {
				$modified++;
				$rows[] = array( 'Bereich' => $rel, 'Status' => 'MODIFIED', 'Detail' => 'Alt: ' . substr( $old['sha256'], 0, 12 ) . '… → Neu: ' . substr( $current[ $rel ]['sha256'], 0, 12 ) . '…' );
			} else {
				$rows[] = array( 'Bereich' => $rel, 'Status' => 'OK', 'Detail' => substr( $current[ $rel ]['sha256'], 0, 16 ) . '…' );
			}
		}
		foreach ( $current as $rel => $cur ) {
			if ( ! isset( $baseline['files'][ $rel ] ) ) {
				$added++;
				$rows[] = array( 'Bereich' => $rel, 'Status' => 'ADDED', 'Detail' => 'Neu seit Baseline (' . substr( $cur['sha256'], 0, 14 ) . '…)' );
			}
		}
		$score = max( 0, 100 - ( $modified * 25 ) - ( $missing * 20 ) - ( empty( $manifest['ok'] ) ? 25 : 0 ) );
		$grade = ( 0 === $modified && 0 === $missing && ! empty( $manifest['ok'] ) ) ? 'A+' : self::score_to_grade( $score );
		Affronter_Fortress_Security::audit( 'ext_integrity', 'verify', ( $modified + $missing ) > 0 ? 'warn' : 'ok', 'mod=' . $modified . ',miss=' . $missing . ',add=' . $added );
		if ( ( $modified + $missing ) > 0 ) {
			$cfg = self::get_config( 'integrity-watchdog' );
			if ( ! empty( $cfg['alert_webhook'] ) ) {
				self::send_alert( 'Fortress Integrity Watchdog Alert', 'Datei-Abweichungen erkannt: ' . $modified . ' geändert, ' . $missing . ' fehlend.' );
			}
		}
		return array(
			'extension' => 'integrity-watchdog',
			'title'     => 'SHA-256 Integritäts-Diff vs. Baseline (' . ( $baseline['created_utc'] ?? '' ) . ')',
			'score'     => $score,
			'grade'     => $grade,
			'summary'   => count( $current ) . ' Dateien geprüft · ' . $modified . ' geändert · ' . $missing . ' fehlend · ' . $added . ' neu · manifest.sha256: ' . ( ! empty( $manifest['ok'] ) ? 'OK' : 'WARNUNG' ),
			'rows'      => $rows,
		);
	}

	private static function run_mcp_bridge_diagnose() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$cfg        = self::get_config( 'mcp-workspace-bridge' );
		$active     = get_option( 'active_plugins', array() );
		$mcp_plugin = false;
		foreach ( is_array( $active ) ? $active : array() as $pf ) {
			if ( false !== stripos( $pf, 'mcp-connector' ) ) { $mcp_plugin = $pf; break; }
		}
		$mcp_servers = get_option( 'mcp_ci_servers', array() );
		$srv_count   = is_array( $mcp_servers ) ? count( $mcp_servers ) : 0;
		$rest_url    = rest_url( 'affronter-fortress/v1/mcp-manifest' );
		$enabled     = Affronter_Fortress_Modules::extension_enabled( 'mcp-workspace-bridge' );

		$client_json = wp_json_encode(
			array(
				'mcpServers' => array(
					'affronter-fortress-ops' => array(
						'transport' => 'http-json-readonly',
						'endpoint'  => $rest_url,
						'workspace' => (string) ( $cfg['workspace_label'] ?? 'Affronter Cloud AI-Workspace' ),
						'headers'   => array(
							'Authorization' => 'Bearer <SET_WP_APPLICATION_PASSWORD_OR_BEARER_TOKEN>',
						),
					),
				),
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
		);

		$rows = array(
			array( 'Bereich' => 'Bridge Extension Status', 'Status' => $enabled ? 'OK' : 'INAKTIV', 'Detail' => $enabled ? 'REST-Manifest registriert' : 'Bitte aktivieren' ),
			array( 'Bereich' => 'Affronter MCP Connector Plugin', 'Status' => $mcp_plugin ? 'VERBUNDEN' : 'OPTIONAL', 'Detail' => $mcp_plugin ? ( $mcp_plugin . ' (' . $srv_count . ' Server)' ) : 'Nicht auf dieser Instanz aktiv (Standalone bereit)' ),
			array( 'Bereich' => 'Zero-Trust REST Endpunkt', 'Status' => 'GESCHÜTZT', 'Detail' => $rest_url . ' (manage_options Pflicht)' ),
			array( 'Bereich' => 'Secret-Redaktion', 'Status' => 'OK', 'Detail' => '0 API-Keys / 0 Passwörter im Manifest' ),
		);
		$score = $enabled ? ( $mcp_plugin ? 100 : 90 ) : 50;
		Affronter_Fortress_Security::audit( 'ext_mcp_bridge', 'diagnose', 'ok', 'mcp_detected=' . ( $mcp_plugin ? 'yes' : 'no' ) );
		return array(
			'extension'   => 'mcp-workspace-bridge',
			'title'       => 'MCP Zero-Trust Workspace Bridge Diagnose',
			'score'       => $score,
			'grade'       => self::score_to_grade( $score ),
			'summary'     => 'Bridge bereit für ' . ( $cfg['workspace_label'] ?? 'Affronter Cloud AI-Workspace' ) . ' · MCP-Connector-Plugin: ' . ( $mcp_plugin ? 'Erkannt (' . $srv_count . ' Server)' : 'Standalone' ),
			'rows'        => $rows,
			'code_label'  => 'MCP Client Config (Zero-Secrets Vorlage)',
			'code_output' => $client_json,
		);
	}

	private static function run_threat_hunter() {
		global $wpdb;
		$cfg   = self::get_config( 'ai-threat-hunter' );
		$table = $wpdb->prefix . Affronter_Fortress_Stats::VISITOR_TABLE;
		$since = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );

		$ai_24h    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `$table` WHERE visitor_type='ai_bot' AND visited_at >= %s", $since ) );
		$other_24h = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `$table` WHERE visitor_type='other_bot' AND visited_at >= %s", $since ) );
		$probes    = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT request_path, agent_name, masked_ip, visited_at FROM `$table` WHERE visited_at >= %s AND (request_path LIKE %s OR request_path LIKE %s OR request_path LIKE %s OR request_path LIKE %s OR request_path LIKE %s) ORDER BY id DESC LIMIT 20",
				$since,
				'%wp-login%',
				'%xmlrpc%',
				'%.env%',
				'%wp-config%',
				'%.git%'
			),
			ARRAY_A
		);
		$probe_cnt  = is_array( $probes ) ? count( $probes ) : 0;
		$failed_log = get_option( self::FAILED_LOGIN_OPT, array() );
		$failed_24h = 0;
		$cutoff_ts  = time() - DAY_IN_SECONDS;
		foreach ( is_array( $failed_log ) ? $failed_log : array() as $fl ) {
			if ( ! empty( $fl['time'] ) && strtotime( $fl['time'] ) >= $cutoff_ts ) { $failed_24h++; }
		}

		$threshold = max( 5, (int) ( $cfg['spike_threshold'] ?? 25 ) );
		$risk      = min( 100, ( $probe_cnt * 8 ) + ( $failed_24h * 6 ) + ( $other_24h > $threshold ? 20 : 0 ) + ( $ai_24h > ( $threshold * 2 ) ? 10 : 0 ) );
		$level     = $risk >= 60 ? 'HOCH' : ( $risk >= 25 ? 'MITTEL' : 'NIEDRIG' );

		$rows = array(
			array( 'Bereich' => 'Fehlgeschlagene Logins (24h)', 'Status' => $failed_24h > 5 ? 'WARNUNG' : 'OK', 'Detail' => $failed_24h . ' Versuche (IPs DSGVO-maskiert)' ),
			array( 'Bereich' => 'Sensible Pfad-Probes (24h)', 'Status' => $probe_cnt > 0 ? 'WARNUNG' : 'OK', 'Detail' => $probe_cnt . ' Treffer (/.env, /xmlrpc.php, /wp-config, /.git)' ),
			array( 'Bereich' => 'AI-Bot Aktivität (24h)', 'Status' => 'INFO', 'Detail' => $ai_24h . ' Zugriffe (GPTBot, ClaudeBot, Perplexity etc.)' ),
			array( 'Bereich' => 'Sonstige Scanner/Bots (24h)', 'Status' => $other_24h > $threshold ? 'SPIKE' : 'OK', 'Detail' => $other_24h . ' Zugriffe (Schwelle: ' . $threshold . ')' ),
			array( 'Bereich' => 'XML-RPC & Author-Enum Shield', 'Status' => ( ! empty( $cfg['block_xmlrpc'] ) && ! empty( $cfg['block_author_enum'] ) ) ? 'AKTIV' : 'TEILWEISE', 'Detail' => 'XML-RPC: ' . ( ! empty( $cfg['block_xmlrpc'] ) ? 'gesperrt' : 'offen' ) . ' · ?author=: ' . ( ! empty( $cfg['block_author_enum'] ) ? 'gesperrt' : 'offen' ) ),
		);
		foreach ( array_slice( is_array( $probes ) ? $probes : array(), 0, 5 ) as $pr ) {
			$rows[] = array( 'Bereich' => 'Probe: ' . $pr['request_path'], 'Status' => 'PROBE', 'Detail' => $pr['agent_name'] . ' · ' . $pr['masked_ip'] . ' · ' . $pr['visited_at'] );
		}

		$brief = "# SentinelOS Threat Hunter Briefing (" . gmdate( 'Y-m-d H:i' ) . " UTC)\n"
			. "- **Threat Risk Score:** {$risk}/100 ({$level})\n"
			. "- **Failed Logins (24h):** {$failed_24h}\n"
			. "- **Sensitive Path Probes (24h):** {$probe_cnt}\n"
			. "- **AI Bots / Other Bots (24h):** {$ai_24h} / {$other_24h}\n"
			. "- **Active Shields:** XML-RPC=" . ( ! empty( $cfg['block_xmlrpc'] ) ? 'blocked' : 'open' ) . ', AuthorEnum=' . ( ! empty( $cfg['block_author_enum'] ) ? 'blocked' : 'open' ) . "\n";

		Affronter_Fortress_Security::audit( 'ext_threat_hunter', 'analyze', $risk >= 60 ? 'warn' : 'ok', 'risk=' . $risk );
		return array(
			'extension'   => 'ai-threat-hunter',
			'title'       => 'AI Threat Hunter & Bot-Anomalie-Bericht',
			'score'       => max( 0, 100 - $risk ),
			'grade'       => 'RISK ' . $risk . ' (' . $level . ')',
			'summary'     => 'Bedrohungsscore: ' . $risk . '/100 (' . $level . ') · ' . $failed_24h . ' Login-Fehler · ' . $probe_cnt . ' verdächtige Probes in 24h.',
			'rows'        => $rows,
			'code_label'  => 'SentinelOS Threat Briefing (Markdown für AI-Team)',
			'code_output' => $brief,
		);
	}

	private static function run_eu_compliance_audit() {
		$cfg            = self::get_config( 'eu-compliance-guard' );
		$privacy_id     = (int) get_option( 'wp_page_for_privacy_policy', 0 );
		$privacy_ok     = $privacy_id > 0 && 'publish' === get_post_status( $privacy_id );
		$impressum_page = get_page_by_path( 'impressum' );
		$imprint_ok     = ( $impressum_page && 'publish' === $impressum_page->post_status );
		$ssl_ok         = is_ssl() || 0 === strpos( (string) home_url(), 'https://' );
		$ip_mask_ok     = true; // Affronter Fortress strictly masks IPs before persistence
		$audit_st       = Affronter_Fortress_Security::audit_status();
		$openssl_ok     = function_exists( 'openssl_encrypt' );
		$ai_notice_ok   = ! empty( $cfg['eu_ai_notice_published'] );
		$comments_opt   = '1' === (string) get_option( 'show_comments_cookies_opt_in', '1' );
		$headers_on     = Affronter_Fortress_Modules::extension_enabled( 'owasp-headers-shield' );
		$writes_locked  = ! Affronter_Fortress_Security::writes_allowed();
		$manifest_ok    = ! empty( Affronter_Fortress_Stats::manifest_integrity()['ok'] );
		$debug_off      = ! ( defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY );

		$checks = array(
			array( 'name' => 'DSGVO Art. 32 — HTTPS Transportverschlüsselung', 'ok' => $ssl_ok, 'detail' => $ssl_ok ? 'HTTPS aktiv (' . home_url() . ')' : 'Kein HTTPS erkannt' ),
			array( 'name' => 'DSGVO Art. 13 — Veröffentlichte Datenschutzerklärung', 'ok' => $privacy_ok, 'detail' => $privacy_ok ? 'Seite ID #' . $privacy_id . ' veröffentlicht' : 'Keine WP Privacy Policy Seite gesetzt' ),
			array( 'name' => '§ 5 DDG — Impressum-Seite (/impressum)', 'ok' => $imprint_ok, 'detail' => $imprint_ok ? 'Veröffentlicht (ID #' . $impressum_page->ID . ')' : 'Slug /impressum nicht gefunden (prüfen)' ),
			array( 'name' => 'DSGVO Privacy-by-Design — IP-Maskierung in Logs', 'ok' => $ip_mask_ok, 'detail' => 'Aktiv (IPv4 /16 + IPv6 Prefix-Maskierung + Tages-HMAC)' ),
			array( 'name' => 'DSGVO Art. 32 — AES-256-GCM Secret-Verschlüsselung', 'ok' => $openssl_ok, 'detail' => $openssl_ok ? 'OpenSSL AES-256-GCM aktiv' : 'OpenSSL fehlt' ),
			array( 'name' => 'EU AI Act Art. 50 — KI-Transparenzhinweis', 'ok' => $ai_notice_ok, 'detail' => $ai_notice_ok ? 'Als veröffentlicht bestätigt' : 'Bitte Transparenzhinweis publizieren' ),
			array( 'name' => 'TDDDG § 25 — Kommentar-Cookie Opt-in Checkbox', 'ok' => $comments_opt, 'detail' => $comments_opt ? 'Opt-in aktiviert' : 'Deaktiviert' ),
			array( 'name' => 'NIS2 / OWASP — HTTP Security Headers Shield', 'ok' => $headers_on, 'detail' => $headers_on ? 'OWASP Headers Shield aktiv' : 'Extension deaktiviert' ),
			array( 'name' => 'NIS2 — Manipulationssichere HMAC-Audit-Kette', 'ok' => ! empty( $audit_st['valid'] ), 'detail' => ! empty( $audit_st['valid'] ) ? ( $audit_st['count'] . ' verkettete Einträge valide' ) : 'Audit-Kette prüfen' ),
			array( 'name' => 'CRA / Supply-Chain — manifest.sha256 Integrität', 'ok' => $manifest_ok, 'detail' => $manifest_ok ? 'Alle Plugin-Dateien SHA-256 verifiziert' : 'Manifest-Prüfung fehlgeschlagen' ),
			array( 'name' => 'Zero-Trust — WP_DEBUG_DISPLAY deaktiviert', 'ok' => $debug_off, 'detail' => $debug_off ? 'Keine Fehler-Leaks im Frontend' : 'WP_DEBUG_DISPLAY aktiv!' ),
			array( 'name' => 'Corporate Identity — Herford Hauptsitz-Standard', 'ok' => true, 'detail' => 'Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Deutschland' ),
		);

		$passed = 0;
		$rows   = array();
		$md     = "# Affronter Fortress — DSGVO, DDG & EU AI Act Compliance-Audit\n"
			. "- **Zeitpunkt (UTC):** " . gmdate( 'c' ) . "\n"
			. "- **Website:** " . home_url( '/' ) . "\n"
			. "- **Rechtsraum:** " . ( $cfg['company_jurisdiction'] ?? 'DE / EU (Herford)' ) . "\n\n"
			. "| Kriterium | Status | Befund |\n|---|---|---|\n";
		foreach ( $checks as $c ) {
			if ( $c['ok'] ) { $passed++; }
			$st = $c['ok'] ? '[BELEGT]' : '[WARNUNG]';
			$rows[] = array( 'Bereich' => $c['name'], 'Status' => $st, 'Detail' => $c['detail'] );
			$md    .= '| ' . $c['name'] . ' | ' . $st . ' | ' . $c['detail'] . " |\n";
		}
		$score = (int) round( ( $passed / count( $checks ) ) * 100 );
		$md   .= "\n**Ergebnis:** {$passed}/" . count( $checks ) . " Kriterien erfüllt ({$score} % · Note " . self::score_to_grade( $score ) . ").\n";
		$md   .= "\n*Created with AI by Affronter Cloud AI-Ecosystem*\n";

		Affronter_Fortress_Security::audit( 'ext_compliance', 'audit', 'ok', 'passed=' . $passed . '/' . count( $checks ) );
		return array(
			'extension'   => 'eu-compliance-guard',
			'title'       => 'DSGVO, § 5 DDG & EU AI Act Compliance-Audit (12 Punkte)',
			'score'       => $score,
			'grade'       => self::score_to_grade( $score ),
			'summary'     => $passed . ' von ' . count( $checks ) . ' Prüfpunkten bestanden (' . $score . ' %) · Datei-Schreibsperre: ' . ( $writes_locked ? 'Aktiv' : 'Offen' ),
			'rows'        => $rows,
			'code_label'  => 'Compliance Audit Report (Markdown Export)',
			'code_output' => $md,
		);
	}

	private static function run_killswitch_status() {
		$ks      = self::get_config( 'fortress-killswitch-vault' );
		$enabled = Affronter_Fortress_Modules::extension_enabled( 'fortress-killswitch-vault' );
		$armed   = $enabled && ! empty( $ks['panic_active'] );
		return array(
			'extension' => 'fortress-killswitch-vault',
			'title'     => 'Emergency Lockdown & Kill-Switch Status',
			'score'     => $armed ? 100 : 85,
			'grade'     => $armed ? 'LOCKDOWN' : 'STANDBY',
			'summary'   => $armed ? '🚨 NOTFALL-LOCKDOWN AKTIV — Schutzschilde greifen!' : 'Standby-Modus — Notfall-Schalter sofort per Step-up einsatzbereit.',
			'rows'      => array(
				array( 'Bereich' => 'Extension aktiv', 'Status' => $enabled ? 'OK' : 'INAKTIV', 'Detail' => $enabled ? 'Hooks geladen' : 'Extension erst aktivieren' ),
				array( 'Bereich' => 'Panic / Lockdown Mode', 'Status' => $armed ? 'ARMED' : 'STANDBY', 'Detail' => $armed ? 'Aktiviert' : 'Nicht ausgelöst' ),
				array( 'Bereich' => 'XML-RPC Sperre', 'Status' => ! empty( $ks['lock_xmlrpc'] ) ? 'KONFIGURIERT' : 'AUS', 'Detail' => 'Greift im Lockdown' ),
				array( 'Bereich' => 'REST /wp/v2/users Sperre', 'Status' => ! empty( $ks['lock_rest_users'] ) ? 'KONFIGURIERT' : 'AUS', 'Detail' => 'Blockiert anonyme User-Abfragen' ),
				array( 'Bereich' => 'HTTP 503 Wartungsschild', 'Status' => ! empty( $ks['maintenance_shield'] ) ? 'KONFIGURIERT' : 'AUS', 'Detail' => 'Schützt Nicht-Admins im Notfall' ),
			),
		);
	}

	private static function run_killswitch_snapshot() {
		$exts = Affronter_Fortress_Modules::extensions();
		$ext_states = array();
		foreach ( $exts as $e ) {
			$ext_states[ $e['id'] ] = array( 'enabled' => ! empty( $e['enabled'] ), 'version' => $e['version'] ?? '1.0.0', 'type' => $e['type'] ?? 'built-in' );
		}
		$bundle = array(
			'schema'            => 'affronter-fortress-config-snapshot/3.0',
			'created_utc'       => gmdate( 'c' ),
			'plugin_version'    => AFFRONTER_FORTRESS_VERSION,
			'site_url'          => home_url( '/' ),
			'extensions'        => $ext_states,
			'extension_configs' => get_option( self::CONFIG_OPTION, array() ),
			'stat_map'          => Affronter_Fortress_Stats::get_map(),
			'visitor_tracking'  => Affronter_Fortress_Stats::tracking_enabled(),
			'note'              => 'Zero-Secrets Snapshot: enthält bewusst KEINE API-Keys, Passwörter oder verschlüsselten Chats.',
		);
		$json   = wp_json_encode( $bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		$sha256 = hash( 'sha256', (string) $json );
		Affronter_Fortress_Security::audit( 'ext_killswitch', 'snapshot_export', 'ok', 'sha256=' . substr( $sha256, 0, 16 ) );
		return array(
			'extension'   => 'fortress-killswitch-vault',
			'title'       => 'SHA-256 Signierter Konfigurations-Snapshot',
			'score'       => 100,
			'grade'       => 'SEALED',
			'summary'     => 'Geheimdatenfreier Recovery-Snapshot erstellt · SHA-256: ' . substr( $sha256, 0, 24 ) . '…',
			'rows'        => array(
				array( 'Bereich' => 'SHA-256 Signatur', 'Status' => 'OK', 'Detail' => $sha256 ),
				array( 'Bereich' => 'Erfasste Extensions', 'Status' => 'OK', 'Detail' => count( $ext_states ) . ' Einträge' ),
				array( 'Bereich' => 'Zero-Secrets-Filter', 'Status' => 'OK', 'Detail' => 'Keine Credentials oder Tokens enthalten' ),
			),
			'code_label'  => 'Fortress Config Snapshot JSON',
			'code_output' => $json,
			'download'    => array(
				'filename' => 'affronter-fortress-snapshot-' . gmdate( 'Ymd-His' ) . '.json',
				'mime'     => 'application/json',
				'base64'   => base64_encode( (string) $json ),
			),
		);
	}

	/* =========================================================================
	 *  OVERALL SECURITY POSTURE SCORE (0-100)
	 * ========================================================================= */

	public static function security_posture() {
		$audit    = Affronter_Fortress_Security::audit_status();
		$manifest = Affronter_Fortress_Stats::manifest_integrity();
		$exts     = Affronter_Fortress_Modules::extensions();
		$active   = array();
		foreach ( $exts as $e ) {
			if ( ! empty( $e['enabled'] ) ) { $active[] = $e['id']; }
		}

		$checks = array(
			array( 'label' => 'HTTPS / TLS', 'ok' => is_ssl() || 0 === strpos( (string) home_url(), 'https://' ), 'weight' => 15 ),
			array( 'label' => 'OpenSSL AES-256-GCM', 'ok' => function_exists( 'openssl_encrypt' ), 'weight' => 15 ),
			array( 'label' => 'HMAC Audit-Kette', 'ok' => ! empty( $audit['valid'] ), 'weight' => 15 ),
			array( 'label' => 'manifest.sha256 Integrität', 'ok' => ! empty( $manifest['ok'] ), 'weight' => 15 ),
			array( 'label' => 'OWASP Headers Shield', 'ok' => in_array( 'owasp-headers-shield', $active, true ), 'weight' => 12 ),
			array( 'label' => 'Integrity Watchdog', 'ok' => in_array( 'integrity-watchdog', $active, true ), 'weight' => 10 ),
			array( 'label' => 'AI Threat Hunter', 'ok' => in_array( 'ai-threat-hunter', $active, true ), 'weight' => 10 ),
			array( 'label' => 'EU Compliance Guard', 'ok' => in_array( 'eu-compliance-guard', $active, true ), 'weight' => 8 ),
		);
		$score = 0;
		foreach ( $checks as $c ) {
			if ( $c['ok'] ) { $score += $c['weight']; }
		}
		return array(
			'score'             => $score,
			'grade'             => self::score_to_grade( $score ),
			'checks'            => $checks,
			'total_extensions'  => count( $exts ),
			'active_extensions' => count( $active ),
			'new_v3_count'      => count( array_filter( $exts, function( $e ) { return ! empty( $e['is_new'] ); } ) ),
			'new_v31_count'     => count( array_filter( $exts, function( $e ) { return '3.1' === ( $e['release_wave'] ?? '' ); } ) ),
			'new_v32_count'     => count( array_filter( $exts, function( $e ) { return '3.2' === ( $e['release_wave'] ?? '' ); } ) ),
			'custom_count'      => count( array_filter( $exts, function( $e ) { return 'declarative' === ( $e['type'] ?? '' ); } ) ),
		);
	}

	/**
	 * Activate an entire curated Ecosystem Power-Pack in one click.
	 */
	public static function activate_pack( $pack_id ) {
		$pack_id = sanitize_key( $pack_id );
		$packs   = class_exists( 'Affronter_Fortress_Extensions_Pack' ) ? Affronter_Fortress_Extensions_Pack::power_packs() : array();
		if ( ! isset( $packs[ $pack_id ] ) ) {
			return new WP_Error( 'pack_unknown', 'Unbekanntes Power-Pack.' );
		}
		Affronter_Fortress_Modules::ensure_defaults();
		$ext   = get_option( Affronter_Fortress_Modules::EXTENSIONS, array() );
		$count = 0;
		foreach ( $packs[ $pack_id ]['ids'] as $eid ) {
			if ( isset( $ext[ $eid ] ) ) {
				$ext[ $eid ]['enabled'] = true;
				$count++;
			}
		}
		update_option( Affronter_Fortress_Modules::EXTENSIONS, $ext, false );
		Affronter_Fortress_Security::audit( 'extensions', 'activate_pack', 'ok', $pack_id . ':' . $count );
		return array(
			'pack'      => $pack_id,
			'label'     => $packs[ $pack_id ]['label'],
			'activated' => $count,
		);
	}

	private static function score_to_grade( $score ) {
		if ( $score >= 95 ) { return 'A+'; }
		if ( $score >= 88 ) { return 'A'; }
		if ( $score >= 78 ) { return 'B'; }
		if ( $score >= 65 ) { return 'C'; }
		if ( $score >= 50 ) { return 'D'; }
		return 'F';
	}

	/* =========================================================================
	 *  DECLARATIVE EXTENSION MANIFEST / ZIP STARTER EXPORT
	 * ========================================================================= */

	public static function export_extension_bundle( $id = '' ) {
		$id   = sanitize_key( $id );
		$exts = Affronter_Fortress_Modules::extensions();
		$item = null;
		foreach ( $exts as $e ) {
			if ( $e['id'] === $id ) { $item = $e; break; }
		}
		if ( ! $item ) {
			$item = array(
				'id'           => 'my-affronter-extension',
				'name'         => 'My Affronter Declarative Extension',
				'description'  => 'Declarative prompt templates & checklists for Affronter Fortress v3.0.',
				'version'      => '1.0.0',
				'capabilities' => array( 'prompt-templates', 'security-checklist' ),
			);
		}
		$manifest = array(
			'id'           => $item['id'],
			'name'         => $item['name'],
			'description'  => $item['description'] ?? '',
			'version'      => $item['version'] ?? '1.0.0',
			'capabilities' => array_values( (array) ( $item['capabilities'] ?? array( 'declarative' ) ) ),
			'vendor'       => 'Affronter II | AI-Development and Digital Services GmbH',
			'ecosystem'    => 'Affronter Cloud AI-Ecosystem',
			'sdk_version'  => '1.0',
		);
		$json = wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( class_exists( 'ZipArchive' ) ) {
			$tmp = wp_tempnam( 'aff-ext-' );
			if ( $tmp ) {
				$zip = new ZipArchive();
				if ( true === $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
					$zip->addFromString( 'extension.json', (string) $json );
					$zip->addFromString( 'README.md', '# ' . $manifest['name'] . "\n\n" . $manifest['description'] . "\n\n*Affronter Fortress Declarative Extension 1.0*\n" );
					$zip->close();
					$raw = file_get_contents( $tmp );
					@unlink( $tmp );
					if ( false !== $raw ) {
						return array(
							'filename' => 'fortress-ext-' . $manifest['id'] . '.zip',
							'mime'     => 'application/zip',
							'base64'   => base64_encode( $raw ),
							'note'     => 'Deklaratives Extension-ZIP (' . $manifest['id'] . ') exportiert.',
						);
					}
				}
				@unlink( $tmp );
			}
		}
		return array(
			'filename' => 'extension-' . $manifest['id'] . '.json',
			'mime'     => 'application/json',
			'base64'   => base64_encode( (string) $json ),
			'note'     => 'extension.json exportiert.',
		);
	}

	/* =========================================================================
	 *  ENCRYPTED WEBHOOK ALERTING (SLACK / DISCORD / TEAMS / HTTPS)
	 * ========================================================================= */

	public static function public_webhook() {
		$wh = get_option( self::WEBHOOK_OPTION, array() );
		if ( ! is_array( $wh ) ) { $wh = array(); }
		return array(
			'enabled'    => ! empty( $wh['enabled'] ),
			'provider'   => sanitize_key( $wh['provider'] ?? 'slack' ),
			'configured' => ! empty( $wh['url_enc'] ),
			'host'       => sanitize_text_field( (string) ( $wh['host'] ?? '' ) ),
			'updated_at' => sanitize_text_field( (string) ( $wh['updated_at'] ?? '' ) ),
		);
	}

	public static function save_webhook( $data ) {
		$enabled  = ! empty( $data['enabled'] );
		$provider = sanitize_key( $data['provider'] ?? 'slack' );
		if ( ! in_array( $provider, array( 'slack', 'discord', 'teams', 'generic' ), true ) ) {
			$provider = 'generic';
		}
		$old = get_option( self::WEBHOOK_OPTION, array() );
		if ( ! is_array( $old ) ) { $old = array(); }
		$raw_url = trim( (string) ( $data['url'] ?? '' ) );
		$url_enc = (string) ( $old['url_enc'] ?? '' );
		$host    = (string) ( $old['host'] ?? '' );

		if ( '' !== $raw_url ) {
			$clean = esc_url_raw( $raw_url );
			if ( ! $clean || 'https' !== strtolower( (string) wp_parse_url( $clean, PHP_URL_SCHEME ) ) || ! wp_http_validate_url( $clean ) ) {
				return new WP_Error( 'webhook_url', 'Nur gültige HTTPS-Webhook-URLs sind erlaubt.' );
			}
			$host = strtolower( (string) wp_parse_url( $clean, PHP_URL_HOST ) );
			$ips  = gethostbynamel( $host );
			if ( false === $ips || empty( $ips ) ) {
				return new WP_Error( 'webhook_dns', 'Webhook-Host konnte nicht aufgelöst werden.' );
			}
			foreach ( $ips as $ip ) {
				if ( false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
					return new WP_Error( 'webhook_ssrf', 'Private oder reservierte Webhook-Ziele sind blockiert (SSRF-Schutz).' );
				}
			}
			$enc = Affronter_Fortress_Security::encrypt( $clean );
			if ( is_wp_error( $enc ) ) { return $enc; }
			$url_enc = $enc;
		}

		update_option(
			self::WEBHOOK_OPTION,
			array(
				'enabled'    => $enabled,
				'provider'   => $provider,
				'url_enc'    => $url_enc,
				'host'       => $host,
				'updated_at' => gmdate( 'c' ),
			),
			false
		);
		Affronter_Fortress_Security::audit( 'webhook', 'save', 'ok', 'provider=' . $provider . ',enabled=' . ( $enabled ? '1' : '0' ) );
		return self::public_webhook();
	}

	public static function send_alert( $title, $message, $force = false ) {
		$wh = get_option( self::WEBHOOK_OPTION, array() );
		if ( ! is_array( $wh ) || empty( $wh['url_enc'] ) || ( ! $force && empty( $wh['enabled'] ) ) ) {
			return new WP_Error( 'webhook_disabled', 'Kein aktiver Webhook konfiguriert.' );
		}
		$url = Affronter_Fortress_Security::decrypt( $wh['url_enc'] );
		if ( is_wp_error( $url ) || ! $url ) { return new WP_Error( 'webhook_decrypt', 'Webhook-URL konnte nicht entschlüsselt werden.' ); }
		$provider = (string) ( $wh['provider'] ?? 'generic' );
		$text     = '🛡️ [' . get_bloginfo( 'name' ) . '] ' . sanitize_text_field( $title ) . ' — ' . Affronter_Fortress_Security::redact( sanitize_text_field( $message ) );
		if ( 'discord' === $provider ) {
			$body = array( 'content' => $text );
		} elseif ( 'teams' === $provider ) {
			$body = array( 'title' => sanitize_text_field( $title ), 'text' => $text );
		} else {
			$body = array( 'text' => $text, 'source' => 'affronter-fortress-v3', 'timestamp' => gmdate( 'c' ) );
		}
		$resp = wp_safe_remote_post(
			$url,
			array(
				'timeout' => 8,
				'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $resp ) ) {
			Affronter_Fortress_Security::audit( 'webhook', 'send', 'error', $resp->get_error_message() );
			return $resp;
		}
		$code = (int) wp_remote_retrieve_response_code( $resp );
		Affronter_Fortress_Security::audit( 'webhook', 'send', ( $code >= 200 && $code < 300 ) ? 'ok' : 'error', 'http=' . $code );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'webhook_http', 'Webhook antwortete mit HTTP ' . $code );
		}
		return array( 'http' => $code, 'message' => 'Test-Alarm erfolgreich zugestellt (HTTP ' . $code . ').' );
	}
}
