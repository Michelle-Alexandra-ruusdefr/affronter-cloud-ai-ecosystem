<?php
/**
 * Plugin Name:       Affronter Claude Prompt Caching & Cost Lab
 * Plugin URI:        https://affronter-group.com/
 * Description:       Erstellt Anthropic cache_control (ephemeral 5m/1h) System-Blöcke und berechnet die reale Kostenersparnis für Claude Opus 4, Sonnet 4 & Haiku.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-claude-prompt-cache-lab
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/bridge.php';

final class Affronter_Claude_Prompt_Cache_Lab {
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );
		$this->init();
	}
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=affronter-claude-prompt-cache-lab' ) ) . '" style="font-weight:700;color:#c1272d;">Öffnen</a>' );
		return $links;
	}
	public function menu() {
		affronter_claude_suite_ensure_menu();
		add_submenu_page( 'affronter-claude-suite', 'Affronter Claude Prompt Caching & Cost Lab', '⚡ 4. Prompt Cache Lab', 'manage_options', 'affronter-claude-prompt-cache-lab', array( $this, 'render' ) );
	}
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'affronter-claude-prompt-cache-lab' ) && false === strpos( (string) $hook, 'affronter-claude-suite' ) ) { return; }
		wp_enqueue_style( 'affronter-claude-prompt-cache-lab', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), '1.0.0' );
	}
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		echo '<div class="wrap affc-wrap">';
		echo '<div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Claude.ai Suite #4/10</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span><span class="affc-pill affc-pill--red">🛡️ Zero-Trust</span></div>';
		echo '<h1>⚡ Affronter Claude Prompt Caching & Cost Lab <small>v1.0.0</small></h1><p>Erstellt Anthropic cache_control (ephemeral 5m/1h) System-Blöcke und berechnet die reale Kostenersparnis für Claude Opus 4, Sonnet 4 & Haiku.</p></div>';
		$this->render_body();
		echo '<div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>affronter-claude-prompt-cache-lab v1.0.0 · Affronter Cloud AI-Ecosystem</span></div>';
		echo '</div>';
	}

	public function init() {}
	public function render_body() {
		$tokens = isset( $_POST['cached_tokens'] ) ? max( 1024, min( 200000, absint( $_POST['cached_tokens'] ) ) ) : 25000;
		$calls  = isset( $_POST['daily_calls'] ) ? max( 1, min( 100000, absint( $_POST['daily_calls'] ) ) ) : 200;
		$model  = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : 'sonnet4';
		$rates  = array(
			'opus4'   => array( 'label' => 'Claude Opus 4',   'in' => 15.0, 'read' => 1.5 ),
			'sonnet4' => array( 'label' => 'Claude Sonnet 4', 'in' => 3.0,  'read' => 0.3 ),
			'haiku'   => array( 'label' => 'Claude Haiku',    'in' => 0.8,  'read' => 0.08 ),
		);
		if ( ! isset( $rates[ $model ] ) ) { $model = 'sonnet4'; }
		$r = $rates[ $model ];
		$monthly_m = ( $tokens * $calls * 30 ) / 1000000;
		$cost_raw  = round( $monthly_m * $r['in'], 2 );
		$cost_cch  = round( $monthly_m * $r['read'], 2 );
		$saved     = round( max( 0, $cost_raw - $cost_cch ), 2 );
		$payload = wp_json_encode( array(
			'model' => 'sonnet4' === $model ? 'claude-sonnet-4-20250514' : ( 'opus4' === $model ? 'claude-opus-4-20250514' : 'claude-3-5-haiku-20241022' ),
			'max_tokens' => 2048,
			'system' => array(
				array(
					'type' => 'text',
					'text' => 'You are the Affronter Cloud AI-Ecosystem Architect (Herford, Germany). Follow OWASP Top 10:2021 & GDPR.',
					'cache_control' => array( 'type' => 'ephemeral' ),
				),
			),
			'messages' => array( array( 'role' => 'user', 'content' => 'Prüfe unsere aktuelle WordPress Architektur.' ) ),
		), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		echo '<div class="affc-grid">';
		echo '<article class="affc-card"><h2>⚡ Prompt-Caching FinOps Rechner</h2><form method="post">';
		echo '<div class="affc-field"><label>Claude Modell</label><select name="model"><option value="opus4"' . selected( $model, 'opus4', false ) . '>Claude Opus 4 ($15 → $1.50 / 1M)</option><option value="sonnet4"' . selected( $model, 'sonnet4', false ) . '>Claude Sonnet 4 ($3 → $0.30 / 1M)</option><option value="haiku"' . selected( $model, 'haiku', false ) . '>Claude Haiku ($0.80 → $0.08 / 1M)</option></select></div>';
		echo '<div class="affc-field"><label>Gecachte Kontext-Tokens (min. 1.024)</label><input type="number" name="cached_tokens" value="' . (int) $tokens . '" min="1024" max="200000"></div>';
		echo '<div class="affc-field"><label>Anfragen pro Tag</label><input type="number" name="daily_calls" value="' . (int) $calls . '" min="1" max="100000"></div>';
		echo '<button class="button button-primary" type="submit">📊 Ersparnis berechnen</button></form>';
		echo '<table class="affc-table"><tr><th>Metrik (30 Tage)</th><th>Wert</th></tr>';
		echo '<tr><td>Ohne Cache (' . esc_html( $r['label'] ) . ')</td><td>$' . esc_html( number_format( $cost_raw, 2 ) ) . '</td></tr>';
		echo '<tr><td>Mit Prompt Cache (90 % Rabatt)</td><td><strong>$' . esc_html( number_format( $cost_cch, 2 ) ) . '</strong></td></tr>';
		echo '<tr><td>Monatliche Ersparnis</td><td><strong style="color:#166534;">$' . esc_html( number_format( $saved, 2 ) ) . '</strong></td></tr></table></article>';
		echo '<article class="affc-card"><h2>📦 Fertiges Anthropic Cache-Payload</h2><pre class="affc-pre">' . esc_html( $payload ) . '</pre></article>';
		echo '</div>';
	}

}
add_action( 'plugins_loaded', array( 'Affronter_Claude_Prompt_Cache_Lab', 'instance' ) );
