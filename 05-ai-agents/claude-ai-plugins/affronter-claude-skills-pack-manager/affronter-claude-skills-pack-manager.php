<?php
/**
 * Plugin Name:       Affronter Claude.ai Skills & XML Prompt Library
 * Plugin URI:        https://affronter-group.com/
 * Description:       Verwaltet XML-strukturierte Claude.ai Enterprise Skills (<role>, <rules>, <output_format>) mit 6 vorinstallierten Affronter-Skills.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-claude-skills-pack-manager
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/bridge.php';

final class Affronter_Claude_Skills_Pack_Manager {
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		$this->init();
	}
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-skills-pack-manager' ) ) . '" style="font-weight:700;color:#c1272d;">Öffnen</a>' );
		return $links;
	}
	public function menu() {
		affronter_claude_suite_ensure_menu();
		add_submenu_page( 'affronter-claude-suite', 'Affronter Claude.ai Skills & XML Prompt Library', '📜 9. Claude Skills', 'manage_options', 'affronter-claude-skills-pack-manager', array( $this, 'render' ) );
	}
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'affronter-claude-skills-pack-manager' ) && false === strpos( (string) $hook, 'affronter-claude-suite' ) ) { return; }
		wp_enqueue_style( 'affronter-claude-skills-pack-manager', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), '1.0.0' );
	}
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		echo '<div class="wrap affc-wrap">';
		echo '<div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Claude.ai Suite #9/10</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span><span class="affc-pill affc-pill--red">🛡️ Zero-Trust</span></div>';
		echo '<h1>📜 Affronter Claude.ai Skills & XML Prompt Library <small>v1.0.0</small></h1><p>Verwaltet XML-strukturierte Claude.ai Enterprise Skills (<role>, <rules>, <output_format>) mit 6 vorinstallierten Affronter-Skills.</p></div>';
		$this->render_body();
		echo '<div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>affronter-claude-skills-pack-manager v1.0.0 · Affronter Cloud AI-Ecosystem</span></div>';
		echo '</div>';
	}

	public function init() {}
	public function render_body() {
		$skills = array(
			'owasp-guardian' => array( 'name' => '🛡️ OWASP WordPress Guardian', 'xml' => "<role>Senior WordPress & OWASP Top 10:2021 Security Architect</role>\n<rules>Enforce nonces, current_user_can(), wpdb->prepare(), esc_html(), SSRF allowlists and zero secrets.</rules>\n<output_format>Evidence [BELEGT] | Risks | Minimal Rollback-Aware Diff | Status (RELEASE/NO-GO)</output_format>" ),
			'dsgvo-eu-ai'    => array( 'name' => '⚖️ DSGVO, § 5 DDG & EU AI Act Prüfer', 'xml' => "<role>EU Privacy & AI Act Compliance Counsel</role>\n<rules>Verify GDPR Art. 13/28/32/44, § 5 DDG, TDDDG, EU AI Act Art. 50. Binding HQ for AI-Development GmbH: Leopoldstraße 2–8, 32051 Herford, Deutschland.</rules>" ),
			'mars-copy'      => array( 'name' => '🪐 Mars Cosmetics Luxury Copywriter', 'xml' => "<role>Luxury Brand Copywriter for Affronter II | Mars Cosmetics and Perfumes</role>\n<rules>Create multilingual editorial fragrance & cosmetics copy (DE/EN/FR/IT/ES) with strict entity separation.</rules>" ),
			'mcp-architect'  => array( 'name' => '🔌 12k MCP & Automation Architect', 'xml' => "<role>Principal MCP & Distributed Connector Architect</role>\n<rules>Design sharded JSON.gz catalogs (5k->12k connectors), Bearer Zero-Trust auth, and Zapier/Slack-killer event pipelines.</rules>" ),
			'devops-gate'    => array( 'name' => '🐙 GitHub 16-Folder Release Manager', 'xml' => "<role>Release Operations Engineer</role>\n<rules>Maintain 16-folder affronter-cloud-ai-ecosystem standards, SHA-256 checksums, [BELEGT] labels, and Verlauf tables.</rules>" ),
			'exec-brief'     => array( 'name' => '🎙️ Executive Mars-Sol Briefing Host', 'xml' => "<role>Executive Operations Narrator (Mars Sol 104.8)</role>\n<rules>Summarize site KPIs, AI-bot traffic, and security grade in crisp 60-second audio-ready German scripts.</rules>" ),
		);
		$sel = isset( $_GET['skill'] ) && isset( $skills[ $_GET['skill'] ] ) ? sanitize_key( $_GET['skill'] ) : 'owasp-guardian';
		echo '<div class="affc-grid">';
		echo '<article class="affc-card"><h2>📜 6 Affronter Claude.ai Enterprise Skills</h2><table class="affc-table"><tr><th>Skill</th><th>Aktion</th></tr>';
		foreach ( $skills as $k => $sk ) {
			echo '<tr><td><strong>' . esc_html( $sk['name'] ) . '</strong></td><td><a class="button button-small' . ( $k === $sel ? ' button-primary' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-skills-pack-manager&skill=' . $k ) ) . '">XML anzeigen</a></td></tr>';
		}
		echo '</table></article>';
		echo '<article class="affc-card"><h2>🟠 ' . esc_html( $skills[ $sel ]['name'] ) . '</h2><pre class="affc-pre">' . esc_html( $skills[ $sel ]['xml'] ) . '</pre></article>';
		echo '</div>';
	}

}
add_action( 'plugins_loaded', array( 'Affronter_Claude_Skills_Pack_Manager', 'instance' ) );
