<?php
/** Managed local operations console plus optional native SSH and cURL SFTP transports. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Affronter_Fortress_Console {
	const PROFILES = 'affronter_fortress_ssh_profiles_v2';
	const SMTP_PROFILES = 'affronter_fortress_smtp_profiles_v1';

	public static function capabilities() {
		$curl_sftp = self::curl_sftp_capable();
		$native_ssh = function_exists( 'ssh2_connect' );
		$message = 'Die sichere lokale Operations-Konsole ist verfügbar und benötigt keine SSH-Erweiterung.';
		if ( $curl_sftp ) {
			$message .= ' SFTP ist zusätzlich über PHP-cURL mit SHA-256-Host-Key-Pinning verfügbar; ext-ssh2 ist dafür nicht erforderlich.';
		} elseif ( $native_ssh ) {
			$message .= ' Remote-SSH und SFTP sind über ext-ssh2 verfügbar.';
		} elseif ( self::curl_supports_sftp() ) {
			$message .= ' cURL unterstützt SFTP, aber das sichere SHA-256-Host-Key-Pinning fehlt; Zero Trust blockiert diese Verbindung.';
		} else {
			$message .= ' Für entfernte Systeme ist auf diesem Server weder ein sicher pinbares cURL-SFTP noch ext-ssh2 verfügbar.';
		}
		return array(
			'local_managed' => true,
			'ssh2' => $native_ssh,
			'sftp' => function_exists( 'ssh2_sftp' ) || $curl_sftp,
			'curl_sftp' => $curl_sftp,
			'remote_shell' => $native_ssh,
			'ftps' => function_exists( 'ftp_ssl_connect' ),
			'message' => $message,
		);
	}

	private static function curl_supports_sftp() {
		if ( ! function_exists( 'curl_init' ) || ! function_exists( 'curl_version' ) ) { return false; }
		$version = curl_version();
		$protocols = isset( $version['protocols'] ) && is_array( $version['protocols'] ) ? array_map( 'strtolower', $version['protocols'] ) : array();
		return in_array( 'sftp', $protocols, true ) && defined( 'CURLPROTO_SFTP' );
	}

	private static function curl_sftp_capable() {
		return self::curl_supports_sftp() && ( defined( 'CURLOPT_SSH_HOST_PUBLIC_KEY_SHA256' ) || defined( 'CURLOPT_SSH_KNOWNHOSTS' ) );
	}

	public static function public_profiles() {
		$profiles = get_option( self::PROFILES, array() );
		$out = array();
		foreach ( is_array( $profiles ) ? $profiles : array() as $id => $p ) {
			$fingerprint = isset( $p['fingerprint'] ) ? (string) $p['fingerprint'] : '';
			$out[] = array(
				'id' => $id,
				'label' => isset( $p['label'] ) ? $p['label'] : '',
				'host' => isset( $p['host'] ) ? $p['host'] : '',
				'port' => isset( $p['port'] ) ? (int) $p['port'] : 22,
				'username' => isset( $p['username'] ) ? $p['username'] : '',
				'fingerprint' => $fingerprint,
				'fingerprint_type' => self::fingerprint_type( $fingerprint ),
				'has_password' => ! empty( $p['password'] ),
			);
		}
		return $out;
	}

	private static function resolve_public_host( $host ) {
		$ips = gethostbynamel( $host );
		if ( false === $ips || empty( $ips ) ) { return new WP_Error( 'ssh_dns', 'Hostname konnte nicht aufgelöst werden.' ); }
		if ( ! ( defined( 'AFFRONTER_FORTRESS_ALLOW_PRIVATE_HOSTS' ) && AFFRONTER_FORTRESS_ALLOW_PRIVATE_HOSTS ) ) {
			foreach ( $ips as $ip ) {
				if ( false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
					return new WP_Error( 'ssh_private', 'Private oder reservierte SSH-Ziele sind standardmäßig blockiert.' );
				}
			}
		}
		return array_values( array_unique( $ips ) );
	}

	private static function normalize_fingerprint( $value ) {
		$value = trim( (string) $value );
		if ( 0 === stripos( $value, 'SHA256:' ) ) { $value = substr( $value, 7 ); }
		if ( preg_match( '/^[A-Fa-f0-9]{64}$/', $value ) ) { return strtolower( $value ); }
		$value = rtrim( $value, '=' );
		if ( preg_match( '#^[A-Za-z0-9+/]{43}$#', $value ) ) {
			$decoded = base64_decode( $value . '=', true );
			if ( false !== $decoded && 32 === strlen( $decoded ) ) { return $value; }
		}
		return new WP_Error( 'ssh_fingerprint', 'Erwartet wird ein SHA-256-Host-Key als 64-stelliger Hexwert (ext-ssh2) oder als SHA256:Base64-Fingerprint (cURL-SFTP).' );
	}

	private static function fingerprint_type( $fingerprint ) {
		if ( preg_match( '/^[a-f0-9]{64}$/i', (string) $fingerprint ) ) { return 'sha256_hex'; }
		if ( preg_match( '#^[A-Za-z0-9+/]{43}$#', (string) $fingerprint ) ) { return 'sha256_base64'; }
		return 'missing';
	}

	public static function save_profile( $data ) {
		$host = strtolower( trim( sanitize_text_field( isset( $data['host'] ) ? $data['host'] : '' ) ) );
		$port = absint( isset( $data['port'] ) ? $data['port'] : 22 );
		$user = sanitize_text_field( isset( $data['username'] ) ? $data['username'] : '' );
		if ( ! $host || ! $user || $port < 1 || $port > 65535 ) { return new WP_Error( 'ssh_profile', 'Host, Port oder Benutzer ungültig.' ); }
		if ( ! preg_match( '/^[a-z0-9.-]+$/', $host ) ) { return new WP_Error( 'ssh_host', 'Ungültiger SSH-Hostname.' ); }
		$ips = self::resolve_public_host( $host );
		if ( is_wp_error( $ips ) ) { return $ips; }

		$id = sanitize_key( isset( $data['id'] ) && $data['id'] ? $data['id'] : wp_generate_uuid4() );
		$profiles = get_option( self::PROFILES, array() );
		if ( ! is_array( $profiles ) ) { $profiles = array(); }
		$old = isset( $profiles[ $id ] ) && is_array( $profiles[ $id ] ) ? $profiles[ $id ] : array();
		$password = isset( $data['password'] ) ? trim( (string) $data['password'] ) : '';
		$encrypted = $password ? Affronter_Fortress_Security::encrypt( $password ) : ( isset( $old['password'] ) ? $old['password'] : '' );
		if ( is_wp_error( $encrypted ) ) { return $encrypted; }
		$fingerprint_input = isset( $data['fingerprint'] ) && '' !== trim( (string) $data['fingerprint'] ) ? $data['fingerprint'] : ( isset( $old['fingerprint'] ) ? $old['fingerprint'] : '' );
		$fingerprint = self::normalize_fingerprint( $fingerprint_input );
		if ( is_wp_error( $fingerprint ) ) { return $fingerprint; }

		$profiles[ $id ] = array(
			'label' => sanitize_text_field( isset( $data['label'] ) && $data['label'] ? $data['label'] : $host ),
			'host' => $host,
			'port' => $port,
			'username' => $user,
			'password' => $encrypted,
			'fingerprint' => $fingerprint,
		);
		update_option( self::PROFILES, $profiles, false );
		Affronter_Fortress_Security::audit( 'ssh', 'profile_save', 'ok', $host . ':' . $port . ':' . self::fingerprint_type( $fingerprint ) );
		return $id;
	}

	public static function local_commands() {
		return array(
			'runtime' => 'PHP-, WordPress- und Server-Runtime anzeigen',
			'health' => 'WordPress Site Health Kurzstatus',
			'disk' => 'Speicherplatz und Upload-Limits',
			'cron' => 'Nächste WordPress-Cron-Ereignisse',
			'plugins' => 'Installierte und aktive Plugins',
			'updates' => 'Ausstehende Core-, Plugin- und Theme-Updates',
			'debug_tail' => 'Letzte 100 Zeilen debug.log (Step-up)',
			'audit' => 'Audit-Integrität',
		);
	}

	public static function run_local( $command ) {
		$command = sanitize_key( $command );
		if ( ! isset( self::local_commands()[ $command ] ) ) { return new WP_Error( 'command', 'Lokaler Befehl nicht zugelassen.' ); }
		$out = array();
		if ( 'runtime' === $command ) {
			global $wp_version;
			$out = array( 'wordpress' => $wp_version, 'php' => PHP_VERSION, 'sapi' => PHP_SAPI, 'server' => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'unknown', 'memory_limit' => ini_get( 'memory_limit' ), 'max_execution_time' => ini_get( 'max_execution_time' ), 'openssl' => OPENSSL_VERSION_TEXT, 'zip' => class_exists( 'ZipArchive' ), 'ssh2' => function_exists( 'ssh2_connect' ), 'curl_sftp' => self::curl_sftp_capable() );
		} elseif ( 'health' === $command ) {
			$out = array( 'home_url' => home_url( '/' ), 'https' => is_ssl(), 'debug' => defined( 'WP_DEBUG' ) && WP_DEBUG, 'file_edit_locked' => defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT, 'file_mods_locked' => defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS, 'multisite' => is_multisite() );
		} elseif ( 'disk' === $command ) {
			$uploads = wp_upload_dir();
			$out = array( 'root_free_bytes' => @disk_free_space( ABSPATH ), 'root_total_bytes' => @disk_total_space( ABSPATH ), 'upload_dir' => $uploads['basedir'], 'upload_max_filesize' => ini_get( 'upload_max_filesize' ), 'post_max_size' => ini_get( 'post_max_size' ) );
		} elseif ( 'cron' === $command ) {
			$crons = _get_cron_array(); $i = 0;
			foreach ( $crons as $timestamp => $hooks ) { foreach ( $hooks as $hook => $events ) { $out[] = array( 'time' => gmdate( 'c', (int) $timestamp ), 'hook' => $hook, 'instances' => count( $events ) ); if ( ++$i >= 50 ) { break 2; } } }
		} elseif ( 'plugins' === $command ) {
			if ( ! function_exists( 'get_plugins' ) ) { require_once ABSPATH . 'wp-admin/includes/plugin.php'; }
			$active = get_option( 'active_plugins', array() );
			foreach ( get_plugins() as $file => $plugin ) { $out[] = array( 'file' => $file, 'name' => $plugin['Name'], 'version' => $plugin['Version'], 'active' => in_array( $file, $active, true ) ); }
		} elseif ( 'updates' === $command ) {
			$out = array( 'core' => get_site_transient( 'update_core' ), 'plugins' => get_site_transient( 'update_plugins' ), 'themes' => get_site_transient( 'update_themes' ) );
		} elseif ( 'debug_tail' === $command ) {
			$path = WP_CONTENT_DIR . '/debug.log';
			if ( ! file_exists( $path ) ) { $out = array( 'message' => 'debug.log existiert nicht.' ); }
			else { $size = filesize( $path ); $read = min( $size, 262144 ); $handle = fopen( $path, 'rb' ); fseek( $handle, -$read, SEEK_END ); $data = fread( $handle, $read ); fclose( $handle ); $lines = preg_split( '/\R/', $data ); $out = array( 'lines' => array_slice( $lines, -100 ) ); }
		} else { $out = Affronter_Fortress_Security::audit_status(); }
		Affronter_Fortress_Security::audit( 'console', 'local_' . $command, 'ok', 'managed' );
		return $out;
	}

	private static function get_profile( $profile_id ) {
		$profiles = get_option( self::PROFILES, array() );
		$id = sanitize_key( $profile_id );
		if ( ! is_array( $profiles ) || ! isset( $profiles[ $id ] ) || ! is_array( $profiles[ $id ] ) ) { return new WP_Error( 'ssh_profile', 'SSH-Profil nicht gefunden.' ); }
		$profile = $profiles[ $id ];
		$ips = self::resolve_public_host( $profile['host'] );
		if ( is_wp_error( $ips ) ) { return $ips; }
		$profile['_resolved_ips'] = $ips;
		return $profile;
	}

	public static function test_sftp( $profile_id ) {
		$profile = self::get_profile( $profile_id );
		if ( is_wp_error( $profile ) ) { return $profile; }
		$password = Affronter_Fortress_Security::decrypt( isset( $profile['password'] ) ? $profile['password'] : '' );
		if ( is_wp_error( $password ) ) { return $password; }
		if ( '' === $password ) { return new WP_Error( 'ssh_password', 'Im Profil ist kein SFTP-Passwort gespeichert.' ); }
		$type = self::fingerprint_type( isset( $profile['fingerprint'] ) ? $profile['fingerprint'] : '' );

		if ( self::curl_sftp_capable() && in_array( $type, array( 'sha256_base64', 'sha256_hex' ), true ) ) {
			if ( 'sha256_hex' === $type && function_exists( 'ssh2_connect' ) && function_exists( 'ssh2_sftp' ) ) {
				return self::test_sftp_ssh2( $profile, $password );
			}
			return self::test_sftp_curl( $profile, $password );
		}
		if ( function_exists( 'ssh2_connect' ) && function_exists( 'ssh2_sftp' ) && 'sha256_hex' === $type ) {
			return self::test_sftp_ssh2( $profile, $password );
		}
		if ( function_exists( 'ssh2_connect' ) && 'sha256_base64' === $type ) {
			return new WP_Error( 'ssh_fingerprint_format', 'ext-ssh2 benötigt in diesem Plugin den 64-stelligen SHA-256-Hexfingerprint.' );
		}
		return new WP_Error( 'sftp_transport', 'Kein sicherer SFTP-Transport verfügbar. Erforderlich ist cURL-SFTP mit SHA-256-Pinning oder optional ext-ssh2.' );
	}

	private static function build_verified_known_hosts( $profile ) {
		$probe = self::probe_ssh_host_key( $profile['host'], (int) $profile['port'] );
		if ( is_wp_error( $probe ) ) { return $probe; }
		$pinned = (string) $profile['fingerprint'];
		$ptype  = self::fingerprint_type( $pinned );
		$matched_lines = array();
		$offered_desc  = array();
		foreach ( isset( $probe['keys'] ) && is_array( $probe['keys'] ) ? $probe['keys'] : array() as $k ) {
			$b64_no_prefix = preg_replace( '/^SHA256:/i', '', (string) $k['sha256_base64'] );
			$offered_desc[] = (string) $k['key_type'] . ': ' . (string) $k['sha256_base64'];
			$candidate = ( 'sha256_hex' === $ptype ) ? strtolower( (string) $k['sha256_hex'] ) : $b64_no_prefix;
			$target    = ( 'sha256_hex' === $ptype ) ? strtolower( $pinned ) : $pinned;
			if ( '' !== $candidate && hash_equals( $target, $candidate ) && ! empty( $k['public_key_line'] ) ) {
				$matched_lines[] = $k['public_key_line'];
			}
		}
		if ( empty( $matched_lines ) ) {
			Affronter_Fortress_Security::audit( 'sftp', 'hostkey_mismatch', 'denied', $profile['host'] );
			return new WP_Error(
				'sftp_hostkey_mismatch',
				'Gespeicherter Host-Key (' . $pinned . ') stimmt mit keinem Schlüssel von ' . $profile['host'] . ' überein. Server bietet: ' . implode( ' | ', $offered_desc )
			);
		}
		$tmp = tempnam( sys_get_temp_dir(), 'affkh_' );
		if ( false === $tmp ) {
			return new WP_Error( 'sftp_tmp', 'Temporäre known_hosts-Datei konnte nicht angelegt werden.' );
		}
		$host = $profile['host'];
		$port = (int) $profile['port'];
		$ip   = $profile['_resolved_ips'][0];
		$content = '';
		foreach ( $matched_lines as $line ) {
			$content .= '[' . $host . ']:' . $port . ' ' . $line . "\n"
				. $host . ' ' . $line . "\n"
				. '[' . $ip . ']:' . $port . ' ' . $line . "\n"
				. $ip . ' ' . $line . "\n";
		}
		file_put_contents( $tmp, $content );
		@chmod( $tmp, 0600 );
		return array( 'file' => $tmp, 'matched' => $matched_lines );
	}

	private static function exec_sftp_curl( $profile, $password, $path_suffix = '/', $known_hosts_file = '' ) {
		$host = $profile['host'];
		$port = (int) $profile['port'];
		$url  = 'sftp://' . $host . ':' . $port . $path_suffix;
		$handle = curl_init( $url );
		$verb   = fopen( 'php://temp', 'w+' );
		$options = array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_DIRLISTONLY    => true,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT        => 20,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_PROTOCOLS      => CURLPROTO_SFTP,
			CURLOPT_FAILONERROR    => true,
			CURLOPT_RESOLVE        => array( $host . ':' . $port . ':' . $profile['_resolved_ips'][0] ),
			CURLOPT_VERBOSE        => true,
			CURLOPT_STDERR         => $verb,
		);
		if ( defined( 'CURLOPT_SSH_AUTH_TYPES' ) && defined( 'CURLSSH_AUTH_PASSWORD' ) ) {
			$auth_mask = CURLSSH_AUTH_PASSWORD;
			if ( defined( 'CURLSSH_AUTH_KEYBOARD' ) ) { $auth_mask |= CURLSSH_AUTH_KEYBOARD; }
			$options[ CURLOPT_SSH_AUTH_TYPES ] = $auth_mask;
		}
		if ( '' !== $known_hosts_file && defined( 'CURLOPT_SSH_KNOWNHOSTS' ) ) {
			$options[ CURLOPT_SSH_KNOWNHOSTS ] = $known_hosts_file;
		} elseif ( 'sha256_base64' === self::fingerprint_type( $profile['fingerprint'] ) && defined( 'CURLOPT_SSH_HOST_PUBLIC_KEY_SHA256' ) ) {
			$options[ CURLOPT_SSH_HOST_PUBLIC_KEY_SHA256 ] = $profile['fingerprint'];
		}
		if ( defined( 'CURLOPT_USERNAME' ) && defined( 'CURLOPT_PASSWORD' ) ) {
			$options[ CURLOPT_USERNAME ] = $profile['username'];
			$options[ CURLOPT_PASSWORD ] = $password;
		} else {
			$options[ CURLOPT_USERPWD ] = $profile['username'] . ':' . $password;
		}
		curl_setopt_array( $handle, $options );
		$data   = curl_exec( $handle );
		$error  = curl_error( $handle );
		$number = curl_errno( $handle );
		curl_close( $handle );
		rewind( $verb );
		$trace = (string) stream_get_contents( $verb );
		fclose( $verb );
		if ( '' !== $password ) {
			$trace = str_replace( $password, '[REDACTED]', $trace );
		}
		$trace = substr( Affronter_Fortress_Security::redact( $trace ), 0, 2000 );
		return array( 'data' => $data, 'error' => $error, 'errno' => (int) $number, 'trace' => $trace, 'url' => $url );
	}

	private static function explain_sftp_error( $errno, $error, $host ) {
		if ( 67 === $errno ) {
			return 'Authentifizierung abgelehnt (cURL 67). Bei All-Inkl: Prüfe Benutzername (SSH-Login beginnt i. d. R. mit ssh-w021... bzw. dem exakten SSH-Benutzer aus dem KAS -> SSH-Zugang, NICHT der FTP-User f01...) und Passwort.';
		}
		if ( in_array( $errno, array( 51, 60, 79 ), true ) ) {
			return 'SSH-Host-Key- oder Session-Prüfung fehlgeschlagen (cURL ' . $errno . '). Klicke auf "Host-Key abrufen (Port 22)" und wähle ggf. einen anderen angebotenen Algorithmus (z. B. RSA/ECDSA statt ED25519).';
		}
		if ( in_array( $errno, array( 7, 28 ), true ) ) {
			return 'Netzwerk-/Firewall-Timeout zu ' . $host . ':22 (cURL ' . $errno . '). Prüfe ob der Webserver ausgehend Port 22 erreichen darf oder ob SSH im KAS aktiviert ist.';
		}
		return sanitize_text_field( $error ? $error : 'cURL-Fehler ' . $errno );
	}

	private static function test_sftp_curl( $profile, $password ) {
		$cv      = curl_version();
		$libssh  = isset( $cv['libssh_version'] ) ? (string) $cv['libssh_version'] : '';
		$is_libssh_not_2 = ( 0 === stripos( $libssh, 'libssh/' ) );
		$kh_file = '';
		$mode    = 'hostpubsha256';
		$res     = null;

		try {
			if ( $is_libssh_not_2 || 'sha256_hex' === self::fingerprint_type( $profile['fingerprint'] ) ) {
				$kh = self::build_verified_known_hosts( $profile );
				if ( is_wp_error( $kh ) ) { return $kh; }
				$kh_file = $kh['file'];
				$mode    = 'verified_known_hosts (' . ( $libssh ? $libssh : 'curl' ) . ')';
				$res     = self::exec_sftp_curl( $profile, $password, '/', $kh_file );
			} else {
				$res = self::exec_sftp_curl( $profile, $password, '/', '' );
				if ( false === $res['data'] && in_array( $res['errno'], array( 51, 60, 79 ), true ) ) {
					$kh = self::build_verified_known_hosts( $profile );
					if ( ! is_wp_error( $kh ) ) {
						$kh_file = $kh['file'];
						$mode    = 'verified_known_hosts_fallback (' . ( $libssh ? $libssh : 'curl' ) . ')';
						$res     = self::exec_sftp_curl( $profile, $password, '/', $kh_file );
					}
				}
			}

			if ( false === $res['data'] && in_array( $res['errno'], array( 9, 21, 78, 79 ), true ) ) {
				$res2 = self::exec_sftp_curl( $profile, $password, '/~/', $kh_file );
				if ( false !== $res2['data'] ) { $res = $res2; }
			}
		} finally {
			if ( '' !== $kh_file && file_exists( $kh_file ) ) {
				@unlink( $kh_file );
			}
		}

		if ( false === $res['data'] ) {
			Affronter_Fortress_Security::audit( 'sftp', 'connection_test', 'denied', 'curl_error_' . $res['errno'] );
			return new WP_Error(
				'sftp_connect',
				'cURL-SFTP fehlgeschlagen (cURL ' . $res['errno'] . '): ' . self::explain_sftp_error( $res['errno'], $res['error'], $profile['host'] ) . ( $res['trace'] ? "\n\n[Verbose Debug Trace]\n" . $res['trace'] : '' )
			);
		}
		$items = array();
		foreach ( preg_split( '/\R/', (string) $res['data'] ) as $item ) {
			if ( '' !== trim( $item ) ) {
				$items[] = sanitize_text_field( $item );
				if ( count( $items ) >= 50 ) { break; }
			}
		}
		Affronter_Fortress_Security::audit( 'sftp', 'connection_test', 'ok', 'curl_' . $mode );
		return array(
			'connected'  => true,
			'transport'  => 'cURL SFTP (' . $mode . ')',
			'url'        => $res['url'],
			'host_key'   => 'SHA-256 verified & pinned',
			'root_items' => $items,
			'limited'    => count( $items ) >= 50,
		);
	}

	public static function debug_sftp( $profile_id ) {
		$profiles = get_option( self::PROFILES, array() );
		$id       = sanitize_key( $profile_id );
		if ( ! is_array( $profiles ) || ! isset( $profiles[ $id ] ) || ! is_array( $profiles[ $id ] ) ) {
			return new WP_Error( 'ssh_profile', 'Bitte zuerst ein SFTP-Profil auswählen.' );
		}
		$p    = $profiles[ $id ];
		$host = (string) $p['host'];
		$port = (int) $p['port'];
		$cv   = function_exists( 'curl_version' ) ? curl_version() : array();

		$report = array(
			'profile'       => array( 'label' => $p['label'], 'host' => $host, 'port' => $port, 'username' => $p['username'], 'fingerprint_type' => self::fingerprint_type( $p['fingerprint'] ), 'fingerprint' => $p['fingerprint'] ),
			'php_runtime'   => array( 'php' => PHP_VERSION, 'curl' => isset( $cv['version'] ) ? $cv['version'] : 'none', 'libssh' => isset( $cv['libssh_version'] ) ? $cv['libssh_version'] : 'none', 'ext_ssh2' => function_exists( 'ssh2_connect' ), 'knownhosts_opt' => defined( 'CURLOPT_SSH_KNOWNHOSTS' ), 'hostpubsha256_opt' => defined( 'CURLOPT_SSH_HOST_PUBLIC_KEY_SHA256' ) ),
			'steps'         => array(),
		);

		$ips = self::resolve_public_host( $host );
		if ( is_wp_error( $ips ) ) {
			$report['steps']['1_dns'] = array( 'ok' => false, 'error' => $ips->get_error_message() );
			return $report;
		}
		$report['steps']['1_dns'] = array( 'ok' => true, 'ips' => $ips );

		$t0 = microtime( true );
		$errno = 0; $errstr = '';
		$sock = @stream_socket_client( 'tcp://' . $ips[0] . ':' . $port, $errno, $errstr, 6 );
		$ms   = round( ( microtime( true ) - $t0 ) * 1000, 1 );
		if ( ! $sock ) {
			$report['steps']['2_tcp'] = array( 'ok' => false, 'ms' => $ms, 'errno' => $errno, 'error' => sanitize_text_field( $errstr ) );
			return $report;
		}
		fclose( $sock );
		$report['steps']['2_tcp'] = array( 'ok' => true, 'target' => $ips[0] . ':' . $port, 'latency_ms' => $ms );

		$probe = self::probe_ssh_host_key( $host, $port );
		if ( is_wp_error( $probe ) ) {
			$report['steps']['3_ssh_handshake'] = array( 'ok' => false, 'error' => $probe->get_error_message() );
			return $report;
		}
		$pinned = (string) $p['fingerprint'];
		$ptype  = self::fingerprint_type( $pinned );
		$match  = false;
		$keys_summary = array();
		foreach ( $probe['keys'] as $k ) {
			$b64 = preg_replace( '/^SHA256:/i', '', (string) $k['sha256_base64'] );
			$is_match = ( 'sha256_hex' === $ptype ) ? hash_equals( strtolower( $pinned ), strtolower( $k['sha256_hex'] ) ) : hash_equals( $pinned, $b64 );
			if ( $is_match ) { $match = true; }
			$keys_summary[] = array( 'type' => $k['key_type'], 'sha256_base64' => $k['sha256_base64'], 'matches_profile' => $is_match );
		}
		$report['steps']['3_ssh_handshake'] = array( 'ok' => true, 'banner' => $probe['banner'], 'host_keys' => $keys_summary, 'pin_matches_server' => $match );

		$test_res = self::test_sftp( $id );
		if ( is_wp_error( $test_res ) ) {
			$report['steps']['4_sftp_auth_and_dir'] = array( 'ok' => false, 'error' => $test_res->get_error_message() );
		} else {
			$report['steps']['4_sftp_auth_and_dir'] = array( 'ok' => true, 'transport' => $test_res['transport'], 'items_found' => count( $test_res['root_items'] ) );
		}
		return $report;
	}

	private static function test_sftp_ssh2( $profile, $password ) {
		$connection = @ssh2_connect( $profile['host'], (int) $profile['port'] );
		if ( ! $connection ) { return new WP_Error( 'ssh_connect', 'SSH-Verbindung fehlgeschlagen.' ); }
		$fingerprint = strtolower( ssh2_fingerprint( $connection, SSH2_FINGERPRINT_SHA256 | SSH2_FINGERPRINT_HEX ) );
		if ( ! hash_equals( strtolower( $profile['fingerprint'] ), $fingerprint ) ) { return new WP_Error( 'ssh_mitm', 'Host-Key-Abweichung: Verbindung blockiert.' ); }
		if ( ! @ssh2_auth_password( $connection, $profile['username'], $password ) ) { return new WP_Error( 'ssh_auth', 'SSH-Authentifizierung fehlgeschlagen.' ); }
		$sftp = @ssh2_sftp( $connection );
		if ( ! $sftp ) { return new WP_Error( 'sftp_connect', 'SFTP-Subsystem konnte nicht gestartet werden.' ); }
		Affronter_Fortress_Security::audit( 'sftp', 'connection_test', 'ok', 'ext_ssh2_sha256_pin' );
		return array( 'connected' => true, 'transport' => 'ext-ssh2', 'host_key' => 'SHA-256 pinned', 'root_items' => array(), 'limited' => false );
	}

	public static function run_remote( $profile_id, $command ) {
		if ( ! function_exists( 'ssh2_connect' ) ) { return new WP_Error( 'ssh2_missing', 'Eine entfernte Shell kann PHP-cURL nicht bereitstellen. Nutze die lokale Operations-Konsole; SFTP-Dateizugriff ist separat ohne ext-ssh2 möglich, sofern cURL-SFTP mit SHA-256-Pinning verfügbar ist.' ); }
		$command = trim( (string) $command );
		if ( '' === $command || strlen( $command ) > 500 ) { return new WP_Error( 'ssh_command', 'Befehl fehlt oder ist zu lang.' ); }
		$blocked = '/(^|[;&|`$()\n\r])|\b(?:rm|mkfs|dd|shutdown|reboot|halt|poweroff|useradd|usermod|passwd|chown|chmod|curl|wget|nc|netcat|bash|sh|python|perl|php)\b/i';
		if ( preg_match( $blocked, $command ) ) { return new WP_Error( 'ssh_blocked', 'Destruktive, verkettete oder Interpreter-Befehle sind blockiert.' ); }
		if ( ! preg_match( '/^(?:pwd|whoami|hostname|uptime|df\s+-h|free\s+-m|ls(?:\s+-[A-Za-z]+)?(?:\s+[A-Za-z0-9_\.\/\-]+)?|du\s+-sh\s+[A-Za-z0-9_\.\/\-]+|tail\s+-n\s+\d{1,3}\s+[A-Za-z0-9_\.\/\-]+)$/', $command ) ) { return new WP_Error( 'ssh_allowlist', 'Befehl ist nicht in der Remote-Allowlist.' ); }
		$profile = self::get_profile( $profile_id );
		if ( is_wp_error( $profile ) ) { return $profile; }
		if ( 'sha256_hex' !== self::fingerprint_type( isset( $profile['fingerprint'] ) ? $profile['fingerprint'] : '' ) ) { return new WP_Error( 'ssh_fingerprint_format', 'Remote-Shell via ext-ssh2 benötigt einen 64-stelligen SHA-256-Hexfingerprint.' ); }
		$password = Affronter_Fortress_Security::decrypt( isset( $profile['password'] ) ? $profile['password'] : '' );
		if ( is_wp_error( $password ) ) { return $password; }
		$connection = @ssh2_connect( $profile['host'], (int) $profile['port'] );
		if ( ! $connection ) { return new WP_Error( 'ssh_connect', 'SSH-Verbindung fehlgeschlagen.' ); }
		$fingerprint = strtolower( ssh2_fingerprint( $connection, SSH2_FINGERPRINT_SHA256 | SSH2_FINGERPRINT_HEX ) );
		if ( ! hash_equals( strtolower( $profile['fingerprint'] ), $fingerprint ) ) { return new WP_Error( 'ssh_mitm', 'Host-Key-Abweichung: Verbindung blockiert.' ); }
		if ( ! @ssh2_auth_password( $connection, $profile['username'], $password ) ) { return new WP_Error( 'ssh_auth', 'SSH-Authentifizierung fehlgeschlagen.' ); }
		$stream = @ssh2_exec( $connection, $command );
		if ( ! $stream ) { return new WP_Error( 'ssh_exec', 'Remote-Befehl konnte nicht gestartet werden.' ); }
		stream_set_timeout( $stream, 20 ); stream_set_blocking( $stream, true ); $output = stream_get_contents( $stream, 1048576 ); fclose( $stream );
		Affronter_Fortress_Security::audit( 'console', 'remote', 'ok', hash( 'sha256', $command ) );
		return array( 'output' => $output, 'fingerprint' => $fingerprint, 'transport' => 'ext-ssh2' );
	}

	public static function public_smtp_profiles() {
		$profiles = get_option( self::SMTP_PROFILES, array() );
		$out = array();
		foreach ( is_array( $profiles ) ? $profiles : array() as $id => $p ) {
			$fp = isset( $p['fingerprint'] ) ? (string) $p['fingerprint'] : '';
			$out[] = array(
				'id'               => $id,
				'label'            => isset( $p['label'] ) ? $p['label'] : '',
				'host'             => isset( $p['host'] ) ? $p['host'] : '',
				'port'             => isset( $p['port'] ) ? (int) $p['port'] : 587,
				'encryption'       => isset( $p['encryption'] ) ? $p['encryption'] : 'tls',
				'username'         => isset( $p['username'] ) ? $p['username'] : '',
				'from_email'       => isset( $p['from_email'] ) ? $p['from_email'] : '',
				'from_name'        => isset( $p['from_name'] ) ? $p['from_name'] : '',
				'fingerprint'      => $fp,
				'fingerprint_type' => '' === $fp ? 'optional' : self::fingerprint_type( $fp ),
				'has_password'     => ! empty( $p['password'] ),
			);
		}
		return $out;
	}

	public static function save_smtp_profile( $data ) {
		$host = strtolower( trim( sanitize_text_field( isset( $data['host'] ) ? $data['host'] : '' ) ) );
		$port = absint( isset( $data['port'] ) ? $data['port'] : 587 );
		$user = sanitize_text_field( isset( $data['username'] ) ? $data['username'] : '' );
		$enc_mode = sanitize_key( isset( $data['encryption'] ) ? $data['encryption'] : 'tls' );
		if ( ! in_array( $enc_mode, array( 'tls', 'ssl' ), true ) ) { $enc_mode = 'tls'; }
		if ( ! $host || ! $user || $port < 1 || $port > 65535 ) { return new WP_Error( 'smtp_profile', 'SMTP-Host, Port oder Benutzer ungültig.' ); }
		if ( ! preg_match( '/^[a-z0-9.-]+$/', $host ) ) { return new WP_Error( 'smtp_host', 'Ungültiger SMTP-Hostname.' ); }
		$ips = self::resolve_public_host( $host );
		if ( is_wp_error( $ips ) ) { return $ips; }

		$id = sanitize_key( isset( $data['id'] ) && $data['id'] ? $data['id'] : wp_generate_uuid4() );
		$profiles = get_option( self::SMTP_PROFILES, array() );
		if ( ! is_array( $profiles ) ) { $profiles = array(); }
		$old = isset( $profiles[ $id ] ) && is_array( $profiles[ $id ] ) ? $profiles[ $id ] : array();
		$password = isset( $data['password'] ) ? trim( (string) $data['password'] ) : '';
		$encrypted = $password ? Affronter_Fortress_Security::encrypt( $password ) : ( isset( $old['password'] ) ? $old['password'] : '' );
		if ( is_wp_error( $encrypted ) ) { return $encrypted; }

		$fp_raw = isset( $data['fingerprint'] ) ? trim( (string) $data['fingerprint'] ) : '';
		$fingerprint = '';
		if ( '' !== $fp_raw ) {
			$fingerprint = self::normalize_fingerprint( $fp_raw );
			if ( is_wp_error( $fingerprint ) ) { return $fingerprint; }
		}

		$from_email = sanitize_email( isset( $data['from_email'] ) && $data['from_email'] ? $data['from_email'] : $user );
		$profiles[ $id ] = array(
			'label'       => sanitize_text_field( isset( $data['label'] ) && $data['label'] ? $data['label'] : $host ),
			'host'        => $host,
			'port'        => $port,
			'encryption'  => $enc_mode,
			'username'    => $user,
			'password'    => $encrypted,
			'from_email'  => $from_email ? $from_email : $user,
			'from_name'   => sanitize_text_field( isset( $data['from_name'] ) ? $data['from_name'] : 'Affronter Fortress' ),
			'fingerprint' => $fingerprint,
		);
		update_option( self::SMTP_PROFILES, $profiles, false );
		Affronter_Fortress_Security::audit( 'smtp', 'profile_save', 'ok', $host . ':' . $port );
		return $id;
	}

	private static function smtp_read( $fp ) {
		$out = '';
		while ( ! feof( $fp ) ) {
			$line = fgets( $fp, 2048 );
			if ( false === $line ) { break; }
			$out .= $line;
			if ( preg_match( '/^\d{3}\s/', $line ) ) { break; }
		}
		return trim( $out );
	}

	private static function smtp_cmd( $fp, $cmd, $expect_prefix = '2' ) {
		if ( '' !== $cmd ) {
			fwrite( $fp, $cmd . "\r\n" );
		}
		$resp = self::smtp_read( $fp );
		if ( '' === $resp || 0 !== strpos( $resp, (string) $expect_prefix ) ) {
			return new WP_Error( 'smtp_proto', 'SMTP-Antwort unerwartet: ' . sanitize_text_field( substr( $resp, 0, 220 ) ) );
		}
		return $resp;
	}

	public static function test_smtp( $profile_id, $send_to = '' ) {
		$profiles = get_option( self::SMTP_PROFILES, array() );
		$id = sanitize_key( $profile_id );
		if ( ! is_array( $profiles ) || ! isset( $profiles[ $id ] ) ) { return new WP_Error( 'smtp_profile', 'SMTP-Profil nicht gefunden.' ); }
		$p = $profiles[ $id ];
		$ips = self::resolve_public_host( $p['host'] );
		if ( is_wp_error( $ips ) ) { return $ips; }

		$password = Affronter_Fortress_Security::decrypt( isset( $p['password'] ) ? $p['password'] : '' );
		if ( is_wp_error( $password ) ) { return $password; }
		if ( '' === $password ) { return new WP_Error( 'smtp_password', 'Kein SMTP-Passwort gespeichert.' ); }

		$host = $p['host'];
		$port = (int) $p['port'];
		$enc_mode = isset( $p['encryption'] ) ? $p['encryption'] : 'tls';
		$ctx = stream_context_create( array(
			'ssl' => array(
				'verify_peer'       => true,
				'verify_peer_name'  => true,
				'peer_name'         => $host,
				'allow_self_signed' => false,
				'capture_peer_cert' => true,
			),
		) );

		$target = ( 'ssl' === $enc_mode ? 'ssl://' : 'tcp://' ) . $ips[0] . ':' . $port;
		$errno = 0; $errstr = '';
		$fp = @stream_socket_client( $target, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx );
		if ( ! $fp ) {
			Affronter_Fortress_Security::audit( 'smtp', 'connection_test', 'denied', 'errno_' . (int) $errno );
			return new WP_Error( 'smtp_connect', 'SMTP-Verbindung fehlgeschlagen (' . (int) $errno . '): ' . sanitize_text_field( $errstr ) );
		}
		stream_set_timeout( $fp, 12 );

		$banner = self::smtp_cmd( $fp, '', '220' );
		if ( is_wp_error( $banner ) ) { fclose( $fp ); return $banner; }

		$helo_host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		if ( '' === $helo_host ) { $helo_host = 'localhost'; }
		$ehlo = self::smtp_cmd( $fp, 'EHLO ' . $helo_host, '250' );
		if ( is_wp_error( $ehlo ) ) { fclose( $fp ); return $ehlo; }

		if ( 'tls' === $enc_mode ) {
			$stls = self::smtp_cmd( $fp, 'STARTTLS', '220' );
			if ( is_wp_error( $stls ) ) { fclose( $fp ); return $stls; }
			$crypto = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
			if ( defined( 'STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT' ) ) { $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT; }
			if ( ! @stream_socket_enable_crypto( $fp, true, $crypto ) ) {
				fclose( $fp );
				return new WP_Error( 'smtp_tls', 'STARTTLS-Handshake fehlgeschlagen.' );
			}
			$ehlo = self::smtp_cmd( $fp, 'EHLO ' . $helo_host, '250' );
			if ( is_wp_error( $ehlo ) ) { fclose( $fp ); return $ehlo; }
		}

		$params = stream_context_get_params( $fp );
		$cert = isset( $params['options']['ssl']['peer_certificate'] ) ? $params['options']['ssl']['peer_certificate'] : null;
		$sha_hex = '';
		$sha_b64 = '';
		$cert_cn = '';
		if ( $cert && function_exists( 'openssl_x509_fingerprint' ) ) {
			$sha_hex = strtolower( (string) openssl_x509_fingerprint( $cert, 'sha256' ) );
			$raw_bin = openssl_x509_fingerprint( $cert, 'sha256', true );
			if ( false !== $raw_bin ) {
				$sha_b64 = rtrim( base64_encode( $raw_bin ), '=' );
			}
			$parsed = openssl_x509_parse( $cert );
			$cert_cn = is_array( $parsed ) && isset( $parsed['subject']['CN'] ) ? (string) $parsed['subject']['CN'] : '';
		}

		$pinned = isset( $p['fingerprint'] ) ? (string) $p['fingerprint'] : '';
		if ( '' !== $pinned ) {
			$ptype = self::fingerprint_type( $pinned );
			$actual = ( 'sha256_base64' === $ptype ) ? $sha_b64 : $sha_hex;
			if ( '' === $actual || ! hash_equals( $pinned, $actual ) ) {
				fclose( $fp );
				Affronter_Fortress_Security::audit( 'smtp', 'cert_pin', 'denied', $host );
				return new WP_Error( 'smtp_pin_mismatch', 'TLS-Zertifikat-Pin (SHA256) stimmt nicht mit dem gespeicherten Fingerprint überein! Erwartet: ' . $pinned . ', Gefunden SHA256:' . $sha_b64 );
			}
		}

		// AUTH LOGIN
		$auth_r = self::smtp_cmd( $fp, 'AUTH LOGIN', '334' );
		if ( is_wp_error( $auth_r ) ) { fclose( $fp ); return $auth_r; }
		$user_r = self::smtp_cmd( $fp, base64_encode( $p['username'] ), '334' );
		if ( is_wp_error( $user_r ) ) { fclose( $fp ); return $user_r; }
		$pass_r = self::smtp_cmd( $fp, base64_encode( $password ), '235' );
		if ( is_wp_error( $pass_r ) ) {
			fclose( $fp );
			Affronter_Fortress_Security::audit( 'smtp', 'auth', 'denied', $host );
			return $pass_r;
		}

		$mail_sent = false;
		$send_to = sanitize_email( (string) $send_to );
		if ( '' !== $send_to && is_email( $send_to ) ) {
			$from = is_email( $p['from_email'] ) ? $p['from_email'] : $p['username'];
			if ( ! is_email( $from ) ) { $from = $send_to; }
			$m1 = self::smtp_cmd( $fp, 'MAIL FROM:<' . $from . '>', '250' );
			if ( is_wp_error( $m1 ) ) { fclose( $fp ); return $m1; }
			$m2 = self::smtp_cmd( $fp, 'RCPT TO:<' . $send_to . '>', '250' );
			if ( is_wp_error( $m2 ) ) { fclose( $fp ); return $m2; }
			$m3 = self::smtp_cmd( $fp, 'DATA', '354' );
			if ( is_wp_error( $m3 ) ) { fclose( $fp ); return $m3; }
			$msg_body = "From: " . $p['from_name'] . " <" . $from . ">\r\n"
				. "To: <" . $send_to . ">\r\n"
				. "Subject: Affronter Fortress SMTP Security Test OK\r\n"
				. "Date: " . gmdate( 'r' ) . "\r\n"
				. "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
				. "Sichere SMTP-Testmail von Affronter Fortress Ops & AI Console.\r\n"
				. "Host: " . $host . ":" . $port . " (" . strtoupper( $enc_mode ) . ")\r\n"
				. "TLS Cert SHA256:" . $sha_b64 . "\r\n.";
			$m4 = self::smtp_cmd( $fp, $msg_body, '250' );
			if ( is_wp_error( $m4 ) ) { fclose( $fp ); return $m4; }
			$mail_sent = true;
		}

		@fwrite( $fp, "QUIT\r\n" );
		fclose( $fp );
		Affronter_Fortress_Security::audit( 'smtp', 'connection_test', 'ok', $host . ':' . $port );

		return array(
			'connected'      => true,
			'host'           => $host,
			'port'           => $port,
			'encryption'     => strtoupper( $enc_mode ),
			'auth'           => '235 OK',
			'cert_cn'        => $cert_cn,
			'sha256_base64'  => $sha_b64 ? 'SHA256:' . $sha_b64 : '',
			'sha256_hex'     => $sha_hex,
			'pin_verified'   => '' !== $pinned,
			'test_mail_sent' => $mail_sent,
		);
	}

	private static function ssh_pack_str( $s ) {
		return pack( 'N', strlen( $s ) ) . $s;
	}

	private static function ssh_unpack_str( $buf, &$off ) {
		$len = strlen( $buf );
		if ( $off + 4 > $len ) { return false; }
		$u = unpack( 'Nlen', substr( $buf, $off, 4 ) );
		$off += 4;
		if ( $off + $u['len'] > $len ) { return false; }
		$val = substr( $buf, $off, $u['len'] );
		$off += $u['len'];
		return $val;
	}

	private static function ssh_send_pkt( $fp, $payload ) {
		$bs  = 8;
		$len = strlen( $payload );
		$pad = $bs - ( ( $len + 5 ) % $bs );
		if ( $pad < 4 ) { $pad += $bs; }
		$pkt = pack( 'NC', $len + 1 + $pad, $pad ) . $payload . random_bytes( $pad );
		return @fwrite( $fp, $pkt );
	}

	private static function ssh_read_pkt( $fp ) {
		$hdr = '';
		while ( strlen( $hdr ) < 4 && ! feof( $fp ) ) {
			$c = @fread( $fp, 4 - strlen( $hdr ) );
			if ( false === $c || '' === $c ) { break; }
			$hdr .= $c;
		}
		if ( strlen( $hdr ) < 4 ) { return false; }
		$u    = unpack( 'Nlen', $hdr );
		$plen = (int) $u['len'];
		if ( $plen < 2 || $plen > 262144 ) { return false; }
		$body = '';
		while ( strlen( $body ) < $plen && ! feof( $fp ) ) {
			$c = @fread( $fp, $plen - strlen( $body ) );
			if ( false === $c || '' === $c ) { break; }
			$body .= $c;
		}
		if ( strlen( $body ) < $plen ) { return false; }
		$pad = ord( $body[0] );
		$pay_len = $plen - 1 - $pad;
		if ( $pay_len < 1 ) { return false; }
		return substr( $body, 1, $pay_len );
	}

	private static function probe_ssh_single( $ip, $port, $preferred_hostkey = '' ) {
		$errno = 0; $errstr = '';
		$fp = @stream_socket_client( 'tcp://' . $ip . ':' . (int) $port, $errno, $errstr, 8 );
		if ( ! $fp ) {
			return new WP_Error( 'ssh_probe_connect', 'SFTP/SSH-Verbindung fehlgeschlagen (' . (int) $errno . '): ' . sanitize_text_field( $errstr ) );
		}
		stream_set_timeout( $fp, 8 );
		$banner = '';
		for ( $i = 0; $i < 20; $i++ ) {
			$line = @fgets( $fp, 512 );
			if ( false === $line ) { break; }
			if ( 0 === strpos( $line, 'SSH-' ) ) { $banner = trim( $line ); break; }
		}
		if ( '' === $banner ) {
			fclose( $fp );
			return new WP_Error( 'ssh_probe_banner', 'Kein SSH-2 Banner auf Port ' . (int) $port . ' empfangen.' );
		}
		@fwrite( $fp, "SSH-2.0-AffronterFortress_2.3\r\n" );
		$srv_kex = self::ssh_read_pkt( $fp );
		if ( false === $srv_kex || strlen( $srv_kex ) < 20 || 20 !== ord( $srv_kex[0] ) ) {
			fclose( $fp );
			return new WP_Error( 'ssh_probe_kexinit', 'SSH_MSG_KEXINIT nicht empfangen.' );
		}
		$off = 17;
		$srv_kex_algs = array_filter( explode( ',', (string) self::ssh_unpack_str( $srv_kex, $off ) ) );
		$srv_hk_algs  = array_filter( explode( ',', (string) self::ssh_unpack_str( $srv_kex, $off ) ) );

		$kex_alg = ''; $kex_mode = '';
		if ( in_array( 'ecdh-sha2-nistp256', $srv_kex_algs, true ) && function_exists( 'openssl_pkey_new' ) ) {
			$kex_alg = 'ecdh-sha2-nistp256'; $kex_mode = 'ecdh_nistp256';
		} elseif ( in_array( 'curve25519-sha256', $srv_kex_algs, true ) && function_exists( 'sodium_crypto_scalarmult_base' ) ) {
			$kex_alg = 'curve25519-sha256'; $kex_mode = 'curve25519';
		} elseif ( in_array( 'curve25519-sha256@libssh.org', $srv_kex_algs, true ) && function_exists( 'sodium_crypto_scalarmult_base' ) ) {
			$kex_alg = 'curve25519-sha256@libssh.org'; $kex_mode = 'curve25519';
		} elseif ( in_array( 'diffie-hellman-group14-sha256', $srv_kex_algs, true ) ) {
			$kex_alg = 'diffie-hellman-group14-sha256'; $kex_mode = 'dh';
		} elseif ( in_array( 'diffie-hellman-group14-sha1', $srv_kex_algs, true ) ) {
			$kex_alg = 'diffie-hellman-group14-sha1'; $kex_mode = 'dh';
		}
		if ( '' === $kex_alg ) {
			fclose( $fp );
			return new WP_Error( 'ssh_probe_alg', 'Kein kompatibler KEX-Algorithmus gefunden.' );
		}

		$hk_list = $preferred_hostkey ? $preferred_hostkey : implode( ',', $srv_hk_algs );
		$kexinit = "\x14" . random_bytes( 16 )
			. self::ssh_pack_str( $kex_alg )
			. self::ssh_pack_str( $hk_list )
			. self::ssh_pack_str( 'aes128-ctr,aes256-ctr' ) . self::ssh_pack_str( 'aes128-ctr,aes256-ctr' )
			. self::ssh_pack_str( 'hmac-sha2-256' ) . self::ssh_pack_str( 'hmac-sha2-256' )
			. self::ssh_pack_str( 'none' ) . self::ssh_pack_str( 'none' )
			. self::ssh_pack_str( '' ) . self::ssh_pack_str( '' )
			. "\x00" . pack( 'N', 0 );
		self::ssh_send_pkt( $fp, $kexinit );

		if ( 'ecdh_nistp256' === $kex_mode ) {
			$ec = @openssl_pkey_new( array( 'curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC ) );
			$det = $ec ? @openssl_pkey_get_details( $ec ) : false;
			if ( ! is_array( $det ) || empty( $det['ec']['x'] ) || empty( $det['ec']['y'] ) ) {
				fclose( $fp );
				return new WP_Error( 'ssh_probe_ec', 'Lokale EC-Schlüsselerzeugung fehlgeschlagen.' );
			}
			$qc = "\x04" . str_pad( $det['ec']['x'], 32, "\x00", STR_PAD_LEFT ) . str_pad( $det['ec']['y'], 32, "\x00", STR_PAD_LEFT );
			self::ssh_send_pkt( $fp, "\x1e" . self::ssh_pack_str( $qc ) );
		} elseif ( 'curve25519' === $kex_mode ) {
			$qc = sodium_crypto_scalarmult_base( random_bytes( 32 ) );
			self::ssh_send_pkt( $fp, "\x1e" . self::ssh_pack_str( $qc ) );
		} else {
			$e = "\x00" . random_bytes( 32 );
			self::ssh_send_pkt( $fp, "\x1e" . self::ssh_pack_str( $e ) );
		}

		$reply = self::ssh_read_pkt( $fp );
		fclose( $fp );
		if ( false === $reply || 31 !== ord( $reply[0] ) ) {
			return new WP_Error( 'ssh_probe_reply', 'Kein SSH Host-Key Reply erhalten.' );
		}
		$r_off = 1;
		$k_s   = self::ssh_unpack_str( $reply, $r_off );
		if ( false === $k_s || '' === $k_s ) {
			return new WP_Error( 'ssh_probe_ks', 'Host Public Key (K_S) konnte nicht gelesen werden.' );
		}
		$k_off  = 0;
		$k_type = (string) self::ssh_unpack_str( $k_s, $k_off );
		$raw    = hash( 'sha256', $k_s, true );
		return array(
			'banner'           => $banner,
			'kex'              => $kex_alg,
			'server_host_keys' => $srv_hk_algs,
			'key_type'         => $k_type,
			'sha256_base64'    => 'SHA256:' . rtrim( base64_encode( $raw ), '=' ),
			'sha256_hex'       => bin2hex( $raw ),
			'public_key_line'  => $k_type . ' ' . base64_encode( $k_s ),
		);
	}

	public static function probe_ssh_host_key( $host, $port = 22 ) {
		$host = strtolower( trim( sanitize_text_field( (string) $host ) ) );
		$port = absint( $port ? $port : 22 );
		if ( ! $host || $port < 1 || $port > 65535 || ! preg_match( '/^[a-z0-9.-]+$/', $host ) ) {
			return new WP_Error( 'probe_host', 'Host oder Port ungültig.' );
		}
		$ips = self::resolve_public_host( $host );
		if ( is_wp_error( $ips ) ) { return $ips; }

		$primary = self::probe_ssh_single( $ips[0], $port, '' );
		if ( is_wp_error( $primary ) ) { return $primary; }

		$keys = array(
			array(
				'key_type'        => $primary['key_type'],
				'sha256_base64'   => $primary['sha256_base64'],
				'sha256_hex'      => $primary['sha256_hex'],
				'public_key_line' => $primary['public_key_line'],
			),
		);
		$seen = array( $primary['sha256_base64'] => true );
		$families = array(
			'ssh-ed25519',
			'ecdsa-sha2-nistp256',
			'ecdsa-sha2-nistp384',
			'ecdsa-sha2-nistp521',
			'rsa-sha2-512,rsa-sha2-256,ssh-rsa',
		);
		$offered = isset( $primary['server_host_keys'] ) && is_array( $primary['server_host_keys'] ) ? $primary['server_host_keys'] : array();
		foreach ( $families as $fam ) {
			$candidates = explode( ',', $fam );
			$match = false;
			foreach ( $candidates as $c ) {
				if ( in_array( $c, $offered, true ) ) { $match = true; break; }
			}
			if ( ! $match ) { continue; }
			$res = self::probe_ssh_single( $ips[0], $port, $fam );
			if ( ! is_wp_error( $res ) && ! isset( $seen[ $res['sha256_base64'] ] ) ) {
				$seen[ $res['sha256_base64'] ] = true;
				$keys[] = array(
					'key_type'        => $res['key_type'],
					'sha256_base64'   => $res['sha256_base64'],
					'sha256_hex'      => $res['sha256_hex'],
					'public_key_line' => $res['public_key_line'],
				);
			}
		}

		return array(
			'mode'          => 'ssh',
			'host'          => $host,
			'port'          => $port,
			'banner'        => $primary['banner'],
			'key_type'      => $primary['key_type'],
			'sha256_base64' => $primary['sha256_base64'],
			'sha256_hex'    => $primary['sha256_hex'],
			'keys'          => $keys,
		);
	}

	public static function probe_tls_fingerprint( $host, $port ) {
		$host = strtolower( trim( sanitize_text_field( (string) $host ) ) );
		$port = absint( $port );
		if ( ! $host || $port < 1 || $port > 65535 || ! preg_match( '/^[a-z0-9.-]+$/', $host ) ) {
			return new WP_Error( 'probe_host', 'Host oder Port ungültig.' );
		}
		if ( 22 === $port ) {
			return self::probe_ssh_host_key( $host, $port );
		}
		$ips = self::resolve_public_host( $host );
		if ( is_wp_error( $ips ) ) { return $ips; }

		$ctx = stream_context_create( array( 'ssl' => array( 'verify_peer' => false, 'capture_peer_cert' => true, 'peer_name' => $host ) ) );
		$scheme = ( 587 === $port || 25 === $port ) ? 'tcp://' : 'ssl://';
		$fp = @stream_socket_client( $scheme . $ips[0] . ':' . $port, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx );
		if ( ! $fp ) {
			if ( 'ssl://' === $scheme && 0 === (int) $errno ) {
				$ssh_res = self::probe_ssh_host_key( $host, $port );
				if ( ! is_wp_error( $ssh_res ) ) { return $ssh_res; }
			}
			return new WP_Error( 'probe_connect', 'Verbindung fehlgeschlagen (' . (int) $errno . '): ' . sanitize_text_field( $errstr ) );
		}
		if ( 587 === $port || 25 === $port ) {
			self::smtp_read( $fp );
			fwrite( $fp, "EHLO probe.local\r\n" );
			self::smtp_read( $fp );
			fwrite( $fp, "STARTTLS\r\n" );
			self::smtp_read( $fp );
			$crypto = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
			if ( defined( 'STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT' ) ) { $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT; }
			@stream_socket_enable_crypto( $fp, true, $crypto );
		}
		$params = stream_context_get_params( $fp );
		fclose( $fp );
		$cert = isset( $params['options']['ssl']['peer_certificate'] ) ? $params['options']['ssl']['peer_certificate'] : null;
		if ( ! $cert || ! function_exists( 'openssl_x509_fingerprint' ) ) {
			return self::probe_ssh_host_key( $host, $port );
		}
		$hex = strtolower( (string) openssl_x509_fingerprint( $cert, 'sha256' ) );
		$raw = openssl_x509_fingerprint( $cert, 'sha256', true );
		$b64 = false !== $raw ? rtrim( base64_encode( $raw ), '=' ) : '';
		return array( 'mode' => 'tls', 'host' => $host, 'port' => $port, 'sha256_base64' => $b64 ? 'SHA256:' . $b64 : '', 'sha256_hex' => $hex );
	}
}
