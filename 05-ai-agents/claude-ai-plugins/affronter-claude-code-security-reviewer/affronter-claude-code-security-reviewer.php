<?php
/**
 * Plugin Name:       Affronter Claude Code & OWASP Security Reviewer
 * Plugin URI:        https://affronter-group.com/
 * Description:       Generiert fertige CLAUDE.md Sicherheits- & OWASP Top 10:2021 Review-Dateien für installierte WordPress-Plugins & Themes (Zero-Secrets).
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-claude-code-security-reviewer
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/bridge.php';

final class Affronter_Claude_Code_Security_Reviewer {
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		$this->init();
	}
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-code-security-reviewer' ) ) . '" style="font-weight:700;color:#c1272d;">Öffnen</a>' );
		return $links;
	}
	public function menu() {
		affronter_claude_suite_ensure_menu();
		add_submenu_page( 'affronter-claude-suite', 'Affronter Claude Code & OWASP Security Reviewer', '🛡️ 7. Claude Code Audit', 'manage_options', 'affronter-claude-code-security-reviewer', array( $this, 'render' ) );
	}
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'affronter-claude-code-security-reviewer' ) && false === strpos( (string) $hook, 'affronter-claude-suite' ) ) { return; }
		wp_enqueue_style( 'affronter-claude-code-security-reviewer', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), '1.0.0' );
	}
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		echo '<div class="wrap affc-wrap">';
		echo '<div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Claude.ai Suite #7/10</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span><span class="affc-pill affc-pill--red">🛡️ Zero-Trust</span></div>';
		echo '<h1>🛡️ Affronter Claude Code & OWASP Security Reviewer <small>v1.0.0</small></h1><p>Generiert fertige CLAUDE.md Sicherheits- & OWASP Top 10:2021 Review-Dateien für installierte WordPress-Plugins & Themes (Zero-Secrets).</p></div>';
		$this->render_body();
		echo '<div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>affronter-claude-code-security-reviewer v1.0.0 · Affronter Cloud AI-Ecosystem</span></div>';
		echo '</div>';
	}

	public function init() {}
	public function render_body() {
		if ( ! function_exists( 'get_plugins' ) ) { require_once ABSPATH . 'wp-admin/includes/plugin.php'; }
		$plugins = get_plugins();
		$theme   = wp_get_theme();
		$claude_md = "# CLAUDE.md — Affronter WordPress Zero-Trust Security Policy\n\n"
			. "## Vendor & Governance\n"
			. "- Organization: Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Deutschland\n"
			. "- WordPress: " . get_bloginfo( 'version' ) . " | PHP: " . PHP_VERSION . " | Theme: " . $theme->get( 'Name' ) . "\n"
			. "- Installed Plugins: " . count( $plugins ) . "\n\n"
			. "## Mandatory OWASP Top 10:2021 Review Rules for Claude Code\n"
			. "1. Every admin action, AJAX handler & REST route MUST verify `current_user_can()` and CSRF nonces.\n"
			. "2. All SQL queries MUST use `\$wpdb->prepare()`. Never concatenate user input into SQL.\n"
			. "3. Escape all output contextually (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`).\n"
			. "4. External HTTP requests MUST use `wp_safe_remote_*` with strict HTTPS host allowlists (SSRF guard).\n"
			. "5. NEVER commit API keys, Bearer tokens, private keys, or personal emails.\n"
			. "6. Always run `php -l` on every modified PHP file before proposing a merge.\n";
		echo '<div class="affc-grid">';
		echo '<article class="affc-card"><h2>🛡️ Umgebungs-Überblick für Claude Code</h2><table class="affc-table"><tr><th>Parameter</th><th>Wert</th></tr>';
		echo '<tr><td>WordPress / PHP</td><td>' . esc_html( get_bloginfo( 'version' ) . ' / PHP ' . PHP_VERSION ) . '</td></tr>';
		echo '<tr><td>Aktives Theme</td><td>' . esc_html( $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) ) . '</td></tr>';
		echo '<tr><td>Plugins gesamt</td><td>' . count( $plugins ) . '</td></tr>';
		echo '<tr><td>DISALLOW_FILE_EDIT</td><td>' . ( ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) ? '✅ Aktiv' : '⚠️ Aus' ) . '</td></tr></table></article>';
		echo '<article class="affc-card"><h2>📄 Fertige CLAUDE.md (Copy &amp; Drop ins Repo)</h2><pre class="affc-pre">' . esc_html( $claude_md ) . '</pre></article>';
		echo '</div>';
	}

}
add_action( 'plugins_loaded', array( 'Affronter_Claude_Code_Security_Reviewer', 'instance' ) );
