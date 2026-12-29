<?php
/**
 * Plugin Name:       Affronter Claude Cowork & Multi-Agent Bridge
 * Plugin URI:        https://affronter-group.com/
 * Description:       Verbindet Claude.ai / Cowork mit Affronter Fortress (25 Agenten), Microsoft Copilot & Google Gemini inkl. Live System-Prompt-Hook.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-claude-cowork-team-bridge
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/bridge.php';

final class Affronter_Claude_Cowork_Team_Bridge {
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		$this->init();
	}
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-cowork-team-bridge' ) ) . '" style="font-weight:700;color:#c1272d;">Öffnen</a>' );
		return $links;
	}
	public function menu() {
		affronter_claude_suite_ensure_menu();
		add_submenu_page( 'affronter-claude-suite', 'Affronter Claude Cowork & Multi-Agent Bridge', '🤝 10. Cowork Bridge', 'manage_options', 'affronter-claude-cowork-team-bridge', array( $this, 'render' ) );
	}
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'affronter-claude-cowork-team-bridge' ) && false === strpos( (string) $hook, 'affronter-claude-suite' ) ) { return; }
		wp_enqueue_style( 'affronter-claude-cowork-team-bridge', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), '1.0.0' );
	}
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		echo '<div class="wrap affc-wrap">';
		echo '<div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Claude.ai Suite #10/10</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span><span class="affc-pill affc-pill--red">🛡️ Zero-Trust</span></div>';
		echo '<h1>🤝 Affronter Claude Cowork & Multi-Agent Bridge <small>v1.0.0</small></h1><p>Verbindet Claude.ai / Cowork mit Affronter Fortress (25 Agenten), Microsoft Copilot & Google Gemini inkl. Live System-Prompt-Hook.</p></div>';
		$this->render_body();
		echo '<div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>affronter-claude-cowork-team-bridge v1.0.0 · Affronter Cloud AI-Ecosystem</span></div>';
		echo '</div>';
	}

	public function init() {
		add_filter( 'affronter_fortress_agent_system_prompt', array( $this, 'inject_cowork_protocol' ), 15, 3 );
	}
	public function inject_cowork_protocol( $system, $agent, $prompt ) {
		return $system . "\n\n[AFFRONTER CLAUDE COWORK PROTOCOL]: Structure handovers cleanly so Claude.ai, Microsoft Copilot, and Gemini agents can verify facts ([BELEGT] vs [OFFEN]) without repeating work or leaking secrets.";
	}
	public function render_body() {
		$fortress_on = class_exists( 'Affronter_Fortress_Ops' );
		$suite       = apply_filters( 'affronter_claude_suite_plugins', array() );
		$handover    = wp_json_encode( array(
			'protocol' => 'affronter-claude-cowork-bridge/1.0',
			'ecosystem' => 'Affronter Cloud AI-Ecosystem (affronter-group.com)',
			'fortress_detected' => $fortress_on,
			'fortress_version'  => defined( 'AFFRONTER_FORTRESS_VERSION' ) ? AFFRONTER_FORTRESS_VERSION : 'standalone',
			'claude_suite_active_count' => count( $suite ),
			'cooperating_ais' => array( 'Claude.ai / Claude Code', 'Google Gemini / Antigravity', 'Microsoft Copilot Studio', 'OpenAI' ),
			'generated_utc' => gmdate( 'c' ),
		), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		echo '<div class="affc-grid">';
		echo '<article class="affc-card"><h2>🤝 Multi-AI Cowork Status</h2><table class="affc-table"><tr><th>Komponente</th><th>Status</th></tr>';
		echo '<tr><td>Affronter Fortress Core</td><td>' . ( $fortress_on ? '✅ Verbunden (v' . esc_html( AFFRONTER_FORTRESS_VERSION ) . ')' : 'ℹ️ Standalone-Modus' ) . '</td></tr>';
		echo '<tr><td>Aktive Claude.ai Suite Plugins</td><td><strong>' . count( $suite ) . ' / 10</strong></td></tr>';
		echo '<tr><td>Fortress System-Prompt Hook</td><td>✅ Aktiv (<code>affronter_fortress_agent_system_prompt</code>)</td></tr></table></article>';
		echo '<article class="affc-card"><h2>📡 Live Cowork Handover Manifest</h2><pre class="affc-pre">' . esc_html( $handover ) . '</pre></article>';
		echo '</div>';
	}

}
add_action( 'plugins_loaded', array( 'Affronter_Claude_Cowork_Team_Bridge', 'instance' ) );
