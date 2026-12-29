<?php
/**
 * Plugin Name:       Affronter Claude.ai Artifacts Embed Studio
 * Plugin URI:        https://affronter-group.com/
 * Description:       Speichert und bettet interaktive Claude.ai Artifacts (HTML/SVG/Diagrams) sicher per Shortcode [claude_artifact id="..."] im Sandbox-Iframe ein.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-claude-artifacts-studio
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/bridge.php';

final class Affronter_Claude_Artifacts_Studio {
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		$this->init();
	}
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-artifacts-studio' ) ) . '" style="font-weight:700;color:#c1272d;">Öffnen</a>' );
		return $links;
	}
	public function menu() {
		affronter_claude_suite_ensure_menu();
		add_submenu_page( 'affronter-claude-suite', 'Affronter Claude.ai Artifacts Embed Studio', '🎨 2. Artifacts Studio', 'manage_options', 'affronter-claude-artifacts-studio', array( $this, 'render' ) );
	}
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'affronter-claude-artifacts-studio' ) && false === strpos( (string) $hook, 'affronter-claude-suite' ) ) { return; }
		wp_enqueue_style( 'affronter-claude-artifacts-studio', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), '1.0.0' );
	}
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		echo '<div class="wrap affc-wrap">';
		echo '<div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Claude.ai Suite #2/10</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span><span class="affc-pill affc-pill--red">🛡️ Zero-Trust</span></div>';
		echo '<h1>🎨 Affronter Claude.ai Artifacts Embed Studio <small>v1.0.0</small></h1><p>Speichert und bettet interaktive Claude.ai Artifacts (HTML/SVG/Diagrams) sicher per Shortcode [claude_artifact id="..."] im Sandbox-Iframe ein.</p></div>';
		$this->render_body();
		echo '<div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>affronter-claude-artifacts-studio v1.0.0 · Affronter Cloud AI-Ecosystem</span></div>';
		echo '</div>';
	}

	const OPT = 'affc_artifacts_v1';
	public function init() {
		add_shortcode( 'claude_artifact', array( $this, 'shortcode' ) );
	}
	public function shortcode( $atts ) {
		$a   = shortcode_atts( array( 'id' => '', 'height' => '520' ), $atts, 'claude_artifact' );
		$id  = sanitize_key( $a['id'] );
		$all = get_option( self::OPT, array() );
		if ( ! is_array( $all ) || empty( $all[ $id ] ) ) { return ''; }
		$h = max( 180, min( 1400, absint( $a['height'] ) ) );
		$srcdoc = (string) $all[ $id ]['html'];
		return '<div class="affc-artifact-box" style="border:1px solid #cbd5e1;border-radius:12px;overflow:hidden;margin:16px 0;"><iframe title="' . esc_attr( $all[ $id ]['title'] ) . '" sandbox="allow-scripts" loading="lazy" style="width:100%;height:' . (int) $h . 'px;border:0;" srcdoc="' . esc_attr( $srcdoc ) . '"></iframe></div>';
	}
	public function render_body() {
		$all = get_option( self::OPT, array() );
		if ( ! is_array( $all ) ) { $all = array(); }
		if ( isset( $_POST['affc_art_save'] ) && check_admin_referer( 'affc_art_save_nonce' ) && current_user_can( 'manage_options' ) ) {
			$id    = sanitize_key( wp_unslash( $_POST['art_id'] ?? '' ) );
			$title = sanitize_text_field( wp_unslash( $_POST['art_title'] ?? 'Claude Artifact' ) );
			$html  = (string) wp_unslash( $_POST['art_html'] ?? '' );
			if ( ! $id ) { $id = 'artifact-' . substr( md5( $title . time() ), 0, 8 ); }
			$all[ $id ] = array( 'id' => $id, 'title' => $title, 'html' => $html, 'updated' => gmdate( 'c' ) );
			update_option( self::OPT, $all, false );
			echo '<div class="notice notice-success"><p>Artifact <code>' . esc_html( $id ) . '</code> gespeichert! Shortcode: <code>[claude_artifact id="' . esc_attr( $id ) . '"]</code></p></div>';
		}
		if ( isset( $_POST['affc_art_del'] ) && check_admin_referer( 'affc_art_del_nonce' ) && current_user_can( 'manage_options' ) ) {
			$did = sanitize_key( wp_unslash( $_POST['del_id'] ?? '' ) );
			unset( $all[ $did ] );
			update_option( self::OPT, $all, false );
		}
		echo '<div class="affc-grid">';
		echo '<article class="affc-card"><h2>🎨 Neues Claude.ai Artifact speichern</h2><form method="post">';
		wp_nonce_field( 'affc_art_save_nonce' );
		echo '<div class="affc-field"><label>Artifact Slug-ID</label><input type="text" name="art_id" placeholder="z. B. mars-sol-rechner"></div>';
		echo '<div class="affc-field"><label>Titel</label><input type="text" name="art_title" required placeholder="Interaktives Claude.ai Artifact"></div>';
		echo '<div class="affc-field"><label>HTML / SVG Artifact Code (läuft im Sandbox-Iframe)</label><textarea name="art_html" rows="10" required placeholder="&lt;!doctype html&gt;..."></textarea></div>';
		echo '<button class="button button-primary" name="affc_art_save" value="1">💾 Artifact speichern</button></form></article>';
		echo '<article class="affc-card"><h2>📦 Gespeicherte Artifacts (' . count( $all ) . ')</h2>';
		if ( empty( $all ) ) {
			echo '<p>Noch keine Artifacts gespeichert. Kopiere ein HTML/SVG Artifact aus Claude.ai und bette es per Shortcode ein.</p>';
		} else {
			echo '<table class="affc-table"><tr><th>Titel</th><th>Shortcode</th><th>Aktion</th></tr>';
			foreach ( $all as $item ) {
				echo '<tr><td>' . esc_html( $item['title'] ) . '</td><td><code>[claude_artifact id="' . esc_attr( $item['id'] ) . '"]</code></td><td><form method="post" style="margin:0;">';
				wp_nonce_field( 'affc_art_del_nonce' );
				echo '<input type="hidden" name="del_id" value="' . esc_attr( $item['id'] ) . '"><button class="button button-small" name="affc_art_del" value="1">Löschen</button></form></td></tr>';
			}
			echo '</table>';
		}
		echo '</article></div>';
	}

}
add_action( 'plugins_loaded', array( 'Affronter_Claude_Artifacts_Studio', 'instance' ) );
