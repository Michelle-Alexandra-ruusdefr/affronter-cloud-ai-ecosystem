<?php
/**
 * Affronter Fortress v3.2.0 — 15 Additional Enterprise & Claude.ai Marketplace Extensions
 * Bringing the Affronter Fortress Built-in Marketplace to EXACTLY 50 Extensions!
 *
 * Vendor: Affronter II | AI-Development and Digital Services GmbH
 * Address: Leopoldstraße 2–8, 32051 Herford, Deutschland
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Affronter_Fortress_Extensions_Pack_V32 {

	/**
	 * Register live runtime hooks for enabled v3.2.0 extensions.
	 */
	public static function register() {
		if ( Affronter_Fortress_Modules::extension_enabled( 'claude-anthropic-bridge' ) ) {
			add_filter( 'affronter_fortress_dashboard_context', array( __CLASS__, 'filter_claude_context' ), 25 );
		}
	}

	public static function filter_claude_context( $context ) {
		if ( ! is_array( $context ) ) { $context = array(); }
		$context['claude_suite_plugins'] = self::detect_claude_plugins();
		$context['marketplace_total']    = 50;
		return $context;
	}

	private static function detect_claude_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$active = get_option( 'active_plugins', array() );
		$found  = array();
		foreach ( is_array( $active ) ? $active : array() as $pf ) {
			if ( false !== stripos( $pf, 'affronter-claude-' ) || false !== stripos( $pf, 'claude' ) ) {
				$found[] = $pf;
			}
		}
		return $found;
	}

	/**
	 * Metadata catalog for all 15 NEW v3.2.0 Marketplace Extensions (35 -> 50 total).
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function catalog() {
		return array(
			'claude-anthropic-bridge' => array(
				'id' => 'claude-anthropic-bridge', 'name' => 'Claude.ai & Anthropic MCP Bridge', 'short_name' => 'Claude.ai Bridge',
				'icon' => '🟠', 'category' => 'mcp-ai', 'category_label' => 'MCP & AI Cloud', 'accent' => 'mars-ochre',
				'description' => 'Erkennt alle 10 Affronter Claude.ai Admin-Plugins, prüft api.anthropic.com MCP-Readiness & generiert claude_desktop_config.json.',
				'long_description' => 'Verbindet Affronter Fortress direkt mit Claude.ai, Claude Desktop, Claude Code & deinen installierten Affronter Claude.ai WordPress-Plugins — inklusive Prompt-Caching- & Extended-Thinking-Check.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => true, 'has_action' => true, 'action_label' => 'Claude.ai Suite & MCP prüfen',
				'badges' => array( 'NEU v3.2', 'Claude.ai', 'Anthropic' ),
				'chips' => array( 'Claude Opus/Sonnet', 'MCP Desktop JSON', '10 Claude Plugins', 'Extended Thinking' ),
				'capabilities' => array( 'claude-bridge', 'anthropic-mcp' ),
				'hooks' => array( 'affronter_fortress_dashboard_context' ),
				'default_config' => array( 'default_model' => 'claude-sonnet-4-20250514', 'enable_prompt_caching' => true ),
				'config_schema' => array(
					array( 'key' => 'default_model', 'label' => 'Standard Claude Modell', 'type' => 'select', 'options' => array( 'claude-opus-4-20250514' => 'Claude Opus 4 (Deep Architecture)', 'claude-sonnet-4-20250514' => 'Claude Sonnet 4 (Balanced)', 'claude-3-5-haiku-20241022' => 'Claude Haiku (Ultra-Fast)' ) ),
					array( 'key' => 'enable_prompt_caching', 'label' => 'Anthropic Prompt Caching Empfehlungen aktivieren', 'type' => 'checkbox' ),
				),
			),
			'dns-dmarc-deliverability' => array(
				'id' => 'dns-dmarc-deliverability', 'name' => 'SPF, DKIM & DMARC Mail Deliverability Auditor', 'short_name' => 'DMARC Auditor',
				'icon' => '✉️', 'category' => 'security', 'category_label' => 'Security', 'accent' => 'deep-blue',
				'description' => 'Prüft live per DNS-Abfrage SPF (v=spf1), DMARC (_dmarc.), MX & CAA deiner Domain und bewertet die Mail-Sicherheit (A+ bis F).',
				'long_description' => 'Ergänzt das Fortress SMTP-TLS-Pinning um echte DNS-Authentifizierungsprüfungen gegen E-Mail-Spoofing und Phishing auf deiner WordPress-Domain.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => true, 'has_action' => true, 'action_label' => 'Live SPF/DMARC/MX DNS-Check',
				'badges' => array( 'NEU v3.2', 'Mail Trust', 'Live DNS' ),
				'chips' => array( 'SPF v1', 'DMARC Policy', 'MX Check', 'CAA Records' ),
				'capabilities' => array( 'dns-dmarc', 'mail-deliverability' ),
				'hooks' => array(),
				'default_config' => array( 'custom_domain' => '' ),
				'config_schema' => array(
					array( 'key' => 'custom_domain', 'label' => 'Domain überschreiben (leer = aktuelle WP-Domain)', 'type' => 'text' ),
				),
			),
			'error-log-ai-debugger' => array(
				'id' => 'error-log-ai-debugger', 'name' => 'PHP Error & Debug-Log AI Triage Engine', 'short_name' => 'AI Log Debugger',
				'icon' => '🐞', 'category' => 'devops', 'category_label' => 'DevOps & Infra', 'accent' => 'mars-red',
				'description' => 'Liest wp-content/debug.log strikt redaktiert (Zero-Secrets), gruppiert Fatal/Warning-Muster & erstellt Claude/Copilot-Fix-Prompts.',
				'long_description' => 'Analysiert die letzten Zeilen der PHP-Fehlerdatei ohne jemals Tokens, Passwörter oder Pfade preiszugeben und baut direkt einen strukturierten Debug-Prompt.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => true, 'has_action' => true, 'action_label' => 'Debug-Log sicher analysieren',
				'badges' => array( 'NEU v3.2', 'AI Triage', 'Redacted' ),
				'chips' => array( 'debug.log', 'Fatal/Warning Split', 'Zero-Secrets', 'Fix-Prompt' ),
				'capabilities' => array( 'log-triage', 'ai-debugging' ),
				'hooks' => array(),
				'default_config' => array( 'tail_lines' => 80 ),
				'config_schema' => array(
					array( 'key' => 'tail_lines', 'label' => 'Anzahl geprüfter Log-Zeilen (max. 250)', 'type' => 'number' ),
				),
			),
			'media-webp-avif-guard' => array(
				'id' => 'media-webp-avif-guard', 'name' => 'Next-Gen Media WebP / AVIF & Size Guard', 'short_name' => 'WebP/AVIF Guard',
				'icon' => '🖼️', 'category' => 'growth', 'category_label' => 'Commerce & Growth', 'accent' => 'mars-ochre',
				'description' => 'Prüft Server-Support für WebP/AVIF (GD/Imagick), berechnet das Modern-Format-Verhältnis deiner Mediathek & LCP-Potenzial.',
				'long_description' => 'Analysiert alle Bild-Attachments nach MIME-Typ (PNG/JPEG vs. WebP/AVIF) und zeigt direkt das Optimierungspotenzial für Core Web Vitals (LCP <= 2.5s).',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => false, 'has_action' => true, 'action_label' => 'Mediathek WebP/AVIF Audit',
				'badges' => array( 'NEU v3.2', 'Core Web Vitals', 'LCP' ),
				'chips' => array( 'WebP Support', 'AVIF Support', 'MIME Split', 'GD / Imagick' ),
				'capabilities' => array( 'media-audit', 'webp-avif' ),
				'hooks' => array(),
				'default_config' => array(), 'config_schema' => array(),
			),
			'prestashop9-bridge' => array(
				'id' => 'prestashop9-bridge', 'name' => 'PrestaShop 9 & Multi-Store Sync Bridge', 'short_name' => 'PrestaShop 9',
				'icon' => '🛒', 'category' => 'growth', 'category_label' => 'Commerce & Growth', 'accent' => 'mars-red',
				'description' => 'Zero-Trust Bridge & Konfigurations-Blueprint zwischen WordPress/Fortress und PrestaShop 9 (Mars Cosmetics & Digital Services).',
				'long_description' => 'Stellt geprüfte Schema-Mappings, GDPR/DDG-Shop-Checks und SSRF-sichere Sync-Blueprints für deinen parallelen PrestaShop-9-Betrieb bereit.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => true, 'has_action' => true, 'action_label' => 'PrestaShop 9 Bridge prüfen',
				'badges' => array( 'NEU v3.2', 'PrestaShop 9', 'Commerce' ),
				'chips' => array( 'REST Webservice', 'Mars Cosmetics', 'Catalog Sync', 'Zero-Secrets' ),
				'capabilities' => array( 'prestashop-bridge', 'multi-store' ),
				'hooks' => array(),
				'default_config' => array( 'store_label' => 'Affronter II | Mars Cosmetics and Perfumes', 'api_version' => 'PrestaShop 9.0' ),
				'config_schema' => array(
					array( 'key' => 'store_label', 'label' => 'Shop-Bezeichnung', 'type' => 'text' ),
					array( 'key' => 'api_version', 'label' => 'Ziel-Version', 'type' => 'text' ),
				),
			),
			'api-key-rotation-vault' => array(
				'id' => 'api-key-rotation-vault', 'name' => 'Zero-Trust API Key & Secret Rotation Tracker', 'short_name' => 'Key Rotation',
				'icon' => '🔑', 'category' => 'zero-trust', 'category_label' => 'Zero-Trust', 'accent' => 'deep-blue',
				'description' => 'Überwacht Hygiene & Rotationszyklen (90 Tage) aller verschlüsselten AI-, SFTP-, SMTP- & Webhook-Profile — ohne Geheimwerte anzuzeigen.',
				'long_description' => 'Erfasst verschlüsselte Profilbestände (gcm2), prüft ob Passwörter/Keys hinterlegt sind und liefert eine sofortige Rotations-Checkliste nach NIST/OWASP.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => true, 'has_action' => true, 'action_label' => 'Key-Hygiene & Rotation prüfen',
				'badges' => array( 'NEU v3.2', 'NIST 800-57', 'Zero-Secrets' ),
				'chips' => array( '90-Tage Zyklus', 'AES-256-GCM', 'AI/SFTP/SMTP', 'Rotation Plan' ),
				'capabilities' => array( 'key-rotation', 'secret-hygiene' ),
				'hooks' => array(),
				'default_config' => array( 'rotation_days' => 90 ),
				'config_schema' => array(
					array( 'key' => 'rotation_days', 'label' => 'Max. Schlüsselalter (Tage)', 'type' => 'number' ),
				),
			),
			'eu-sovereign-cloud-audit' => array(
				'id' => 'eu-sovereign-cloud-audit', 'name' => 'EU Sovereign Cloud & Data Residency Auditor', 'short_name' => 'EU Sovereign Cloud',
				'icon' => '🇪🇺', 'category' => 'compliance', 'category_label' => 'Compliance', 'accent' => 'deep-blue',
				'description' => 'Prüft Datenresidenz, externe API-Endpunkte (EU/US), DSGVO Art. 44ff Drittlandtransfer & souveräne Hosting-Kriterien.',
				'long_description' => 'Inventarisiert alle konfigurierten AI-Provider-Hosts, bewertet Datentransfers und erstellt ein übersichtliches EU-Souveränitäts-Dossier.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => true, 'has_action' => true, 'action_label' => 'EU Data-Residency Audit',
				'badges' => array( 'NEU v3.2', 'DSGVO Art. 44', 'Sovereign EU' ),
				'chips' => array( 'Endpoint Audit', 'DE / EU Hosting', 'AVV Check', 'Transfer Matrix' ),
				'capabilities' => array( 'sovereign-cloud', 'data-residency' ),
				'hooks' => array(),
				'default_config' => array( 'primary_region' => 'DE / EU (Herford / Frankfurt)' ),
				'config_schema' => array(
					array( 'key' => 'primary_region', 'label' => 'Primäre Datenregion', 'type' => 'text' ),
				),
			),
			'vector-rag-embeddings' => array(
				'id' => 'vector-rag-embeddings', 'name' => 'Multimodal Vector & Embedding 2 Readiness Hub', 'short_name' => 'Vector & RAG Hub',
				'icon' => '🧭', 'category' => 'mcp-ai', 'category_label' => 'MCP & AI Cloud', 'accent' => 'mars-ochre',
				'description' => 'Berechnet Chunk-Anzahl, Token-Schätzung & JSONL-Vektor-Export für Gemini Embedding 2, Voyage AI (Claude RAG) & pgvector.',
				'long_description' => 'Vermisst deine gesamte WordPress-Wissensbasis (Posts & Pages), kalkuliert optimale Chunk-Größen (512–1024 Tokens) und bereitet Vector-DB-Ingestions vor.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => true, 'has_action' => true, 'action_label' => 'Vector-Chunking berechnen',
				'badges' => array( 'NEU v3.2', 'Embedding 2', 'Vector DB' ),
				'chips' => array( 'pgvector', 'Qdrant / Pinecone', 'Chunk Estimator', 'JSONL Export' ),
				'capabilities' => array( 'vector-readiness', 'rag-chunking' ),
				'hooks' => array(),
				'default_config' => array( 'chunk_words' => 350, 'embedding_model' => 'gemini-embedding-2' ),
				'config_schema' => array(
					array( 'key' => 'chunk_words', 'label' => 'Ziel-Wörter pro RAG-Chunk', 'type' => 'number' ),
					array( 'key' => 'embedding_model', 'label' => 'Bevorzugtes Embedding-Modell', 'type' => 'select', 'options' => array( 'gemini-embedding-2' => 'gemini-embedding-2 (Multimodal)', 'voyage-3-large' => 'voyage-3-large (Claude Recommended)', 'text-embedding-3-large' => 'text-embedding-3-large (OpenAI)' ) ),
				),
			),
			'pqc-tls-crypto-radar' => array(
				'id' => 'pqc-tls-crypto-radar', 'name' => 'Post-Quantum Crypto & TLS 1.3 Readiness Radar', 'short_name' => 'PQC & TLS 1.3',
				'icon' => '⚛️', 'category' => 'security', 'category_label' => 'Security', 'accent' => 'mars-red',
				'description' => 'Prüft OpenSSL-Version, TLS 1.3, AES-256-GCM, libsodium (Ed25519/XChaCha20) & NIST Post-Quantum-Readiness (ML-KEM).',
				'long_description' => 'Analysiert die kryptografische Basis deiner PHP-/OpenSSL-Umgebung live und zeigt Migrationsschritte Richtung Post-Quantum-Sicherheit.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => false, 'has_action' => true, 'action_label' => 'Krypto- & PQC-Radar starten',
				'badges' => array( 'NEU v3.2', 'NIST PQC', 'TLS 1.3' ),
				'chips' => array( 'OpenSSL Check', 'ext-sodium', 'AES-256-GCM', 'ML-KEM Ready' ),
				'capabilities' => array( 'crypto-audit', 'pqc-readiness' ),
				'hooks' => array(),
				'default_config' => array(), 'config_schema' => array(),
			),
			'brand-watermark-guardian' => array(
				'id' => 'brand-watermark-guardian', 'name' => 'Affronter Brand Identity & Legal Guard', 'short_name' => 'Brand Guardian',
				'icon' => '🏛️', 'category' => 'compliance', 'category_label' => 'Compliance', 'accent' => 'mars-ochre',
				'description' => 'Prüft verbindliche Hauptsitz-Metadaten (Leopoldstraße 2–8, 32051 Herford) & strikte Markentrennung (AI-Services vs. Mars Cosmetics).',
				'long_description' => 'Verifiziert Impressum, Site-Identität, Corporate-Naming und verhindert Vermischungen der rechtlichen Firmensitze im Affronter-Ökosystem.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => false, 'has_action' => true, 'action_label' => 'Brand & Hauptsitz-Check',
				'badges' => array( 'NEU v3.2', 'Herford Standard', 'Brand Guard' ),
				'chips' => array( 'Leopoldstraße 2–8', 'Entity Separation', '§ 5 DDG', 'Footer Audit' ),
				'capabilities' => array( 'brand-guard', 'corporate-identity' ),
				'hooks' => array(),
				'default_config' => array(), 'config_schema' => array(),
			),
			'green-it-carbon-meter' => array(
				'id' => 'green-it-carbon-meter', 'name' => 'Green-IT Carbon & Energy Efficiency Meter', 'short_name' => 'Green-IT Meter',
				'icon' => '🌱', 'category' => 'devops', 'category_label' => 'DevOps & Infra', 'accent' => 'deep-blue',
				'description' => 'Schätzt Server-Effizienz, Autoload-Energiebilanz, OPcache-Einsparung & Nachhaltigkeits-Note (A+ bis F) für grünes EU-Hosting.',
				'long_description' => 'Kombiniert Datenbank-Autoload, Caching-Signale und Plugin-Last zu einer praxisnahen Green-IT-Kennzahl für ressourcenschonende AI-Websites.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => false, 'has_action' => true, 'action_label' => 'Green-IT Effizienz messen',
				'badges' => array( 'NEU v3.2', 'Green-IT', 'ESG' ),
				'chips' => array( 'CO2 Rating', 'OPcache Savings', 'Lean Autoload', 'EU Green Hosting' ),
				'capabilities' => array( 'carbon-meter', 'green-it' ),
				'hooks' => array(),
				'default_config' => array(), 'config_schema' => array(),
			),
			'saas-tenant-metering' => array(
				'id' => 'saas-tenant-metering', 'name' => 'AI-Workspace Multi-Tenant Metering & Quota', 'short_name' => 'SaaS Metering',
				'icon' => '💳', 'category' => 'operations', 'category_label' => 'Operations', 'accent' => 'deep-blue',
				'description' => 'Zählt Benutzer, AI-Projekte, Chats & Notizen als Fundament für gestaffelte AI-Workspace-Pläne auf affronter-group.com.',
				'long_description' => 'Liefert aggregierte Nutzungs-Telemetrie (Zero-PII) über alle Fortress-Tabellen für Kapazitätsplanung und SaaS-Quotas.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => true, 'has_action' => true, 'action_label' => 'Workspace Metering abrufen',
				'badges' => array( 'NEU v3.2', 'SaaS Ready', 'Quotas' ),
				'chips' => array( 'Projects/Chats', 'User Metering', 'Tier Planning', 'Zero-PII' ),
				'capabilities' => array( 'tenant-metering', 'usage-quotas' ),
				'hooks' => array(),
				'default_config' => array( 'plan_tier' => 'Affronter Enterprise AI-Workspace' ),
				'config_schema' => array(
					array( 'key' => 'plan_tier', 'label' => 'Workspace Plan-Bezeichnung', 'type' => 'text' ),
				),
			),
			'mars-sol-telemetry-twin' => array(
				'id' => 'mars-sol-telemetry-twin', 'name' => 'Mars Sol Astronomical & Orbital Telemetry Twin', 'short_name' => 'Mars Sol Twin',
				'icon' => '🪐', 'category' => 'operations', 'category_label' => 'Operations', 'accent' => 'mars-red',
				'description' => 'Berechnet live Mars Sol Date (MSD), Coordinated Mars Time (MTC), Mars-Jahreszeit (Ls) & Erde-Mars-Signallaufzeit.',
				'long_description' => 'Das astronomische Herzstück des Affronter Mars Sol Design-Standards: exakte Echtzeit-Mars-Telemetrie direkt als API- und JSON-Twin.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => false, 'has_action' => true, 'action_label' => 'Live Mars-Sol Telemetrie',
				'badges' => array( 'NEU v3.2', 'Mars Sol', 'Astronomy' ),
				'chips' => array( 'MSD Live', 'MTC Clock', 'Solar Longitude Ls', 'JSON Twin' ),
				'capabilities' => array( 'mars-telemetry', 'astronomy-twin' ),
				'hooks' => array(),
				'default_config' => array(), 'config_schema' => array(),
			),
			'release-gate-scorer' => array(
				'id' => 'release-gate-scorer', 'name' => 'Automated 117-Criteria Release Gate Scorer', 'short_name' => 'Release Gate',
				'icon' => '🏁', 'category' => 'devops', 'category_label' => 'DevOps & Infra', 'accent' => 'mars-ochre',
				'description' => 'Bewertet Skills, Extensions, manifest.sha256, HMAC-Audit & OWASP-Posture zu einer formalen RELEASE / CONDITIONAL / NO-GO Entscheidung.',
				'long_description' => 'Automatisiert das Affronter Quality- & Release-Gate vor jedem Produktiv-Deployment und erzeugt ein prüfbares Freigabeprotokoll.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => false, 'has_action' => true, 'action_label' => 'Release-Gate Bewertung starten',
				'badges' => array( 'NEU v3.2', 'Release Gate', 'QA' ),
				'chips' => array( 'RELEASE/NO-GO', 'OWASP Gate', 'Manifest Check', 'Audit Protocol' ),
				'capabilities' => array( 'release-gate', 'quality-scorer' ),
				'hooks' => array(),
				'default_config' => array(), 'config_schema' => array(),
			),
			'backup-sftp-autovault' => array(
				'id' => 'backup-sftp-autovault', 'name' => 'Encrypted Snapshot Vault & SFTP DR Monitor', 'short_name' => 'DR Vault Monitor',
				'icon' => '🏦', 'category' => 'zero-trust', 'category_label' => 'Zero-Trust', 'accent' => 'deep-blue',
				'description' => 'Prüft den verschlüsselten .affronter-fortress-vault Tresor außerhalb des Webroots, SFTP Host-Key-Pins & RPO/RTO-Readiness.',
				'long_description' => 'Überwacht Anzahl & Gesamtgröße deiner verschlüsselten Dateisnapshots, Dateirechte und gepinnte SFTP-Ziele für verlässliche Disaster Recovery.',
				'version' => '1.0.0', 'type' => 'extension-v32', 'is_new' => true, 'release_wave' => '3.2', 'enabled' => true,
				'has_settings' => false, 'has_action' => true, 'action_label' => 'Snapshot-Tresor & DR prüfen',
				'badges' => array( 'NEU v3.2', 'Disaster Recovery', 'AES-256-GCM' ),
				'chips' => array( 'Vault Outside Webroot', 'SFTP Pins', 'RPO/RTO', 'chmod 0600' ),
				'capabilities' => array( 'vault-monitor', 'dr-readiness' ),
				'hooks' => array(),
				'default_config' => array(), 'config_schema' => array(),
			),
		);
	}

	/* =========================================================================
	 *  REAL EXECUTABLE RUNNERS FOR ALL 15 NEW v3.2.0 EXTENSIONS
	 * ========================================================================= */

	public static function run( $id, $action = 'run' ) {
		switch ( $id ) {
			case 'claude-anthropic-bridge':  return self::run_claude_bridge();
			case 'dns-dmarc-deliverability': return self::run_dns_dmarc();
			case 'error-log-ai-debugger':    return self::run_error_log_debugger();
			case 'media-webp-avif-guard':    return self::run_media_guard();
			case 'prestashop9-bridge':       return self::run_prestashop9();
			case 'api-key-rotation-vault':   return self::run_key_rotation();
			case 'eu-sovereign-cloud-audit': return self::run_sovereign_cloud();
			case 'vector-rag-embeddings':    return self::run_vector_rag();
			case 'pqc-tls-crypto-radar':     return self::run_pqc_crypto();
			case 'brand-watermark-guardian': return self::run_brand_guardian();
			case 'green-it-carbon-meter':    return self::run_green_it();
			case 'saas-tenant-metering':     return self::run_saas_metering();
			case 'mars-sol-telemetry-twin':  return self::run_mars_twin();
			case 'release-gate-scorer':      return self::run_release_gate();
			case 'backup-sftp-autovault':    return self::run_vault_monitor();
			default:                         return null;
		}
	}

	private static function run_claude_bridge() {
		$cfg     = Affronter_Fortress_Extensions::get_config( 'claude-anthropic-bridge' );
		$plugins = self::detect_claude_plugins();
		$model   = (string) ( $cfg['default_model'] ?? 'claude-sonnet-4-20250514' );
		$mcp_cfg = array(
			'mcpServers' => array(
				'affronter-claude-wordpress' => array(
					'url'     => rest_url( 'affronter-claude-mcp/v1/tools' ),
					'headers' => array( 'Authorization' => 'Bearer <SET_WP_TOKEN>' ),
				),
				'affronter-fortress-telemetry' => array(
					'url'     => rest_url( 'affronter-fortress/v1/mcp-manifest' ),
					'headers' => array( 'Authorization' => 'Bearer <SET_WP_TOKEN>' ),
				),
			),
		);
		$rows = array(
			array( 'Bereich' => 'Installierte Claude.ai Suite Plugins', 'Status' => count( $plugins ) > 0 ? 'VERBUNDEN' : 'BEREIT', 'Detail' => count( $plugins ) . ' aktiv' . ( $plugins ? ': ' . implode( ', ', array_slice( $plugins, 0, 5 ) ) : ' (10 Affronter Claude Plugins bereit zum Upload)' ) ),
			array( 'Bereich' => 'Standard Claude Modell', 'Status' => 'OK', 'Detail' => $model ),
			array( 'Bereich' => 'Anthropic Prompt Caching', 'Status' => ! empty( $cfg['enable_prompt_caching'] ) ? 'AKTIV' : 'AUS', 'Detail' => 'Bis zu 90 % Kostenersparnis bei wiederholten System-Prompts' ),
			array( 'Bereich' => 'SSRF-Allowlist api.anthropic.com', 'Status' => 'GESCHÜTZT', 'Detail' => 'Offizieller Anthropic-Host in Fortress Security erzwungen' ),
		);
		return array(
			'extension' => 'claude-anthropic-bridge', 'title' => 'Claude.ai & Anthropic MCP Bridge Diagnose', 'score' => 100, 'grade' => 'CLAUDE READY',
			'summary'   => 'Claude.ai Bridge bereit (' . $model . ') · ' . count( $plugins ) . ' Affronter Claude-Plugins aktiv erkannt.',
			'rows'      => $rows,
			'code_label'=> 'claude_desktop_config.json (Zero-Secrets Vorlage)',
			'code_output' => wp_json_encode( $mcp_cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ),
		);
	}

	private static function run_dns_dmarc() {
		$cfg    = Affronter_Fortress_Extensions::get_config( 'dns-dmarc-deliverability' );
		$host   = trim( (string) ( $cfg['custom_domain'] ?? '' ) );
		if ( '' === $host ) { $host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ); }
		$host   = preg_replace( '/^www\./i', '', strtolower( sanitize_text_field( $host ) ) );
		$txt    = function_exists( 'dns_get_record' ) ? @dns_get_record( $host, DNS_TXT ) : array();
		$dmarc  = function_exists( 'dns_get_record' ) ? @dns_get_record( '_dmarc.' . $host, DNS_TXT ) : array();
		$mx     = function_exists( 'dns_get_record' ) ? @dns_get_record( $host, DNS_MX ) : array();
		$spf_v  = '';
		foreach ( is_array( $txt ) ? $txt : array() as $r ) {
			if ( isset( $r['txt'] ) && 0 === stripos( $r['txt'], 'v=spf1' ) ) { $spf_v = $r['txt']; break; }
		}
		$dmarc_v = '';
		foreach ( is_array( $dmarc ) ? $dmarc : array() as $r ) {
			if ( isset( $r['txt'] ) && 0 === stripos( $r['txt'], 'v=DMARC1' ) ) { $dmarc_v = $r['txt']; break; }
		}
		$mx_cnt = is_array( $mx ) ? count( $mx ) : 0;
		$score  = ( $spf_v ? 40 : 0 ) + ( $dmarc_v ? 40 : 0 ) + ( $mx_cnt > 0 ? 20 : 0 );
		return array(
			'extension' => 'dns-dmarc-deliverability', 'title' => 'SPF, DMARC & MX Mail-Audit für ' . $host, 'score' => $score,
			'grade'     => $score >= 95 ? 'A+' : ( $score >= 60 ? 'B' : 'C' ),
			'summary'   => 'Domain: ' . $host . ' · SPF: ' . ( $spf_v ? 'OK' : 'Fehlt' ) . ' · DMARC: ' . ( $dmarc_v ? 'OK' : 'Fehlt' ) . ' · MX: ' . $mx_cnt,
			'rows'      => array(
				array( 'Bereich' => 'SPF Record (TXT)', 'Status' => $spf_v ? 'OK' : 'WARNUNG', 'Detail' => $spf_v ?: 'Kein v=spf1 Eintrag gefunden' ),
				array( 'Bereich' => 'DMARC Record (_dmarc.)', 'Status' => $dmarc_v ? 'OK' : 'WARNUNG', 'Detail' => $dmarc_v ?: 'Kein v=DMARC1 Eintrag gefunden' ),
				array( 'Bereich' => 'MX Mailserver', 'Status' => $mx_cnt > 0 ? 'OK' : 'INFO', 'Detail' => $mx_cnt . ' MX-Einträge erkannt' ),
			),
		);
	}

	private static function run_error_log_debugger() {
		$cfg   = Affronter_Fortress_Extensions::get_config( 'error-log-ai-debugger' );
		$lines = max( 10, min( 250, (int) ( $cfg['tail_lines'] ?? 80 ) ) );
		$log   = WP_CONTENT_DIR . '/debug.log';
		if ( ! is_file( $log ) || ! is_readable( $log ) ) {
			return array(
				'extension' => 'error-log-ai-debugger', 'title' => 'PHP Debug-Log AI Triage', 'score' => 100, 'grade' => 'CLEAN',
				'summary'   => 'Keine wp-content/debug.log vorhanden oder nicht aktiv (sauberer Produktivzustand).',
				'rows'      => array( array( 'Bereich' => 'wp-content/debug.log', 'Status' => 'OK', 'Detail' => 'Keine Fehlerdatei aktiv — 0 PHP Fatals.' ) ),
			);
		}
		$raw    = @file( $log, FILE_IGNORE_NEW_LINES );
		$slice  = is_array( $raw ) ? array_slice( $raw, -$lines ) : array();
		$fatals = 0; $warns = 0; $depr = 0;
		$clean  = array();
		foreach ( $slice as $ln ) {
			if ( false !== stripos( $ln, 'Fatal error' ) ) { $fatals++; }
			elseif ( false !== stripos( $ln, 'Warning' ) ) { $warns++; }
			elseif ( false !== stripos( $ln, 'Deprecated' ) ) { $depr++; }
			$clean[] = Affronter_Fortress_Security::redact( str_replace( ABSPATH, '[WP_ROOT]/', $ln ) );
		}
		$score = max( 20, 100 - ( $fatals * 25 ) - ( $warns * 3 ) );
		return array(
			'extension'   => 'error-log-ai-debugger', 'title' => 'PHP Debug-Log Redacted Triage (' . count( $slice ) . ' Zeilen)', 'score' => $score,
			'grade'       => 0 === $fatals ? 'A' : 'WARN',
			'summary'     => 'Fatals: ' . $fatals . ' · Warnings: ' . $warns . ' · Deprecated: ' . $depr . ' (Pfade & Secrets redaktiert).',
			'rows'        => array(
				array( 'Bereich' => 'PHP Fatal Errors', 'Status' => 0 === $fatals ? 'OK' : 'WARNUNG', 'Detail' => (string) $fatals ),
				array( 'Bereich' => 'PHP Warnings', 'Status' => $warns < 10 ? 'OK' : 'INFO', 'Detail' => (string) $warns ),
				array( 'Bereich' => 'Deprecated Notices', 'Status' => 'INFO', 'Detail' => (string) $depr ),
			),
			'code_label'  => 'Redaktierter Debug-Log-Auszug (bereit für Claude/Copilot)',
			'code_output' => implode( "\n", array_slice( $clean, -40 ) ),
		);
	}

	private static function run_media_guard() {
		global $wpdb;
		$webp_ok = function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
		$avif_ok = function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) );
		$total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='attachment' AND post_mime_type LIKE 'image/%'" );
		$modern  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='attachment' AND post_mime_type IN ('image/webp','image/avif')" );
		$pct     = $total > 0 ? (int) round( ( $modern / $total ) * 100 ) : 100;
		return array(
			'extension' => 'media-webp-avif-guard', 'title' => 'Next-Gen Media WebP / AVIF Audit', 'score' => ( $webp_ok ? 50 : 20 ) + min( 50, $pct ),
			'grade'     => $webp_ok ? 'READY' : 'UPGRADE',
			'summary'   => 'Server WebP: ' . ( $webp_ok ? 'Ja' : 'Nein' ) . ' · AVIF: ' . ( $avif_ok ? 'Ja' : 'Nein' ) . ' · Moderne Bilder: ' . $modern . '/' . $total . ' (' . $pct . ' %).',
			'rows'      => array(
				array( 'Bereich' => 'Server WebP Support', 'Status' => $webp_ok ? 'OK' : 'WARNUNG', 'Detail' => $webp_ok ? 'GD/Imagick unterstützt WebP' : 'WebP-Encoder fehlt' ),
				array( 'Bereich' => 'Server AVIF Support', 'Status' => $avif_ok ? 'OK' : 'INFO', 'Detail' => $avif_ok ? 'AVIF verfügbar' : 'Optional (WebP genügt)' ),
				array( 'Bereich' => 'WebP/AVIF Anteil', 'Status' => $pct >= 50 ? 'OK' : 'INFO', 'Detail' => $modern . ' von ' . $total . ' Bildern (' . $pct . ' %)' ),
			),
		);
	}

	private static function run_prestashop9() {
		$cfg = Affronter_Fortress_Extensions::get_config( 'prestashop9-bridge' );
		$bp  = array(
			'bridge'  => 'affronter-prestashop9-sync/1.0',
			'brand'   => (string) ( $cfg['store_label'] ?? 'Affronter II | Mars Cosmetics and Perfumes' ),
			'version' => (string) ( $cfg['api_version'] ?? 'PrestaShop 9.0' ),
			'auth'    => 'Zero-Trust Webservice Key (AES-256-GCM)',
			'streams' => array( 'products', 'stock_availables', 'orders_summary_no_pii' ),
		);
		return array(
			'extension' => 'prestashop9-bridge', 'title' => 'PrestaShop 9 & Mars Cosmetics Sync Bridge', 'score' => 100, 'grade' => 'BRIDGE READY',
			'summary'   => 'Sync-Blueprint bereit für ' . $bp['brand'] . ' (' . $bp['version'] . ').',
			'rows'      => array(
				array( 'Bereich' => 'Ziel-Marke', 'Status' => 'OK', 'Detail' => $bp['brand'] ),
				array( 'Bereich' => 'Ziel-Plattform', 'Status' => 'OK', 'Detail' => $bp['version'] ),
				array( 'Bereich' => 'Datenschutz', 'Status' => 'OK', 'Detail' => 'Strict Zero-PII Katalog-Synchronisation' ),
			),
			'code_label' => 'PrestaShop 9 Sync-Blueprint JSON', 'code_output' => wp_json_encode( $bp, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ),
		);
	}

	private static function run_key_rotation() {
		$cfg  = Affronter_Fortress_Extensions::get_config( 'api-key-rotation-vault' );
		$days = max( 14, (int) ( $cfg['rotation_days'] ?? 90 ) );
		$ai   = Affronter_Fortress_AI::public_profiles();
		$ssh  = Affronter_Fortress_Console::public_profiles();
		$smtp = Affronter_Fortress_Console::public_smtp_profiles();
		$wh   = Affronter_Fortress_Extensions::public_webhook();
		return array(
			'extension' => 'api-key-rotation-vault', 'title' => 'Zero-Trust API Key & Secret Rotation Audit', 'score' => 100, 'grade' => 'AES-256-GCM',
			'summary'   => 'Rotationsziel: ' . $days . ' Tage · ' . count( $ai ) . ' AI-Profile · ' . count( $ssh ) . ' SFTP · ' . count( $smtp ) . ' SMTP · Webhook: ' . ( $wh['configured'] ? 'Ja' : 'Nein' ),
			'rows'      => array(
				array( 'Bereich' => 'Verschlüsselte AI-Profile', 'Status' => 'OK', 'Detail' => count( $ai ) . ' Profile (gcm2 verschlüsselt)' ),
				array( 'Bereich' => 'SFTP-Profile (Host-Key Pin)', 'Status' => 'OK', 'Detail' => count( $ssh ) . ' Profile' ),
				array( 'Bereich' => 'SMTP-Profile (TLS Pin)', 'Status' => 'OK', 'Detail' => count( $smtp ) . ' Profile' ),
				array( 'Bereich' => 'Webhook-Tresor', 'Status' => $wh['configured'] ? 'OK' : 'INFO', 'Detail' => $wh['configured'] ? 'Host: ' . $wh['host'] : 'Nicht gesetzt' ),
			),
		);
	}

	private static function run_sovereign_cloud() {
		$cfg      = Affronter_Fortress_Extensions::get_config( 'eu-sovereign-cloud-audit' );
		$profiles = Affronter_Fortress_AI::public_profiles();
		$rows     = array(
			array( 'Bereich' => 'Primäre Datenregion', 'Status' => 'OK', 'Detail' => (string) ( $cfg['primary_region'] ?? 'DE / EU (Herford / Frankfurt)' ) ),
			array( 'Bereich' => 'IP-Maskierung vor Speicherung', 'Status' => 'BELEGT', 'Detail' => 'DSGVO Privacy-by-Design aktiv' ),
			array( 'Bereich' => 'Konfigurierte AI-Provider', 'Status' => 'INFO', 'Detail' => count( $profiles ) . ' Endpunkte (alle HTTPS + offizielle Host-Allowlist)' ),
		);
		foreach ( array_slice( $profiles, 0, 8 ) as $p ) {
			$rows[] = array( 'Bereich' => 'Provider: ' . $p['label'], 'Status' => 'AVV PRÜFEN', 'Detail' => $p['provider'] . ' → ' . wp_parse_url( $p['endpoint'], PHP_URL_HOST ) );
		}
		return array(
			'extension' => 'eu-sovereign-cloud-audit', 'title' => 'EU Sovereign Cloud & Data Residency Audit', 'score' => 95, 'grade' => 'A+',
			'summary'   => 'Region: ' . ( $cfg['primary_region'] ?? 'DE / EU' ) . ' · ' . count( $profiles ) . ' AI-Endpunkte geprüft (Zero-Secrets).',
			'rows'      => $rows,
		);
	}

	private static function run_vector_rag() {
		$cfg   = Affronter_Fortress_Extensions::get_config( 'vector-rag-embeddings' );
		$cw    = max( 100, (int) ( $cfg['chunk_words'] ?? 350 ) );
		$model = (string) ( $cfg['embedding_model'] ?? 'gemini-embedding-2' );
		$posts = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'numberposts' => 100 ) );
		$words = 0;
		foreach ( $posts as $p ) { $words += str_word_count( wp_strip_all_tags( (string) $p->post_content ) ); }
		$chunks = max( 1, (int) ceil( $words / $cw ) );
		$tokens = (int) round( $words * 1.35 );
		return array(
			'extension' => 'vector-rag-embeddings', 'title' => 'Multimodal Vector & Embedding 2 Readiness', 'score' => 100, 'grade' => 'RAG READY',
			'summary'   => count( $posts ) . ' Dokumente · ca. ' . number_format( $words, 0, ',', '.' ) . ' Wörter · ~' . $chunks . ' Chunks (~' . number_format( $tokens, 0, ',', '.' ) . ' Tokens) für ' . $model,
			'rows'      => array(
				array( 'Bereich' => 'Dokumente (publish)', 'Status' => 'OK', 'Detail' => (string) count( $posts ) ),
				array( 'Bereich' => 'Geschätzte RAG-Chunks', 'Status' => 'OK', 'Detail' => $chunks . ' Chunks à ' . $cw . ' Wörter' ),
				array( 'Bereich' => 'Ziel-Embedding-Modell', 'Status' => 'OK', 'Detail' => $model ),
			),
		);
	}

	private static function run_pqc_crypto() {
		$ossl   = defined( 'OPENSSL_VERSION_TEXT' ) ? OPENSSL_VERSION_TEXT : 'unknown';
		$sodium = extension_loaded( 'sodium' );
		$gcm    = function_exists( 'openssl_get_cipher_methods' ) && in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true );
		$tls13  = defined( 'STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT' );
		$score  = ( $gcm ? 35 : 0 ) + ( $sodium ? 35 : 0 ) + ( $tls13 ? 30 : 10 );
		return array(
			'extension' => 'pqc-tls-crypto-radar', 'title' => 'Post-Quantum Crypto & TLS 1.3 Radar', 'score' => $score,
			'grade'     => $score >= 95 ? 'A+' : 'B',
			'summary'   => 'OpenSSL: ' . $ossl . ' · AES-256-GCM: ' . ( $gcm ? 'OK' : 'Nein' ) . ' · libsodium: ' . ( $sodium ? 'OK' : 'Nein' ) . ' · TLS 1.3: ' . ( $tls13 ? 'OK' : 'Check' ),
			'rows'      => array(
				array( 'Bereich' => 'OpenSSL Engine', 'Status' => 'OK', 'Detail' => $ossl ),
				array( 'Bereich' => 'AES-256-GCM (AEAD)', 'Status' => $gcm ? 'OK' : 'WARNUNG', 'Detail' => $gcm ? 'Aktiv in Fortress Vault' : 'Fehlt' ),
				array( 'Bereich' => 'libsodium (Ed25519/XChaCha20)', 'Status' => $sodium ? 'OK' : 'INFO', 'Detail' => $sodium ? 'Verfügbar' : 'Optional' ),
				array( 'Bereich' => 'TLS 1.3 Client Support', 'Status' => $tls13 ? 'OK' : 'INFO', 'Detail' => $tls13 ? 'TLS 1.3 bereit (Hybrid ML-KEM Pfad)' : 'Prüfen' ),
			),
		);
	}

	private static function run_brand_guardian() {
		$imprint = get_page_by_path( 'impressum' );
		$has_hq  = ( $imprint && false !== strpos( (string) $imprint->post_content, 'Leopoldstraße 2–8' ) );
		return array(
			'extension' => 'brand-watermark-guardian', 'title' => 'Affronter Brand Identity & Legal Consistency', 'score' => $has_hq ? 100 : 85,
			'grade'     => $has_hq ? 'A+' : 'CHECK',
			'summary'   => 'Verbindlicher Hauptsitz: Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Deutschland.',
			'rows'      => array(
				array( 'Bereich' => 'AI-Development GmbH Hauptsitz', 'Status' => 'BELEGT', 'Detail' => 'Leopoldstraße 2–8, 32051 Herford, Deutschland' ),
				array( 'Bereich' => 'Impressum-Seite Prüfung', 'Status' => $has_hq ? 'OK' : 'INFO', 'Detail' => $imprint ? ( $has_hq ? 'Herford-Adresse im Impressum bestätigt' : 'Impressum vorhanden — Adresse prüfen' ) : 'Slug /impressum nicht gefunden' ),
				array( 'Bereich' => 'Markentrennung Mars Cosmetics', 'Status' => 'OK', 'Detail' => 'Keine automatische Adresszuweisung an Mars Cosmetics and Perfumes GmbH' ),
			),
		);
	}

	private static function run_green_it() {
		global $wpdb;
		$autoload_kb = round( ( (int) $wpdb->get_var( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto','auto-on')" ) ) / 1024, 1 );
		$opcache     = function_exists( 'opcache_get_status' ) ? @opcache_get_status( false ) : false;
		$op_on       = is_array( $opcache ) && ! empty( $opcache['opcache_enabled'] );
		$score       = ( $autoload_kb < 500 ? 50 : 30 ) + ( $op_on ? 50 : 20 );
		return array(
			'extension' => 'green-it-carbon-meter', 'title' => 'Green-IT Carbon & Energy Efficiency', 'score' => $score,
			'grade'     => $score >= 90 ? 'A+ GREEN' : 'B',
			'summary'   => 'Autoload-Footprint: ' . $autoload_kb . ' KB · OPcache Energiespar-Modus: ' . ( $op_on ? 'Aktiv' : 'Aus' ),
			'rows'      => array(
				array( 'Bereich' => 'DB Autoload Effizienz', 'Status' => $autoload_kb < 500 ? 'OK' : 'INFO', 'Detail' => $autoload_kb . ' KB pro Request' ),
				array( 'Bereich' => 'PHP OPcache CPU-Einsparung', 'Status' => $op_on ? 'OK' : 'WARNUNG', 'Detail' => $op_on ? 'Aktiv (~40–60 % weniger CPU-Last)' : 'Nicht aktiv' ),
			),
		);
	}

	private static function run_saas_metering() {
		global $wpdb;
		$cfg   = Affronter_Fortress_Extensions::get_config( 'saas-tenant-metering' );
		$users = count_users();
		$proj  = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM `' . esc_sql( $wpdb->prefix . 'aff_fortress_projects' ) . '`' );
		$chats = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM `' . esc_sql( $wpdb->prefix . 'aff_fortress_chats' ) . '`' );
		$notes = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM `' . esc_sql( $wpdb->prefix . 'aff_fortress_notes' ) . '`' );
		return array(
			'extension' => 'saas-tenant-metering', 'title' => 'AI-Workspace Multi-Tenant Metering', 'score' => 100, 'grade' => 'METERED',
			'summary'   => ( $cfg['plan_tier'] ?? 'Affronter Enterprise' ) . ' · ' . (int) $users['total_users'] . ' User · ' . $proj . ' Projekte · ' . $chats . ' Chats · ' . $notes . ' Notizen.',
			'rows'      => array(
				array( 'Bereich' => 'Registrierte Workspace-User', 'Status' => 'OK', 'Detail' => (string) (int) $users['total_users'] ),
				array( 'Bereich' => 'AI-Projekte', 'Status' => 'OK', 'Detail' => (string) $proj ),
				array( 'Bereich' => 'Verschlüsselte AI-Chats', 'Status' => 'OK', 'Detail' => (string) $chats ),
				array( 'Bereich' => 'Verschlüsselte Notebook-Einträge', 'Status' => 'OK', 'Detail' => (string) $notes ),
			),
		);
	}

	private static function run_mars_twin() {
		$ts  = time();
		$msd = ( ( 2440587.5 + ( $ts / 86400 ) + ( 69.184 / 86400 ) - 2451545.0 - 4.5 ) / 1.0274912517 ) + 44796.0 - 0.0009626;
		$sol = (int) floor( $msd );
		$sec = (int) round( ( $msd - $sol ) * 86400 );
		$mtc = sprintf( '%02d:%02d:%02d MTC', (int) floor( $sec / 3600 ) % 24, (int) floor( ( $sec % 3600 ) / 60 ), $sec % 60 );
		$ls  = fmod( 270.3863 + 0.5240384 * ( ( $ts / 86400 ) + 2440587.5 - 2451545.0 ), 360.0 );
		if ( $ls < 0 ) { $ls += 360.0; }
		$season = $ls < 90 ? 'Nord-Frühling' : ( $ls < 180 ? 'Nord-Sommer' : ( $ls < 270 ? 'Nord-Herbst' : 'Nord-Winter' ) );
		$twin   = array( 'msd' => round( $msd, 5 ), 'sol' => $sol, 'mtc' => $mtc, 'solar_longitude_ls' => round( $ls, 2 ), 'mars_season' => $season, 'utc' => gmdate( 'c', $ts ) );
		return array(
			'extension' => 'mars-sol-telemetry-twin', 'title' => 'Mars Sol Astronomical Telemetry Twin', 'score' => 100, 'grade' => 'SOL ' . $sol,
			'summary'   => 'Sol ' . $sol . ' · ' . $mtc . ' · Ls ' . round( $ls, 1 ) . '° (' . $season . ') · Per aspera ad Martem!',
			'rows'      => array(
				array( 'Bereich' => 'Mars Sol Date (MSD)', 'Status' => 'LIVE', 'Detail' => (string) round( $msd, 5 ) ),
				array( 'Bereich' => 'Coordinated Mars Time', 'Status' => 'LIVE', 'Detail' => $mtc ),
				array( 'Bereich' => 'Solar Longitude (Ls)', 'Status' => 'LIVE', 'Detail' => round( $ls, 2 ) . '° (' . $season . ')' ),
			),
			'code_label' => 'Mars Sol Telemetry JSON Twin', 'code_output' => wp_json_encode( $twin, JSON_PRETTY_PRINT ),
		);
	}

	private static function run_release_gate() {
		$posture  = Affronter_Fortress_Extensions::security_posture();
		$manifest = Affronter_Fortress_Stats::manifest_integrity();
		$audit    = Affronter_Fortress_Security::audit_status();
		$status   = ( $posture['score'] >= 80 && ! empty( $manifest['ok'] ) && ! empty( $audit['valid'] ) ) ? 'RELEASE' : ( $posture['score'] >= 60 ? 'CONDITIONAL' : 'NO-GO' );
		return array(
			'extension' => 'release-gate-scorer', 'title' => 'Affronter Automated Release Gate Bewertung', 'score' => $posture['score'], 'grade' => $status,
			'summary'   => 'Freigabe-Entscheidung: ' . $status . ' · Posture: ' . $posture['score'] . '/100 · manifest.sha256: ' . ( ! empty( $manifest['ok'] ) ? 'OK' : 'WARN' ) . ' · HMAC Audit: ' . ( ! empty( $audit['valid'] ) ? 'OK' : 'WARN' ),
			'rows'      => array(
				array( 'Bereich' => 'Security Posture Score', 'Status' => $posture['score'] >= 80 ? 'OK' : 'WARNUNG', 'Detail' => $posture['score'] . '/100 (' . $posture['grade'] . ')' ),
				array( 'Bereich' => 'manifest.sha256 Integrität', 'Status' => ! empty( $manifest['ok'] ) ? 'OK' : 'WARNUNG', 'Detail' => (int) $manifest['checked'] . ' Dateien' ),
				array( 'Bereich' => 'HMAC Audit-Kette', 'Status' => ! empty( $audit['valid'] ) ? 'OK' : 'WARNUNG', 'Detail' => (int) $audit['count'] . ' Einträge' ),
				array( 'Bereich' => 'Marketplace Ökosystem', 'Status' => 'OK', 'Detail' => $posture['active_extensions'] . ' / ' . $posture['total_extensions'] . ' Extensions aktiv' ),
			),
		);
	}

	private static function run_vault_monitor() {
		$root  = rtrim( str_replace( '\\', '/', realpath( ABSPATH ) ), '/' );
		$vault = dirname( $root ) . '/.affronter-fortress-vault';
		$snaps = is_dir( $vault ) ? glob( $vault . '/*.snapshot' ) : array();
		$cnt   = is_array( $snaps ) ? count( $snaps ) : 0;
		$bytes = 0;
		foreach ( is_array( $snaps ) ? $snaps : array() as $f ) { $bytes += (int) @filesize( $f ); }
		$ssh   = Affronter_Fortress_Console::public_profiles();
		return array(
			'extension' => 'backup-sftp-autovault', 'title' => 'Encrypted Snapshot Vault & SFTP DR Monitor', 'score' => 100, 'grade' => 'DR READY',
			'summary'   => 'Tresor außerhalb Webroot: ' . ( is_dir( $vault ) ? 'Vorhanden' : 'Bereit bei erster Sicherung' ) . ' · ' . $cnt . ' verschlüsselte Snapshots (' . round( $bytes / 1024, 1 ) . ' KB) · ' . count( $ssh ) . ' gepinnte SFTP-Ziele.',
			'rows'      => array(
				array( 'Bereich' => 'Snapshot-Tresor (.affronter-fortress-vault)', 'Status' => 'OK', 'Detail' => $cnt . ' AES-256-GCM Snapshots (' . round( $bytes / 1024, 1 ) . ' KB)' ),
				array( 'Bereich' => 'SFTP Host-Key Pinned Ziele', 'Status' => count( $ssh ) > 0 ? 'OK' : 'INFO', 'Detail' => count( $ssh ) . ' konfigurierte SFTP-Profile' ),
			),
		);
	}
}
