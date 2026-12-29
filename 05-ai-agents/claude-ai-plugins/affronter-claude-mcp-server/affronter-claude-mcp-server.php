<?php
/**
 * Plugin Name:       Affronter Claude.ai MCP Server & Connector
 * Plugin URI:        https://affronter-group.com/
 * Description:       Zero-Trust WordPress MCP Server (/wp-json/affronter-claude-mcp/v1/tools) für Claude.ai, Claude Desktop & Claude Code inkl. Config-Generator.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-claude-mcp-server
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/bridge.php';

final class Affronter_Claude_MCP_Server {
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		$this->init();
	}
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-mcp-server' ) ) . '" style="font-weight:700;color:#c1272d;">Öffnen</a>' );
		return $links;
	}
	public function menu() {
		affronter_claude_suite_ensure_menu();
		add_submenu_page( 'affronter-claude-suite', 'Affronter Claude.ai MCP Server & Connector', '🔌 1. MCP Server', 'manage_options', 'affronter-claude-mcp-server', array( $this, 'render' ) );
	}
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'affronter-claude-mcp-server' ) && false === strpos( (string) $hook, 'affronter-claude-suite' ) ) { return; }
		wp_enqueue_style( 'affronter-claude-mcp-server', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), '1.0.0' );
	}
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		echo '<div class="wrap affc-wrap">';
		echo '<div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Claude.ai Suite #1/10</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span><span class="affc-pill affc-pill--red">🛡️ Zero-Trust</span></div>';
		echo '<h1>🔌 Affronter Claude.ai MCP Server & Connector <small>v1.0.0</small></h1><p>Zero-Trust WordPress MCP Server (/wp-json/affronter-claude-mcp/v1/tools) für Claude.ai, Claude Desktop & Claude Code inkl. Config-Generator.</p></div>';
		$this->render_body();
		echo '<div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>affronter-claude-mcp-server v1.0.0 · Affronter Cloud AI-Ecosystem</span></div>';
		echo '</div>';
	}

	public function init() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}
	public function register_routes() {
		register_rest_route( 'affronter-claude-mcp/v1', '/tools', array(
			'methods' => 'GET',
			'callback' => array( $this, 'rest_list_tools' ),
			'permission_callback' => function() { return current_user_can( 'manage_options' ); },
		) );
		register_rest_route( 'affronter-claude-mcp/v1', '/call', array(
			'methods' => 'POST',
			'callback' => array( $this, 'rest_call_tool' ),
			'permission_callback' => function() { return current_user_can( 'manage_options' ); },
		) );
	}
	public function rest_list_tools() {
		return rest_ensure_response( array(
			'server' => 'affronter-claude-mcp-server',
			'version' => '1.0.0',
			'tools' => array(
				array( 'name' => 'wp_site_summary', 'description' => 'Read-only WordPress site stats & active plugin count (zero secrets).' ),
				array( 'name' => 'wp_recent_posts', 'description' => 'List latest 10 published posts with title, URL and modified date.' ),
				array( 'name' => 'wp_active_plugins', 'description' => 'List active WordPress plugin slugs.' ),
			),
		) );
	}
	public function rest_call_tool( $request ) {
		$params = $request->get_json_params();
		$tool   = sanitize_key( is_array( $params ) && isset( $params['tool'] ) ? $params['tool'] : 'wp_site_summary' );
		if ( 'wp_recent_posts' === $tool ) {
			$posts = get_posts( array( 'numberposts' => 10, 'post_status' => 'publish' ) );
			$out = array_map( function( $p ) { return array( 'id' => (int) $p->ID, 'title' => $p->post_title, 'url' => get_permalink( $p ), 'modified' => $p->post_modified_gmt ); }, $posts );
			return rest_ensure_response( array( 'tool' => $tool, 'result' => $out ) );
		}
		if ( 'wp_active_plugins' === $tool ) {
			return rest_ensure_response( array( 'tool' => $tool, 'result' => array_values( (array) get_option( 'active_plugins', array() ) ) ) );
		}
		return rest_ensure_response( array(
			'tool' => 'wp_site_summary',
			'result' => array(
				'site' => get_bloginfo( 'name' ),
				'url' => home_url( '/' ),
				'wp_version' => get_bloginfo( 'version' ),
				'php' => PHP_VERSION,
				'posts' => (int) wp_count_posts( 'post' )->publish,
				'pages' => (int) wp_count_posts( 'page' )->publish,
			),
		) );
	}
	public function render_body() {
		$tools_url = rest_url( 'affronter-claude-mcp/v1/tools' );
		$call_url  = rest_url( 'affronter-claude-mcp/v1/call' );
		$cfg = wp_json_encode( array(
			'mcpServers' => array(
				'affronter-wordpress' => array(
					'transport' => 'http-json',
					'tools_endpoint' => $tools_url,
					'call_endpoint'  => $call_url,
					'headers' => array( 'Authorization' => 'Bearer <SET_WP_APPLICATION_PASSWORD_OR_TOKEN>' ),
				),
			),
		), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		echo '<div class="affc-grid">';
		echo '<article class="affc-card"><h2>🔌 Aktive MCP-Endpunkte (Zero-Trust)</h2><p>Beide Endpunkte sind serverseitig durch <code>manage_options</code> geschützt (keine unauthentifizierten Leaks):</p>';
		echo '<table class="affc-table"><tr><th>Endpunkt</th><th>Methode</th><th>Zweck</th></tr>';
		echo '<tr><td><code>' . esc_html( $tools_url ) . '</code></td><td>GET</td><td>Tool-Katalog für Claude.ai / Desktop</td></tr>';
		echo '<tr><td><code>' . esc_html( $call_url ) . '</code></td><td>POST</td><td>Read-Only Tool-Ausführung</td></tr></table></article>';
		echo '<article class="affc-card"><h2>📋 claude_desktop_config.json (Vorlage)</h2><p>Füge dein WordPress-Application-Password oder Bearer-Token lokal im Client ein — niemals im Repository speichern:</p><pre class="affc-pre">' . esc_html( $cfg ) . '</pre></article>';
		echo '</div>';
	}

}
add_action( 'plugins_loaded', array( 'Affronter_Claude_MCP_Server', 'instance' ) );
