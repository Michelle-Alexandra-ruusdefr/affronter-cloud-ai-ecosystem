<?php
/**
 * Shared Zero-Trust UI, Menu & Fortress SDK Bridge for Affronter Claude Extended Thinking Console.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'affronter_claude_suite_ensure_menu' ) ) {
	function affronter_claude_suite_ensure_menu() {
		global $menu;
		$exists = false;
		if ( is_array( $menu ) ) {
			foreach ( $menu as $m ) {
				if ( isset( $m[2] ) && 'affronter-claude-suite' === $m[2] ) {
					$exists = true;
					break;
				}
			}
		}
		if ( ! $exists ) {
			add_menu_page(
				'Affronter Claude.ai Suite',
				'Claude.ai Suite',
				'manage_options',
				'affronter-claude-suite',
				'affronter_claude_suite_hub_page',
				'dashicons-superhero-alt',
				4
			);
		}
	}
	function affronter_claude_suite_hub_page() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Zugriff verweigert.' ); }
		$registered = apply_filters( 'affronter_claude_suite_plugins', array() );
		echo '<div class="wrap affc-wrap"><div class="affc-hero"><div class="affc-pills"><span class="affc-pill">🟠 Anthropic Claude.ai Enterprise Suite</span><span class="affc-pill affc-pill--blue">🪐 Affronter Cloud AI-Ecosystem</span></div><h1>🤖 Affronter Claude.ai Admin Suite</h1><p>Alle installierten Claude.ai WordPress-Plugins an einem Ort — Zero-Trust, AES-256-GCM &amp; direkt verknüpft mit Affronter Fortress Marketplace.</p></div><div class="affc-grid">';
		foreach ( $registered as $p ) {
			echo '<article class="affc-card"><h3>' . esc_html( ( $p['icon'] ?? '🟠' ) . ' ' . $p['name'] ) . '</h3><p>' . esc_html( $p['description'] ?? '' ) . '</p><p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=' . $p['slug'] ) ) . '">Öffnen →</a></p></article>';
		}
		echo '</div><div class="affc-footer"><span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span><span>Affronter Claude.ai Suite v1.0.0</span></div></div>';
	}
}

if ( ! function_exists( 'affc_think_encrypt' ) ) {
	function affc_think_encrypt( $plain ) {
		if ( '' === (string) $plain ) { return ''; }
		if ( ! function_exists( 'openssl_encrypt' ) ) { return new WP_Error( 'openssl', 'OpenSSL erforderlich.' ); }
		$key = hash( 'sha256', wp_salt( 'auth' ) . '|affronter-claude-extended-thinking', true );
		$iv  = random_bytes( 12 );
		$tag = '';
		$ct  = openssl_encrypt( (string) $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'affronter-claude-extended-thinking', 16 );
		return false === $ct ? new WP_Error( 'enc', 'Verschlüsselung fehlgeschlagen.' ) : 'gcm1:' . base64_encode( $iv . $tag . $ct );
	}
	function affc_think_decrypt( $stored ) {
		if ( '' === (string) $stored || 0 !== strpos( (string) $stored, 'gcm1:' ) || ! function_exists( 'openssl_decrypt' ) ) { return ''; }
		$raw = base64_decode( substr( (string) $stored, 5 ), true );
		if ( false === $raw || strlen( $raw ) < 29 ) { return ''; }
		$key = hash( 'sha256', wp_salt( 'auth' ) . '|affronter-claude-extended-thinking', true );
		$pt  = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ), 'affronter-claude-extended-thinking' );
		return false === $pt ? '' : $pt;
	}
	function affc_think_redact( $text ) {
		$patterns = array(
			'/\b(?:sk-ant-|sk-|ghp_|gho_|AIza|xai-)[A-Za-z0-9._-](16,)\b/',
			'/\bBearer\s+[A-Za-z0-9._~+\/-]{16,}/i',
			'/-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----[\s\S]*?-----END [A-Z ]+KEY-----/',
		);
		return preg_replace( $patterns, '[REDACTED]', (string) $text );
	}
}

add_filter( 'affronter_claude_suite_plugins', function( $list ) {
	$list['affronter-claude-extended-thinking'] = array( 'slug' => 'affronter-claude-extended-thinking', 'name' => 'Affronter Claude Extended Thinking Console', 'description' => 'Direkte Anthropic Messages API Konsole (SSRF-geschützt auf api.anthropic.com, AES-256-GCM Key-Vault) mit Extended-Thinking Budget & Trace-Viewer.', 'icon' => '🧠' );
	return $list;
} );

// Auto-register inside Affronter Fortress Marketplace SDK (if Fortress is active)
add_filter( 'affronter_fortress_extension_catalog', function( $catalog ) {
	if ( ! is_array( $catalog ) ) { $catalog = array(); }
	$catalog['affronter-claude-extended-thinking'] = array(
		'id' => 'affronter-claude-extended-thinking', 'name' => 'Affronter Claude Extended Thinking Console', 'short_name' => 'Affronter Claude Extended Thinking Console', 'icon' => '🧠',
		'description' => 'Direkte Anthropic Messages API Konsole (SSRF-geschützt auf api.anthropic.com, AES-256-GCM Key-Vault) mit Extended-Thinking Budget & Trace-Viewer.', 'version' => '1.0.0', 'type' => 'claude-plugin',
		'category' => 'mcp-ai', 'category_label' => 'Claude.ai Plugin', 'accent' => 'mars-ochre',
		'is_new' => true, 'release_wave' => '3.2', 'enabled' => true, 'has_settings' => false, 'has_action' => false,
		'badges' => array( 'Claude.ai', 'WP Plugin' ),
		'chips' => array( 'Extended Thinking', 'AES-256-GCM Vault', 'api.anthropic.com', 'Trace Viewer' ),
		'capabilities' => array( 'claude-ai', 'wp-plugin' ),
	);
	return $catalog;
} );
