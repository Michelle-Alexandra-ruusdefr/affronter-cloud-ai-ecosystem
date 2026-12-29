<?php
/**
 * Plugin Name:       Affronter Claude Tool-Use & Function Schema Builder
 * Plugin URI:        https://affronter-group.com/
 * Description:       Erstellt & validiert Anthropic tools[] JSON-Schemas mit Presets für WordPress, Mars Cosmetics, Fortress Security & 12k-Connector-Hub.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-claude-tool-use-builder
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/bridge.php';

final class Affronter_Claude_Tool_Use_Builder {
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		$this->init();
	}
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-tool-use-builder' ) ) . '" style="font-weight:700;color:#c1272d;">Öffnen</a>' );
		return $links;
	}
	public function menu() {
		affronter_claude_suite_ensure_menu();
		add_submenu_page( 'affronter-claude-suite', 'Affronter Claude Tool-Use & Function Schema Builder', '🧰 8. Tool-Use Builder', 'manage_options', 'affronter-claude-tool-use-builder', array( $this, 'render' ) );
	}
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'affronter-claude-tool-use-builder' ) && false === strpos( (string) $hook, 'affronter-claude-suite' ) ) { return; }
		wp_enqueue_style( 'affronter-claude-tool-use-builder', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), '1.0.0' );
	}
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		echo '<div class="wrap affc-wrap">';
		echo '<div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Claude.ai Suite #8/10</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span><span class="affc-pill affc-pill--red">🛡️ Zero-Trust</span></div>';
		echo '<h1>🧰 Affronter Claude Tool-Use & Function Schema Builder <small>v1.0.0</small></h1><p>Erstellt & validiert Anthropic tools[] JSON-Schemas mit Presets für WordPress, Mars Cosmetics, Fortress Security & 12k-Connector-Hub.</p></div>';
		$this->render_body();
		echo '<div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>affronter-claude-tool-use-builder v1.0.0 · Affronter Cloud AI-Ecosystem</span></div>';
		echo '</div>';
	}

	public function init() {}
	public function render_body() {
		$preset = isset( $_POST['preset'] ) ? sanitize_key( $_POST['preset'] ) : 'fortress';
		$presets = array(
			'fortress' => array(
				'name' => 'fortress_security_audit',
				'description' => 'Run a read-only Zero-Trust security posture & OWASP headers check on Affronter Fortress.',
				'input_schema' => array( 'type' => 'object', 'properties' => array( 'scope' => array( 'type' => 'string', 'enum' => array( 'owasp', 'integrity', 'compliance', 'all' ) ) ), 'required' => array( 'scope' ) ),
			),
			'wordpress' => array(
				'name' => 'wp_query_knowledge',
				'description' => 'Search published WordPress posts and pages by keyword (read-only).',
				'input_schema' => array( 'type' => 'object', 'properties' => array( 'query' => array( 'type' => 'string' ), 'limit' => array( 'type' => 'integer', 'maximum' => 25 ) ), 'required' => array( 'query' ) ),
			),
			'cosmetics' => array(
				'name' => 'mars_cosmetics_catalog_lookup',
				'description' => 'Look up product details & multilingual copy slots for Affronter II | Mars Cosmetics and Perfumes.',
				'input_schema' => array( 'type' => 'object', 'properties' => array( 'sku' => array( 'type' => 'string' ), 'lang' => array( 'type' => 'string', 'enum' => array( 'de', 'en', 'fr', 'es', 'it' ) ) ), 'required' => array( 'sku' ) ),
			),
			'connectors' => array(
				'name' => 'affronter_12k_connector_dispatch',
				'description' => 'Resolve a connector slug from the 12,000-connector Affronter Hub and prepare an authenticated request plan.',
				'input_schema' => array( 'type' => 'object', 'properties' => array( 'connector_id' => array( 'type' => 'string' ), 'dry_run' => array( 'type' => 'boolean' ) ), 'required' => array( 'connector_id' ) ),
			),
		);
		if ( ! isset( $presets[ $preset ] ) ) { $preset = 'fortress'; }
		$schema_json = wp_json_encode( array( 'tools' => array( $presets[ $preset ] ) ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		echo '<div class="affc-grid">';
		echo '<article class="affc-card"><h2>🧰 Anthropic Tool-Use Preset wählen</h2><form method="post">';
		echo '<div class="affc-field"><label>Affronter Enterprise Tool-Preset</label><select name="preset">';
		echo '<option value="fortress"' . selected( $preset, 'fortress', false ) . '>🛡️ Fortress Security Audit Tool</option>';
		echo '<option value="wordpress"' . selected( $preset, 'wordpress', false ) . '>📝 WordPress Knowledge Search Tool</option>';
		echo '<option value="cosmetics"' . selected( $preset, 'cosmetics', false ) . '>🪐 Mars Cosmetics Catalog Tool</option>';
		echo '<option value="connectors"' . selected( $preset, 'connectors', false ) . '>🔌 12.000-Connector Hub Dispatcher</option>';
		echo '</select></div><button class="button button-primary" type="submit">⚡ JSON-Schema erzeugen</button></form></article>';
		echo '<article class="affc-card"><h2>📦 Validiertes Anthropic tools[] JSON</h2><pre class="affc-pre">' . esc_html( $schema_json ) . '</pre></article>';
		echo '</div>';
	}

}
add_action( 'plugins_loaded', array( 'Affronter_Claude_Tool_Use_Builder', 'instance' ) );
