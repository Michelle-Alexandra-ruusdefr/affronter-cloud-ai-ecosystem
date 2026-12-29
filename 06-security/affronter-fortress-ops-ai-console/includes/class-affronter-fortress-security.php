<?php
/** Security, encryption, step-up and tamper-evident audit. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Affronter_Fortress_Security {
	const AUDIT_OPTION = 'affronter_fortress_audit_v2';
	const LOCK_TTL = 900;

	public static function user_may_access() {
		if ( ! current_user_can( 'manage_options' ) ) { return false; }
		if ( is_multisite() && ! is_super_admin() ) { return false; }
		return true;
	}

	public static function writes_allowed() {
		if ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) { return false; }
		if ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) {
			return defined( 'AFFRONTER_FORTRESS_OVERRIDE_FILE_LOCK' ) && AFFRONTER_FORTRESS_OVERRIDE_FILE_LOCK;
		}
		return true;
	}

	public static function verify_ajax( $step_up = false, $write = false ) {
		check_ajax_referer( 'affronter_fortress_nonce', 'nonce' );
		if ( ! self::user_may_access() ) {
			wp_send_json_error( array( 'message' => 'Zugriff verweigert.' ), 403 );
		}
		if ( $write && ! self::writes_allowed() ) {
			wp_send_json_error( array( 'message' => 'Schreibaktionen sind durch die WordPress-Dateisperre blockiert.' ), 403 );
		}
		if ( $step_up && ! self::is_unlocked() ) {
			wp_send_json_error( array( 'message' => 'Step-up-Freigabe erforderlich.', 'step_up' => true ), 403 );
		}
	}

	private static function session_key() {
		$uid = get_current_user_id();
		$token = function_exists( 'wp_get_session_token' ) ? wp_get_session_token() : '';
		return 'aff_fort_unlock_' . $uid . '_' . substr( hash( 'sha256', $token ), 0, 20 );
	}

	private static function attempts_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		return 'aff_fort_attempt_' . get_current_user_id() . '_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 20 );
	}

	public static function unlock( $password ) {
		$key = self::attempts_key();
		$state = get_transient( $key );
		if ( is_array( $state ) && ! empty( $state['blocked_until'] ) && time() < (int) $state['blocked_until'] ) {
			return new WP_Error( 'locked', 'Zu viele Fehlversuche. Bitte später erneut versuchen.' );
		}
		$user = wp_get_current_user();
		if ( ! $user || ! wp_check_password( (string) $password, $user->user_pass, $user->ID ) ) {
			$count = is_array( $state ) ? (int) $state['count'] + 1 : 1;
			$next = array( 'count' => $count, 'blocked_until' => $count >= 5 ? time() + 900 : 0 );
			set_transient( $key, $next, 900 );
			self::audit( 'security', 'step_up', 'denied', 'password_mismatch' );
			return new WP_Error( 'invalid_password', $count >= 5 ? 'Fünf Fehlversuche: 15 Minuten gesperrt.' : 'Passwort nicht bestätigt.' );
		}
		delete_transient( $key );
		set_transient( self::session_key(), array( 'uid' => get_current_user_id(), 'issued' => time() ), self::LOCK_TTL );
		self::audit( 'security', 'step_up', 'ok', 'session_unlocked' );
		return true;
	}

	public static function lock() {
		delete_transient( self::session_key() );
		self::audit( 'security', 'step_down', 'ok', 'session_locked' );
	}

	public static function is_unlocked() {
		$value = get_transient( self::session_key() );
		return is_array( $value ) && isset( $value['uid'] ) && (int) $value['uid'] === get_current_user_id();
	}

	private static function key() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|affronter-fortress-v2', true );
	}

	public static function encrypt( $plain ) {
		if ( '' === (string) $plain ) { return ''; }
		if ( ! function_exists( 'openssl_encrypt' ) ) { return new WP_Error( 'openssl_missing', 'OpenSSL ist für die sichere Speicherung erforderlich.' ); }
		$iv = random_bytes( 12 );
		$tag = '';
		$cipher = openssl_encrypt( (string) $plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, 'affronter-fortress-v2', 16 );
		if ( false === $cipher ) { return new WP_Error( 'encrypt_failed', 'Verschlüsselung fehlgeschlagen.' ); }
		return 'gcm2:' . base64_encode( $iv . $tag . $cipher );
	}

	public static function decrypt( $stored ) {
		if ( '' === (string) $stored ) { return ''; }
		if ( 0 !== strpos( (string) $stored, 'gcm2:' ) || ! function_exists( 'openssl_decrypt' ) ) { return new WP_Error( 'decrypt_format', 'Ungültiges oder nicht unterstütztes Secret-Format.' ); }
		$raw = base64_decode( substr( (string) $stored, 5 ), true );
		if ( false === $raw || strlen( $raw ) < 29 ) { return new WP_Error( 'decrypt_data', 'Verschlüsseltes Secret ist beschädigt.' ); }
		$iv = substr( $raw, 0, 12 );
		$tag = substr( $raw, 12, 16 );
		$cipher = substr( $raw, 28 );
		$plain = openssl_decrypt( $cipher, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, 'affronter-fortress-v2' );
		return false === $plain ? new WP_Error( 'decrypt_failed', 'Secret konnte nicht entschlüsselt werden.' ) : $plain;
	}

	public static function redact( $text ) {
		$text = (string) $text;
		$patterns = array(
			'/\b(?:api[_-]?key|token|password|passwd|secret|authorization)\s*[:=]\s*["\']?[^\s"\']+/i',
			'/\bBearer\s+[A-Za-z0-9._~+\/-]+=*/i',
			'/\b(?:sk|xai|AIza)[-_A-Za-z0-9]{16,}\b/',
			'/define\s*\(\s*["\'](?:AUTH|SECURE_AUTH|LOGGED_IN|NONCE)_SALT["\'][^;]+;/i',
		);
		return preg_replace( $patterns, '[REDACTED]', $text );
	}

	public static function audit( $area, $action, $status = 'ok', $detail = '' ) {
		$log = get_option( self::AUDIT_OPTION, array() );
		if ( ! is_array( $log ) ) { $log = array(); }
		$previous = empty( $log ) ? str_repeat( '0', 64 ) : (string) end( $log )['hash'];
		$record = array(
			'time' => gmdate( 'c' ),
			'user' => get_current_user_id(),
			'area' => sanitize_key( $area ),
			'action' => sanitize_key( $action ),
			'status' => sanitize_key( $status ),
			'detail' => substr( self::redact( sanitize_text_field( (string) $detail ) ), 0, 400 ),
			'previous' => $previous,
		);
		$record['hash'] = hash_hmac( 'sha256', wp_json_encode( $record ), wp_salt( 'secure_auth' ) );
		$log[] = $record;
		if ( count( $log ) > 1000 ) { $log = array_slice( $log, -1000 ); }
		update_option( self::AUDIT_OPTION, $log, false );
	}

	public static function audit_status() {
		$log = get_option( self::AUDIT_OPTION, array() );
		if ( ! is_array( $log ) ) { return array( 'valid' => false, 'count' => 0 ); }
		$previous = str_repeat( '0', 64 );
		foreach ( $log as $record ) {
			$hash = isset( $record['hash'] ) ? $record['hash'] : '';
			$copy = $record; unset( $copy['hash'] );
			$expected = hash_hmac( 'sha256', wp_json_encode( $copy ), wp_salt( 'secure_auth' ) );
			if ( ! hash_equals( $expected, (string) $hash ) || ! hash_equals( $previous, (string) $record['previous'] ) ) {
				return array( 'valid' => false, 'count' => count( $log ) );
			}
			$previous = $hash;
		}
		return array( 'valid' => true, 'count' => count( $log ) );
	}

	public static function safe_endpoint( $url, $provider ) {
		$url = esc_url_raw( trim( (string) $url ) );
		if ( ! $url || 'https' !== strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) || ! wp_http_validate_url( $url ) ) {
			return new WP_Error( 'endpoint', 'Nur gültige HTTPS-Endpunkte sind erlaubt.' );
		}
		if ( null !== wp_parse_url( $url, PHP_URL_USER ) || null !== wp_parse_url( $url, PHP_URL_PASS ) ) {
			return new WP_Error( 'endpoint_credentials', 'Zugangsdaten in der Endpoint-URL sind nicht erlaubt.' );
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( in_array( $provider, array( 'gemini', 'openai', 'chatgpt', 'grok', 'claude' ), true ) ) {
			$allowed = array(
				'gemini'  => 'generativelanguage.googleapis.com',
				'openai'  => 'api.openai.com',
				'chatgpt' => 'api.openai.com',
				'grok'    => 'api.x.ai',
				'claude'  => 'api.anthropic.com',
			);
			if ( $host !== $allowed[ $provider ] ) { return new WP_Error( 'endpoint_host', 'Dieser Provider erlaubt nur seinen offiziellen API-Host.' ); }
		}
		if ( in_array( $provider, array( 'azure', 'foundry', 'copilot' ), true ) && ! preg_match( '/\.(openai\.azure\.com|services\.ai\.azure\.com|cognitiveservices\.azure\.com|api\.powerplatform\.com|directline\.botframework\.com)$/', '.' . $host ) ) {
			return new WP_Error( 'azure_host', 'Der Microsoft-/Azure-Endpunkt liegt nicht auf einer zugelassenen Microsoft-Domain.' );
		}
		$ips = gethostbynamel( $host );
		if ( false === $ips || empty( $ips ) ) { return new WP_Error( 'dns', 'Endpunkt konnte nicht aufgelöst werden.' ); }
		foreach ( $ips as $ip ) {
			if ( false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return new WP_Error( 'ssrf', 'Private oder reservierte Zieladresse blockiert.' );
			}
		}
		return $url;
	}
}
