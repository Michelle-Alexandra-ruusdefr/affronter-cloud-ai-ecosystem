<?php
/**
 * Plugin Name:       Affronter Claude.ai Projects Knowledge Exporter
 * Plugin URI:        https://affronter-group.com/
 * Description:       Exportiert WordPress-Beiträge & Seiten im Anthropic <documents>-XML-Format inkl. Token-Schätzung & Secret-Redaktion für Claude.ai Projects.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-claude-projects-sync
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/bridge.php';

final class Affronter_Claude_Projects_Sync {
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		$this->init();
	}
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-projects-sync' ) ) . '" style="font-weight:700;color:#c1272d;">Öffnen</a>' );
		return $links;
	}
	public function menu() {
		affronter_claude_suite_ensure_menu();
		add_submenu_page( 'affronter-claude-suite', 'Affronter Claude.ai Projects Knowledge Exporter', '📚 3. Projects Sync', 'manage_options', 'affronter-claude-projects-sync', array( $this, 'render' ) );
	}
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'affronter-claude-projects-sync' ) && false === strpos( (string) $hook, 'affronter-claude-suite' ) ) { return; }
		wp_enqueue_style( 'affronter-claude-projects-sync', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), '1.0.0' );
	}
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		echo '<div class="wrap affc-wrap">';
		echo '<div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Claude.ai Suite #3/10</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span><span class="affc-pill affc-pill--red">🛡️ Zero-Trust</span></div>';
		echo '<h1>📚 Affronter Claude.ai Projects Knowledge Exporter <small>v1.0.0</small></h1><p>Exportiert WordPress-Beiträge & Seiten im Anthropic <documents>-XML-Format inkl. Token-Schätzung & Secret-Redaktion für Claude.ai Projects.</p></div>';
		$this->render_body();
		echo '<div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>affronter-claude-projects-sync v1.0.0 · Affronter Cloud AI-Ecosystem</span></div>';
		echo '</div>';
	}

	public function init() {}
	public function render_body() {
		$limit = isset( $_POST['limit'] ) ? max( 1, min( 50, absint( $_POST['limit'] ) ) ) : 15;
		$ptype = isset( $_POST['ptype'] ) && in_array( $_POST['ptype'], array( 'post', 'page', 'both' ), true ) ? $_POST['ptype'] : 'both';
		$types = ( 'both' === $ptype ) ? array( 'post', 'page' ) : array( $ptype );
		$posts = get_posts( array( 'post_type' => $types, 'post_status' => 'publish', 'numberposts' => $limit, 'orderby' => 'modified', 'order' => 'DESC' ) );
		$xml   = "<documents>\n";
		$words = 0;
		foreach ( $posts as $idx => $p ) {
			$clean = affc_proj_redact( wp_strip_all_tags( (string) $p->post_content ) );
			$words += str_word_count( $clean );
			$xml .= '  <document index="' . ( $idx + 1 ) . "\">\n"
				. '    <source>' . esc_html( get_permalink( $p ) ) . "</source>\n"
				. '    <title>' . esc_html( $p->post_title ) . "</title>\n"
				. "    <document_content>\n" . esc_html( substr( $clean, 0, 4000 ) ) . "\n    </document_content>\n"
				. "  </document>\n";
		}
		$xml .= "</documents>\n";
		$tokens = (int) round( $words * 1.35 );
		echo '<div class="affc-grid">';
		echo '<article class="affc-card"><h2>📚 Claude.ai Project Knowledge Export</h2><form method="post">';
		echo '<div class="affc-field"><label>Inhaltstyp</label><select name="ptype"><option value="both"' . selected( $ptype, 'both', false ) . '>Beiträge &amp; Seiten</option><option value="post"' . selected( $ptype, 'post', false ) . '>Nur Beiträge</option><option value="page"' . selected( $ptype, 'page', false ) . '>Nur Seiten</option></select></div>';
		echo '<div class="affc-field"><label>Anzahl Dokumente (1–50)</label><input type="number" name="limit" value="' . (int) $limit . '" min="1" max="50"></div>';
		echo '<button class="button button-primary" type="submit">🔄 XML-Wissenspaket generieren</button></form>';
		echo '<p style="margin-top:12px;"><span class="affc-chip">Dokumente: ' . count( $posts ) . '</span><span class="affc-chip">Wörter: ' . number_format( $words, 0, ',', '.' ) . '</span><span class="affc-chip">~' . number_format( $tokens, 0, ',', '.' ) . ' Tokens (200K Context Ready)</span></p></article>';
		echo '<article class="affc-card"><h2>🧾 Anthropic &lt;documents&gt; Export (Zero-Secrets)</h2><pre class="affc-pre">' . esc_html( $xml ) . '</pre></article>';
		echo '</div>';
	}

}
add_action( 'plugins_loaded', array( 'Affronter_Claude_Projects_Sync', 'instance' ) );
