<?php
/**
 * Plugin Name:       Affronter Claude Extended Thinking Console
 * Plugin URI:        https://affronter-group.com/
 * Description:       Direkte Anthropic Messages API Konsole (SSRF-geschützt auf api.anthropic.com, AES-256-GCM Key-Vault) mit Extended-Thinking Budget & Trace-Viewer.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-claude-extended-thinking
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/bridge.php';

final class Affronter_Claude_Extended_Thinking {
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		$this->init();
	}
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-extended-thinking' ) ) . '" style="font-weight:700;color:#c1272d;">Öffnen</a>' );
		return $links;
	}
	public function menu() {
		affronter_claude_suite_ensure_menu();
		add_submenu_page( 'affronter-claude-suite', 'Affronter Claude Extended Thinking Console', '🧠 5. Extended Thinking', 'manage_options', 'affronter-claude-extended-thinking', array( $this, 'render' ) );
	}
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'affronter-claude-extended-thinking' ) && false === strpos( (string) $hook, 'affronter-claude-suite' ) ) { return; }
		wp_enqueue_style( 'affronter-claude-extended-thinking', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), '1.0.0' );
	}
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		echo '<div class="wrap affc-wrap">';
		echo '<div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Claude.ai Suite #5/10</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span><span class="affc-pill affc-pill--red">🛡️ Zero-Trust</span></div>';
		echo '<h1>🧠 Affronter Claude Extended Thinking Console <small>v1.0.0</small></h1><p>Direkte Anthropic Messages API Konsole (SSRF-geschützt auf api.anthropic.com, AES-256-GCM Key-Vault) mit Extended-Thinking Budget & Trace-Viewer.</p></div>';
		$this->render_body();
		echo '<div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>affronter-claude-extended-thinking v1.0.0 · Affronter Cloud AI-Ecosystem</span></div>';
		echo '</div>';
	}

	const OPT_KEY = 'affc_think_key_v1';
	public function init() {}
	public function render_body() {
		$out_thinking = ''; $out_text = ''; $err = '';
		if ( isset( $_POST['affc_save_key'] ) && check_admin_referer( 'affc_think_key' ) && current_user_can( 'manage_options' ) ) {
			$raw_key = trim( (string) wp_unslash( $_POST['anthropic_key'] ?? '' ) );
			if ( $raw_key ) {
				$enc = affc_think_encrypt( $raw_key );
				if ( ! is_wp_error( $enc ) ) { update_option( self::OPT_KEY, $enc, false ); echo '<div class="notice notice-success"><p>Anthropic API-Key AES-256-GCM verschlüsselt gespeichert.</p></div>'; }
			}
		}
		if ( isset( $_POST['affc_run_think'] ) && check_admin_referer( 'affc_think_run' ) && current_user_can( 'manage_options' ) ) {
			$api_key = affc_think_decrypt( get_option( self::OPT_KEY, '' ) );
			$prompt  = sanitize_textarea_field( wp_unslash( $_POST['prompt'] ?? '' ) );
			$budget  = max( 1024, min( 16000, absint( $_POST['budget'] ?? 4096 ) ) );
			$model   = sanitize_text_field( wp_unslash( $_POST['model'] ?? 'claude-sonnet-4-20250514' ) );
			if ( ! $api_key ) { $err = 'Bitte zuerst deinen Anthropic API-Key oben verschlüsselt speichern.'; }
			elseif ( '' === $prompt ) { $err = 'Bitte einen Prompt eingeben.'; }
			else {
				$resp = wp_safe_remote_post( 'https://api.anthropic.com/v1/messages', array(
					'timeout' => 60,
					'headers' => array(
						'x-api-key' => $api_key,
						'anthropic-version' => '2023-06-01',
						'content-type' => 'application/json',
					),
					'body' => wp_json_encode( array(
						'model' => $model,
						'max_tokens' => $budget + 2048,
						'thinking' => array( 'type' => 'enabled', 'budget_tokens' => $budget ),
						'messages' => array( array( 'role' => 'user', 'content' => $prompt ) ),
					) ),
				) );
				if ( is_wp_error( $resp ) ) { $err = $resp->get_error_message(); }
				else {
					$code = (int) wp_remote_retrieve_response_code( $resp );
					$data = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
					if ( $code >= 200 && $code < 300 && is_array( $data ) && ! empty( $data['content'] ) ) {
						foreach ( $data['content'] as $blk ) {
							if ( 'thinking' === ( $blk['type'] ?? '' ) ) { $out_thinking .= ( $blk['thinking'] ?? '' ) . "\n"; }
							elseif ( 'text' === ( $blk['type'] ?? '' ) ) { $out_text .= ( $blk['text'] ?? '' ) . "\n"; }
						}
					} else {
						$err = 'Anthropic HTTP ' . $code . ': ' . sanitize_text_field( (string) ( $data['error']['message'] ?? 'Unbekannter Fehler' ) );
					}
				}
			}
		}
		$has_key = (bool) get_option( self::OPT_KEY, '' );
		echo '<div class="affc-grid">';
		echo '<article class="affc-card"><h2>🔐 Anthropic API Vault (SSRF-Locked)</h2><form method="post">';
		wp_nonce_field( 'affc_think_key' );
		echo '<div class="affc-field"><label>Anthropic API-Key (' . ( $has_key ? '✅ verschlüsselt hinterlegt' : 'noch nicht gesetzt' ) . ')</label><input type="password" name="anthropic_key" autocomplete="new-password" placeholder="sk-ant-..."></div>';
		echo '<button class="button" name="affc_save_key" value="1">🔐 Key verschlüsselt speichern</button></form>';
		echo '<hr><form method="post">';
		wp_nonce_field( 'affc_think_run' );
		echo '<div class="affc-field"><label>Modell</label><select name="model"><option value="claude-sonnet-4-20250514">Claude Sonnet 4</option><option value="claude-opus-4-20250514">Claude Opus 4</option></select></div>';
		echo '<div class="affc-field"><label>Thinking Budget Tokens (1.024–16.000)</label><input type="number" name="budget" value="4096" min="1024" max="16000"></div>';
		echo '<div class="affc-field"><label>Architektur- oder Security-Aufgabe</label><textarea name="prompt" rows="5" placeholder="Analysiere unsere Zero-Trust Architektur für affronter-group.com …"></textarea></div>';
		echo '<button class="button button-primary" name="affc_run_think" value="1">🧠 Extended Thinking starten</button></form></article>';
		echo '<article class="affc-card"><h2>💡 Ergebnis &amp; Reasoning Trace</h2>';
		if ( $err ) { echo '<div class="notice notice-error inline"><p>' . esc_html( $err ) . '</p></div>'; }
		if ( $out_thinking ) { echo '<details style="margin-bottom:10px;"><summary style="cursor:pointer;font-weight:700;">🧠 Thinking Trace aufklappen</summary><pre class="affc-pre">' . esc_html( $out_thinking ) . '</pre></details>'; }
		echo '<pre class="affc-pre">' . esc_html( $out_text ?: 'Noch keine Antwort angefordert. Starte links eine Extended-Thinking-Anfrage.' ) . '</pre></article>';
		echo '</div>';
	}

}
add_action( 'plugins_loaded', array( 'Affronter_Claude_Extended_Thinking', 'instance' ) );
