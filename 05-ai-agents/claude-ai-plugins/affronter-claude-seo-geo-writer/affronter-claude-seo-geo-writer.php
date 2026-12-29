<?php
/**
 * Plugin Name:       Affronter Claude.ai SEO, GEO & Editorial Assistant
 * Plugin URI:        https://affronter-group.com/
 * Description:       WP-Editor Metabox & Studio für SEO-Titel (<=60), Meta-Descriptions (<=155), FAQ-JSON-LD & AI-Search (GEO/AEO) Claude-Prompts.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-claude-seo-geo-writer
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/bridge.php';

final class Affronter_Claude_SEO_GEO_Writer {
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		$this->init();
	}
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-seo-geo-writer' ) ) . '" style="font-weight:700;color:#c1272d;">Öffnen</a>' );
		return $links;
	}
	public function menu() {
		affronter_claude_suite_ensure_menu();
		add_submenu_page( 'affronter-claude-suite', 'Affronter Claude.ai SEO, GEO & Editorial Assistant', '📈 6. SEO & GEO Writer', 'manage_options', 'affronter-claude-seo-geo-writer', array( $this, 'render' ) );
	}
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'affronter-claude-seo-geo-writer' ) && false === strpos( (string) $hook, 'affronter-claude-suite' ) ) { return; }
		wp_enqueue_style( 'affronter-claude-seo-geo-writer', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), '1.0.0' );
	}
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		echo '<div class="wrap affc-wrap">';
		echo '<div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Claude.ai Suite #6/10</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span><span class="affc-pill affc-pill--red">🛡️ Zero-Trust</span></div>';
		echo '<h1>📈 Affronter Claude.ai SEO, GEO & Editorial Assistant <small>v1.0.0</small></h1><p>WP-Editor Metabox & Studio für SEO-Titel (<=60), Meta-Descriptions (<=155), FAQ-JSON-LD & AI-Search (GEO/AEO) Claude-Prompts.</p></div>';
		$this->render_body();
		echo '<div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>affronter-claude-seo-geo-writer v1.0.0 · Affronter Cloud AI-Ecosystem</span></div>';
		echo '</div>';
	}

	public function init() {
		add_action( 'add_meta_boxes', array( $this, 'register_metabox' ) );
	}
	public function register_metabox() {
		add_meta_box( 'affc_seo_geo_box', '🟠 Affronter Claude.ai SEO & GEO Check', array( $this, 'render_metabox' ), array( 'post', 'page' ), 'side' );
	}
	public function render_metabox( $post ) {
		$tlen = function_exists( 'mb_strlen' ) ? mb_strlen( $post->post_title ) : strlen( $post->post_title );
		$wcnt = str_word_count( wp_strip_all_tags( (string) $post->post_content ) );
		echo '<p><strong>Titel-Länge:</strong> ' . (int) $tlen . ' / 60 Zeichen ' . ( $tlen <= 60 ? '✅' : '⚠️' ) . '</p>';
		echo '<p><strong>Wortanzahl:</strong> ' . (int) $wcnt . ' Wörter</p>';
		echo '<p><a class="button button-small" href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-seo-geo-writer&post_id=' . (int) $post->ID ) ) . '">Claude SEO/GEO Prompt öffnen →</a></p>';
	}
	public function render_body() {
		$posts = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 25 ) );
		$pid   = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : ( ! empty( $posts[0] ) ? (int) $posts[0]->ID : 0 );
		$cur   = $pid ? get_post( $pid ) : null;
		$prompt = $cur ? "<task>Erstelle ein vollständiges SEO + GEO/AEO Pack für WordPress (Yoast/Rank Math kompatibel).</task>\n<rules>\n- SEO Titel <= 60 Zeichen\n- Meta Description <= 155 Zeichen\n- 3 präzise FAQ-Blöcke (Schema.org FAQPage JSON-LD)\n- Klare Zitierfähigkeit für Claude, Perplexity & Gemini AI Overviews\n</rules>\n<article_title>" . $cur->post_title . "</article_title>\n<excerpt>" . substr( affc_seo_redact( wp_strip_all_tags( (string) $cur->post_content ) ), 0, 1200 ) . "</excerpt>" : 'Noch kein Beitrag vorhanden.';
		echo '<div class="affc-grid">';
		echo '<article class="affc-card"><h2>📈 Live SEO-Titel-Audit (letzte 25 Inhalte)</h2><table class="affc-table"><tr><th>Beitrag</th><th>Zeichen</th><th>Status</th><th>Aktion</th></tr>';
		foreach ( array_slice( $posts, 0, 12 ) as $p ) {
			$l = function_exists( 'mb_strlen' ) ? mb_strlen( $p->post_title ) : strlen( $p->post_title );
			echo '<tr><td>' . esc_html( $p->post_title ) . '</td><td>' . (int) $l . '</td><td>' . ( $l <= 60 ? '✅ OK' : '⚠️ >60' ) . '</td><td><a class="button button-small" href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-seo-geo-writer&post_id=' . (int) $p->ID ) ) . '">Prompt</a></td></tr>';
		}
		echo '</table></article>';
		echo '<article class="affc-card"><h2>🟠 Fertiger Claude.ai XML SEO/GEO-Prompt</h2><pre class="affc-pre">' . esc_html( $prompt ) . '</pre></article>';
		echo '</div>';
	}

}
add_action( 'plugins_loaded', array( 'Affronter_Claude_SEO_GEO_Writer', 'instance' ) );
