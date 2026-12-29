<?php
/**
 * Plugin Name:       Affronter Fortress Ops & AI Console
 * Plugin URI:        https://affronter-group.com/
 * Description:       Zero-Trust Operations-, SFTP/SMTP-TLS-Pinning- und 25-Agenten-AI-Konsole mit eigenständigem 50-Extension-Marketplace (Pills, Chips & Magiccards · 6 Power-Packs · Claude.ai · Zapier/Slack-Killer · 12.000-Connector Ready), Chat-Media, 10 Weltuhren & 12 Live-Statistik-Magiccards.
 * Version:           3.2.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Affronter II | AI-Development and Digital Services GmbH
 * Author URI:        https://affronter-group.com/
 * License:           GPLv2 or later
 * Text Domain:       affronter-fortress-ops
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( defined( 'AFFRONTER_FORTRESS_FILE' ) ) { return; }
define( 'AFFRONTER_FORTRESS_FILE', __FILE__ );
define( 'AFFRONTER_FORTRESS_VERSION', '3.2.0' );
define( 'AFFRONTER_FORTRESS_DIR', plugin_dir_path( __FILE__ ) );
define( 'AFFRONTER_FORTRESS_URL', plugin_dir_url( __FILE__ ) );

$affronter_required = array(
	'includes/class-affronter-fortress-security.php',
	'includes/class-affronter-fortress-files.php',
	'includes/class-affronter-fortress-remote.php',
	'includes/class-affronter-fortress-scanner.php',
	'includes/class-affronter-fortress-ai.php',
	'includes/class-affronter-fortress-export.php',
	'includes/class-affronter-fortress-console.php',
	'includes/class-affronter-fortress-modules.php',
	'includes/class-affronter-fortress-extensions-pack.php',
	'includes/class-affronter-fortress-extensions-pack-v32.php',
	'includes/class-affronter-fortress-extensions.php',
	'includes/class-affronter-fortress-marketplace.php',
	'includes/class-affronter-fortress-media.php',
	'includes/class-affronter-fortress-stats.php',
	'includes/class-affronter-fortress-i18n.php',
);
foreach ( $affronter_required as $affronter_file ) {
	if ( ! is_readable( AFFRONTER_FORTRESS_DIR . $affronter_file ) ) {
		add_action( 'admin_notices', function() use ( $affronter_file ) { echo '<div class="notice notice-error"><p><strong>Affronter Fortress:</strong> Fehlende Plugin-Datei: ' . esc_html( $affronter_file ) . '</p></div>'; } );
		return;
	}
	require_once AFFRONTER_FORTRESS_DIR . $affronter_file;
}
unset( $affronter_required, $affronter_file );

Affronter_Fortress_Stats::register();
Affronter_Fortress_Extensions::register();

final class Affronter_Fortress_Ops {
	const SLUG = 'affronter-fortress-ops';
	private static $instance;
	public static function instance() { if ( ! self::$instance ) { self::$instance = new self(); } return self::$instance; }
	private function __construct() {
		if ( '3.2.0' !== get_option( 'affronter_fortress_db_version' ) ) {
			Affronter_Fortress_AI::install();
			Affronter_Fortress_Modules::install();
			Affronter_Fortress_Stats::install();
			update_option( 'affronter_fortress_db_version', '3.2.0', false );
		}
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'links' ) );
		add_filter( 'plugin_row_meta', array( 'Affronter_Fortress_I18n', 'render_plugins_card_readme_pill' ), 10, 2 );
		add_action( 'wp_ajax_aff_fortress_readme_view', array( 'Affronter_Fortress_I18n', 'ajax_readme_view' ) );
		$actions = array(
			'unlock', 'lock', 'runtime', 'file_list', 'file_read', 'file_save', 'scan', 'audit',
			'ai_profiles', 'ai_profile_save', 'ai_profile_delete', 'ai_profile_test',
			'projects', 'project_create', 'chats', 'chat_create', 'chat_messages', 'chat_delete', 'chat_send', 'chat_media', 'chat_export',
			'agents', 'agent_save', 'agent_delete', 'agents_seed', 'agents_export', 'team_send',
			'skills', 'skill_import', 'skill_delete', 'notes', 'note_save', 'note_delete',
			'extensions', 'extension_toggle', 'extension_import', 'extension_delete', 'extension_run', 'extension_config_save', 'extension_export', 'extension_pack_activate',
			'security_posture', 'webhook_get', 'webhook_save', 'webhook_test',
			'media_generate', 'media_poll', 'media_save_wp', 'media_transcribe',
			'console_caps', 'console_run', 'ssh_profiles', 'ssh_profile_save', 'sftp_test', 'sftp_debug', 'ssh_run',
			'smtp_profiles', 'smtp_profile_save', 'smtp_test', 'tls_probe',
			'stats_live', 'stats_map_save', 'visitors_live', 'visitors_toggle', 'visitors_clear', 'switch_lang',
		);
		foreach ( $actions as $a ) {
			add_action( 'wp_ajax_affronter_fortress_' . $a, array( $this, 'ajax_' . $a ) );
		}
	}

	public static function activate() {
		Affronter_Fortress_AI::install();
		Affronter_Fortress_Modules::install();
		Affronter_Fortress_Stats::install();
		update_option( 'affronter_fortress_db_version', '3.2.0', false );
	}

	public function links( $links ) {
		$url = admin_url( 'admin.php?page=' . self::SLUG );
		$mp  = admin_url( 'admin.php?page=' . Affronter_Fortress_Marketplace::PAGE_SLUG );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">Dashboard</a>',
			'<a href="' . esc_url( $mp ) . '" style="font-weight:700;color:#c1272d;">🛒 Marketplace (50)</a>',
			'<a href="' . esc_url( admin_url( 'options-general.php?page=' . Affronter_Fortress_Marketplace::SETTINGS_PAGE_SLUG ) ) . '">Marketplace-Settings</a>'
		);
		return $links;
	}

	public function menu() {
		add_menu_page( 'Affronter Fortress Ops & AI', 'Fortress Ops & AI', 'manage_options', self::SLUG, array( $this, 'render' ), 'dashicons-shield-alt', 3 );
		add_submenu_page( self::SLUG, 'Affronter Fortress Ops & AI', 'Ops & AI Console', 'manage_options', self::SLUG, array( $this, 'render' ) );
		add_submenu_page( self::SLUG, 'Affronter Fortress Extension Marketplace', '🛒 Marketplace (50)', 'manage_options', Affronter_Fortress_Marketplace::PAGE_SLUG, array( 'Affronter_Fortress_Marketplace', 'render_page' ) );
		// Separate entries directly inside WordPress Settings (Einstellungen)
		add_submenu_page( 'options-general.php', 'Affronter Fortress Ops & AI', 'Fortress Ops & AI', 'manage_options', self::SLUG, array( $this, 'render' ) );
		add_submenu_page( 'options-general.php', 'Affronter Fortress Extension Marketplace', 'Fortress Marketplace', 'manage_options', Affronter_Fortress_Marketplace::SETTINGS_PAGE_SLUG, array( 'Affronter_Fortress_Marketplace', 'render_page' ) );
	}

	public function assets( $hook ) {
		$h      = (string) $hook;
		$is_mp  = ( false !== strpos( $h, Affronter_Fortress_Marketplace::PAGE_SLUG ) );
		$is_ops = ( false !== strpos( $h, self::SLUG ) );
		if ( ! $is_ops && ! $is_mp ) { return; }
		wp_enqueue_style( 'affronter-fortress', AFFRONTER_FORTRESS_URL . 'assets/admin.css', array(), AFFRONTER_FORTRESS_VERSION );
		$current_user = wp_get_current_user();
		$lang         = Affronter_Fortress_I18n::current_lang();
		$localized    = array(
			'ajax'           => admin_url( 'admin-ajax.php' ),
			'nonce'          => wp_create_nonce( 'affronter_fortress_nonce' ),
			'models'         => Affronter_Fortress_AI::models(),
			'endpoints'      => Affronter_Fortress_AI::default_endpoints(),
			'unlocked'       => Affronter_Fortress_Security::is_unlocked(),
			'writes'         => Affronter_Fortress_Security::writes_allowed(),
			'defaultProject' => Affronter_Fortress_AI::DEFAULT_PROJECT,
			'maxAgents'      => Affronter_Fortress_Modules::MAX_AGENTS,
			'siteIcon'       => (string) get_site_icon_url( 128 ),
			'userEmail'      => $current_user ? (string) $current_user->user_email : '',
			'lang'           => $lang,
			'i18n'           => Affronter_Fortress_I18n::strings( $lang ),
			'consoleUrl'     => admin_url( 'admin.php?page=' . self::SLUG ),
			'marketplaceUrl' => admin_url( 'admin.php?page=' . Affronter_Fortress_Marketplace::PAGE_SLUG ),
		);
		if ( $is_mp ) {
			wp_enqueue_script( 'affronter-fortress-marketplace', AFFRONTER_FORTRESS_URL . 'assets/marketplace.js', array(), AFFRONTER_FORTRESS_VERSION, true );
			wp_localize_script( 'affronter-fortress-marketplace', 'AFFORT', $localized );
		} else {
			wp_enqueue_media();
			wp_enqueue_script( 'affronter-fortress', AFFRONTER_FORTRESS_URL . 'assets/admin.js', array(), AFFRONTER_FORTRESS_VERSION, true );
			wp_localize_script( 'affronter-fortress', 'AFFORT', $localized );
		}
	}

	private function ok( $data = array() ) { wp_send_json_success( $data ); }
	private function result( $value ) { if ( is_wp_error( $value ) ) { wp_send_json_error( array( 'message' => $value->get_error_message(), 'code' => $value->get_error_code() ), 400 ); } $this->ok( $value ); }
	private function post( $key, $default = '' ) { return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : $default; }

	public function ajax_unlock() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_Security::unlock( $this->post( 'password' ) ) ); }
	public function ajax_lock() { Affronter_Fortress_Security::verify_ajax(); Affronter_Fortress_Security::lock(); $this->ok(); }
	public function ajax_runtime() {
		Affronter_Fortress_Security::verify_ajax();
		$audit = Affronter_Fortress_Security::audit_status();
		$this->ok( array(
			'version'    => AFFRONTER_FORTRESS_VERSION,
			'php'        => PHP_VERSION,
			'wordpress'  => get_bloginfo( 'version' ),
			'server'     => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'unknown',
			'write_lock' => ! Affronter_Fortress_Security::writes_allowed(),
			'unlocked'   => Affronter_Fortress_Security::is_unlocked(),
			'openssl'    => function_exists( 'openssl_encrypt' ),
			'zip'        => class_exists( 'ZipArchive' ),
			'ssh2'       => function_exists( 'ssh2_connect' ),
			'ftps'       => function_exists( 'ftp_ssl_connect' ),
			'audit'      => $audit,
			'integrity'  => Affronter_Fortress_Stats::manifest_integrity(),
			'ai_usage'   => Affronter_Fortress_AI::usage_stats(),
			'db_version' => get_option( 'affronter_fortress_db_version', 'not installed' ),
		) );
	}

	private function root() { return rtrim( str_replace( '\\', '/', realpath( ABSPATH ) ), '/' ); }
	private function path( $rel, $exists = true ) {
		$root = $this->root();
		$rel = ltrim( str_replace( '\\', '/', trim( (string) $rel ) ), '/' );
		if ( false !== strpos( $rel, "\0" ) || preg_match( '#(^|/)\.\.(/|$)#', $rel ) ) { return new WP_Error( 'path', 'Path-Traversal blockiert.' ); }
		$candidate = $root . ( $rel ? '/' . $rel : '' );
		if ( $exists ) {
			$real = realpath( $candidate );
			if ( false === $real ) { return new WP_Error( 'not_found', 'Pfad nicht gefunden.' ); }
			$real = rtrim( str_replace( '\\', '/', $real ), '/' );
			if ( $real !== $root && 0 !== strpos( $real, $root . '/' ) ) { return new WP_Error( 'jail', 'Pfad liegt außerhalb der WordPress-Jail.' ); }
			return $real;
		}
		$parent = realpath( dirname( $candidate ) );
		if ( false === $parent ) { return new WP_Error( 'parent', 'Zielordner fehlt.' ); }
		$parent = rtrim( str_replace( '\\', '/', $parent ), '/' );
		if ( $parent !== $root && 0 !== strpos( $parent, $root . '/' ) ) { return new WP_Error( 'jail', 'Ziel liegt außerhalb der WordPress-Jail.' ); }
		return $parent . '/' . basename( $candidate );
	}
	private function rel( $abs ) { return ltrim( substr( str_replace( '\\', '/', $abs ), strlen( $this->root() ) ), '/' ); }
	private function sensitive( $rel ) { return (bool) preg_match( '#(^|/)(wp-config\.php|\.env|\.htaccess|debug\.log)$#i', $rel ); }

	public function ajax_file_list() {
		Affronter_Fortress_Security::verify_ajax();
		$path = $this->path( $this->post( 'path' ) );
		if ( is_wp_error( $path ) ) { $this->result( $path ); }
		if ( ! is_dir( $path ) ) { $this->result( new WP_Error( 'dir', 'Kein Verzeichnis.' ) ); }
		$items = array();
		$it = new FilesystemIterator( $path, FilesystemIterator::SKIP_DOTS );
		foreach ( $it as $f ) {
			if ( $f->isLink() ) { continue; }
			$items[] = array( 'name' => $f->getFilename(), 'path' => $this->rel( $f->getPathname() ), 'dir' => $f->isDir(), 'size' => $f->isFile() ? $f->getSize() : 0, 'modified' => gmdate( 'c', $f->getMTime() ), 'sensitive' => $this->sensitive( $this->rel( $f->getPathname() ) ) );
			if ( count( $items ) >= 1000 ) { break; }
		}
		usort( $items, function( $a, $b ) { if ( $a['dir'] !== $b['dir'] ) { return $a['dir'] ? -1 : 1; } return strcasecmp( $a['name'], $b['name'] ); } );
		$this->ok( array( 'path' => $this->rel( $path ), 'items' => $items ) );
	}

	public function ajax_file_read() {
		Affronter_Fortress_Security::verify_ajax( $this->sensitive( $this->post( 'path' ) ) );
		$path = $this->path( $this->post( 'path' ) );
		if ( is_wp_error( $path ) ) { $this->result( $path ); }
		if ( ! is_file( $path ) || is_link( $path ) || filesize( $path ) > 2097152 ) { $this->result( new WP_Error( 'file', 'Datei ungeeignet oder größer als 2 MB.' ) ); }
		$data = file_get_contents( $path );
		if ( false === $data || false !== strpos( $data, "\0" ) ) { $this->result( new WP_Error( 'binary', 'Binärdateien werden nicht im Editor geöffnet.' ) ); }
		$this->ok( array( 'path' => $this->rel( $path ), 'content' => $data ) );
	}

	private function snapshot( $path ) {
		$base = dirname( $this->root() ) . '/.affronter-fortress-vault';
		if ( ! is_dir( $base ) && ! wp_mkdir_p( $base ) ) { return new WP_Error( 'vault', 'Snapshot-Tresor konnte nicht angelegt werden.' ); }
		$data = file_get_contents( $path );
		$enc = Affronter_Fortress_Security::encrypt( $data );
		if ( is_wp_error( $enc ) ) { return $enc; }
		$name = gmdate( 'Ymd-His' ) . '-' . hash( 'sha256', $this->rel( $path ) ) . '.snapshot';
		if ( false === file_put_contents( $base . '/' . $name, $enc, LOCK_EX ) ) { return new WP_Error( 'snapshot', 'Snapshot konnte nicht geschrieben werden.' ); }
		@chmod( $base . '/' . $name, 0600 );
		return true;
	}

	public function ajax_file_save() {
		Affronter_Fortress_Security::verify_ajax( true, true );
		$path = $this->path( $this->post( 'path' ) );
		if ( is_wp_error( $path ) ) { $this->result( $path ); }
		if ( ! is_file( $path ) || is_link( $path ) ) { $this->result( new WP_Error( 'file', 'Nur bestehende reguläre Dateien können gespeichert werden.' ) ); }
		$content = (string) $this->post( 'content' );
		if ( strlen( $content ) > 2097152 ) { $this->result( new WP_Error( 'size', 'Editorlimit: 2 MB.' ) ); }
		if ( preg_match( '#(^|/)uploads/.*\.(php\d?|phtml|phar|pht)$#i', $this->rel( $path ) ) ) { $this->result( new WP_Error( 'uploads_php', 'Ausführbarer Code im Upload-Verzeichnis ist blockiert.' ) ); }
		$snap = $this->snapshot( $path );
		if ( is_wp_error( $snap ) ) { $this->result( $snap ); }
		$tmp = $path . '.afftmp-' . wp_generate_password( 8, false, false );
		if ( false === file_put_contents( $tmp, $content, LOCK_EX ) || ! @rename( $tmp, $path ) ) { @unlink( $tmp ); $this->result( new WP_Error( 'write', 'Atomisches Speichern fehlgeschlagen.' ) ); }
		Affronter_Fortress_Security::audit( 'files', 'save', 'ok', $this->rel( $path ) );
		$this->ok( array( 'bytes' => strlen( $content ), 'sha256' => hash( 'sha256', $content ) ) );
	}

	public function ajax_scan() {
		Affronter_Fortress_Security::verify_ajax();
		$start = $this->path( $this->post( 'path' ) );
		if ( is_wp_error( $start ) ) { $this->result( $start ); }
		$patterns = array( 'eval\s*\(', 'base64_decode\s*\(', 'gzinflate\s*\(', 'shell_exec\s*\(', 'assert\s*\(\s*\$_', 'preg_replace\s*\([^\n]*\/e', 'FilesMan|WSO\s+Shell|c99shell' );
		$findings = array(); $files = 0;
		$iterator = is_dir( $start ) ? new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $start, FilesystemIterator::SKIP_DOTS ) ) : array( new SplFileInfo( $start ) );
		foreach ( $iterator as $f ) {
			if ( $f->isLink() || ! $f->isFile() ) { continue; }
			if ( ++$files > 2500 ) { break; }
			if ( $f->getSize() > 4194304 ) { continue; }
			$ext = strtolower( pathinfo( $f->getFilename(), PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, array( 'php', 'js', 'html', 'htm', 'inc', 'phtml' ), true ) ) { continue; }
			$data = file_get_contents( $f->getPathname() );
			foreach ( $patterns as $p ) {
				if ( preg_match( '/' . $p . '/i', $data ) ) { $findings[] = array( 'path' => $this->rel( $f->getPathname() ), 'pattern' => $p, 'sha256' => hash( 'sha256', $data ) ); break; }
			}
		}
		Affronter_Fortress_Security::audit( 'scanner', 'scan', 'ok', 'files=' . $files . ',findings=' . count( $findings ) );
		$this->ok( array( 'files' => $files, 'findings' => $findings, 'limited' => $files > 2500, 'note' => 'Heuristische Triage; kein Ersatz für AV/EDR/XDR.' ) );
	}

	public function ajax_audit() {
		Affronter_Fortress_Security::verify_ajax();
		$log = get_option( Affronter_Fortress_Security::AUDIT_OPTION, array() );
		$this->ok( array( 'status' => Affronter_Fortress_Security::audit_status(), 'records' => array_reverse( array_slice( is_array( $log ) ? $log : array(), -200 ) ) ) );
	}

	public function ajax_ai_profiles() { Affronter_Fortress_Security::verify_ajax(); $this->ok( array( 'profiles' => Affronter_Fortress_AI::public_profiles(), 'models' => Affronter_Fortress_AI::models() ) ); }
	public function ajax_ai_profile_save() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_AI::save_profile( array( 'id' => $this->post( 'id' ), 'label' => $this->post( 'label' ), 'provider' => $this->post( 'provider' ), 'endpoint' => $this->post( 'endpoint' ), 'model' => $this->post( 'model' ), 'api_version' => $this->post( 'api_version' ), 'image_model' => $this->post( 'image_model' ), 'audio_model' => $this->post( 'audio_model' ), 'video_model' => $this->post( 'video_model' ), 'api_key' => $this->post( 'api_key' ) ) ) ); }
	public function ajax_ai_profile_delete() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_AI::delete_profile( $this->post( 'id' ) ) ); }
	public function ajax_ai_profile_test() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_AI::test_profile( $this->post( 'id' ) ) ); }
	public function ajax_projects() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_AI::list_projects() ); }
	public function ajax_project_create() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_AI::create_project( $this->post( 'name' ) ) ); }
	public function ajax_chats() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_AI::list_chats( absint( $this->post( 'project_id' ) ) ) ); }
	public function ajax_chat_create() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_AI::create_chat( absint( $this->post( 'project_id' ) ), $this->post( 'title' ), $this->post( 'profile_id' ) ) ); }
	public function ajax_chat_messages() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_AI::messages( absint( $this->post( 'chat_id' ) ) ) ); }
	public function ajax_chat_delete() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_AI::delete_chat( absint( $this->post( 'chat_id' ) ) ) ); }
	public function ajax_chat_send() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_AI::send( $this->post( 'profile_id' ), absint( $this->post( 'chat_id' ) ), $this->post( 'prompt' ), '0' !== $this->post( 'persist', '1' ) ) ); }
	public function ajax_chat_export() {
		Affronter_Fortress_Security::verify_ajax();
		$chat = absint( $this->post( 'chat_id' ) );
		$messages = Affronter_Fortress_AI::messages( $chat );
		if ( is_wp_error( $messages ) ) { $this->result( $messages ); }
		$mid = absint( $this->post( 'message_id' ) );
		if ( $mid ) { $messages = array_values( array_filter( $messages, function( $m ) use ( $mid ) { return (int) $m['id'] === $mid; } ) ); }
		if ( ! $messages ) { $this->result( new WP_Error( 'empty', 'Keine Nachricht für den Export.' ) ); }
		$this->result( Affronter_Fortress_Export::make( $this->post( 'format' ), 'Affronter AI Chat ' . $chat, $messages ) );
	}
	public function ajax_agents() { Affronter_Fortress_Security::verify_ajax(); $this->ok( array( 'agents' => Affronter_Fortress_Modules::agents(), 'skills' => Affronter_Fortress_Modules::skills() ) ); }
	public function ajax_agent_save() {
		Affronter_Fortress_Security::verify_ajax();
		$skills = json_decode( $this->post( 'skills', '[]' ), true );
		$this->result( Affronter_Fortress_Modules::save_agent( array(
			'id'                   => $this->post( 'id' ),
			'name'                 => $this->post( 'name' ),
			'role'                 => $this->post( 'role' ),
			'instructions'         => $this->post( 'instructions' ),
			'profile_id'           => $this->post( 'profile_id' ),
			'skills'               => is_array( $skills ) ? $skills : array(),
			'web_search'           => '1' === $this->post( 'web_search' ),
			'dashboard_context'    => '1' === $this->post( 'dashboard_context' ),
			'color'                => $this->post( 'color' ),
			'avatar_type'          => $this->post( 'avatar_type', 'emoji' ),
			'avatar_emoji'         => $this->post( 'avatar_emoji', '🤖' ),
			'avatar_attachment_id' => $this->post( 'avatar_attachment_id', 0 ),
			'avatar_email'         => $this->post( 'avatar_email', '' ),
			'avatar_url'           => $this->post( 'avatar_url', '' ),
		) ) );
	}
	public function ajax_agent_delete() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Modules::delete_agent( $this->post( 'id' ) ) ); }
	public function ajax_agents_seed() { Affronter_Fortress_Security::verify_ajax(); $this->ok( Affronter_Fortress_Modules::seed_default_agents( true ) ); }
	public function ajax_agents_export() {
		Affronter_Fortress_Security::verify_ajax();
		$agents = Affronter_Fortress_Modules::agents();
		foreach ( $agents as &$a ) { unset( $a['avatar_email'] ); }
		$this->ok( array(
			'filename' => 'affronter-ai-agents-' . gmdate( 'Ymd-His' ) . '.json',
			'mime'     => 'application/json',
			'base64'   => base64_encode( wp_json_encode( array( 'exported_at' => gmdate( 'c' ), 'agents' => $agents ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ),
		) );
	}
	public function ajax_team_send() { Affronter_Fortress_Security::verify_ajax(); $ids = json_decode( $this->post( 'agent_ids', '[]' ), true ); $this->result( Affronter_Fortress_Modules::team_send( is_array( $ids ) ? $ids : array(), absint( $this->post( 'chat_id' ) ), $this->post( 'prompt' ), '0' !== $this->post( 'persist', '1' ) ) ); }
	public function ajax_skills() { Affronter_Fortress_Security::verify_ajax(); $this->ok( Affronter_Fortress_Modules::skills() ); }
	public function ajax_skill_import() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Modules::import_skill( isset( $_FILES['archive'] ) ? $_FILES['archive'] : array() ) ); }
	public function ajax_skill_delete() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Modules::delete_skill( $this->post( 'id' ) ) ); }
	public function ajax_notes() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_Modules::notes( absint( $this->post( 'chat_id' ) ) ) ); }
	public function ajax_note_save() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_Modules::save_note( array( 'id' => $this->post( 'id' ), 'chat_id' => $this->post( 'chat_id' ), 'message_id' => $this->post( 'message_id' ), 'title' => $this->post( 'title' ), 'note' => $this->post( 'note' ), 'tags' => $this->post( 'tags' ) ) ) ); }
	public function ajax_note_delete() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Modules::delete_note( $this->post( 'id' ) ) ); }
	public function ajax_extensions() { Affronter_Fortress_Security::verify_ajax(); $this->ok( Affronter_Fortress_Modules::extensions() ); }
	public function ajax_extension_toggle() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Modules::toggle_extension( $this->post( 'id' ), '1' === $this->post( 'enabled' ) ) ); }
	public function ajax_extension_import() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Modules::import_extension( isset( $_FILES['archive'] ) ? $_FILES['archive'] : array() ) ); }
	public function ajax_extension_delete() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Modules::delete_extension( $this->post( 'id' ) ) ); }
	public function ajax_extension_run() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_Extensions::run_extension( $this->post( 'id' ), $this->post( 'ext_action', 'run' ) ) ); }
	public function ajax_extension_config_save() {
		Affronter_Fortress_Security::verify_ajax();
		$raw = json_decode( (string) $this->post( 'config_json', '{}' ), true );
		$res = Affronter_Fortress_Extensions::save_config( $this->post( 'id' ), is_array( $raw ) ? $raw : array() );
		if ( is_wp_error( $res ) && 'step_up' === $res->get_error_code() ) {
			wp_send_json_error( array( 'message' => $res->get_error_message(), 'step_up' => true ), 403 );
		}
		$this->result( $res );
	}
	public function ajax_extension_export() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_Extensions::export_extension_bundle( $this->post( 'id', '' ) ) ); }
	public function ajax_extension_pack_activate() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Extensions::activate_pack( $this->post( 'pack_id', '' ) ) ); }
	public function ajax_security_posture() { Affronter_Fortress_Security::verify_ajax(); $this->ok( Affronter_Fortress_Extensions::security_posture() ); }
	public function ajax_webhook_get() { Affronter_Fortress_Security::verify_ajax(); $this->ok( Affronter_Fortress_Extensions::public_webhook() ); }
	public function ajax_webhook_save() {
		Affronter_Fortress_Security::verify_ajax( true );
		$this->result( Affronter_Fortress_Extensions::save_webhook( array(
			'provider' => $this->post( 'provider', 'slack' ),
			'url'      => $this->post( 'url', '' ),
			'enabled'  => '1' === $this->post( 'enabled' ),
		) ) );
	}
	public function ajax_webhook_test() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Extensions::send_alert( 'Affronter Fortress Test-Alarm', 'Zero-Trust Webhook-Verbindung erfolgreich bestätigt (v' . AFFRONTER_FORTRESS_VERSION . ').', true ) ); }
	public function ajax_media_generate() {
		Affronter_Fortress_Security::verify_ajax();
		$opts = array(
			'aspect_ratio'   => $this->post( 'aspect_ratio', '16:9' ),
			'image_size'     => $this->post( 'image_size', '2K' ),
			'background'     => $this->post( 'background', 'auto' ),
			'mime_type'      => $this->post( 'mime_type', 'image/png' ),
			'voice'          => $this->post( 'voice', 'Kore' ),
			'style'          => $this->post( 'style', 'warm and authoritative' ),
			'radio_preset'   => $this->post( 'radio_preset', 'radio-fm' ),
			'model_override' => $this->post( 'model_override', '' ),
		);
		$type = $this->post( 'type' );
		if ( 'radio' === $type && '1' === $this->post( 'radio_script', '0' ) ) {
			$this->result( Affronter_Fortress_Media::generate_radio_spot( $this->post( 'profile_id' ), $this->post( 'prompt' ), $opts ) );
		}
		$this->result( Affronter_Fortress_Media::generate( $this->post( 'profile_id' ), $type, $this->post( 'prompt' ), $opts ) );
	}
	public function ajax_media_poll() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_Media::poll_video( $this->post( 'profile_id' ), $this->post( 'job_id' ) ) ); }
	public function ajax_media_save_wp() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_Media::save_to_wp_media( $this->post( 'filename' ), $this->post( 'mime' ), $this->post( 'base64' ) ) ); }
	public function ajax_media_transcribe() {
		Affronter_Fortress_Security::verify_ajax();
		$file_path = isset( $_FILES['audio']['tmp_name'] ) && is_uploaded_file( $_FILES['audio']['tmp_name'] ) ? (string) $_FILES['audio']['tmp_name'] : '';
		$mime      = isset( $_FILES['audio']['type'] ) && $_FILES['audio']['type'] ? (string) $_FILES['audio']['type'] : $this->post( 'mime_type', 'audio/webm' );
		$this->result( Affronter_Fortress_Media::transcribe_audio( $this->post( 'profile_id' ), $this->post( 'audio_b64' ), $mime, $file_path ) );
	}
	public function ajax_chat_media() {
		Affronter_Fortress_Security::verify_ajax();
		$chat_id    = absint( $this->post( 'chat_id' ) );
		$profile_id = $this->post( 'profile_id' );
		$media_type = sanitize_key( $this->post( 'media_type', 'image' ) );
		$prompt     = trim( (string) $this->post( 'prompt' ) );
		$persist    = '0' !== $this->post( 'persist', '1' );
		if ( ! in_array( $media_type, array( 'image', 'svg', 'video', 'music', 'speech', 'radio' ), true ) ) {
			$this->result( new WP_Error( 'chat_media_type', 'Ungültiger Chat-Medientyp: ' . $media_type ) );
		}
		if ( '' === $prompt ) {
			$this->result( new WP_Error( 'chat_media_prompt', 'Prompt fehlt für die Medienerzeugung im Chat.' ) );
		}
		$opts = array(
			'aspect_ratio'   => $this->post( 'aspect_ratio', '16:9' ),
			'image_size'     => $this->post( 'image_size', '2K' ),
			'voice'          => $this->post( 'voice', 'Kore' ),
			'style'          => $this->post( 'style', 'warm and authoritative' ),
			'radio_preset'   => $this->post( 'radio_preset', 'radio-fm' ),
			'model_override' => $this->post( 'model_override', '' ),
		);
		if ( 'radio' === $media_type ) {
			$media = Affronter_Fortress_Media::generate_radio_spot( $profile_id, $prompt, $opts );
		} else {
			$media = Affronter_Fortress_Media::generate( $profile_id, $media_type, $prompt, $opts );
		}
		if ( is_wp_error( $media ) ) {
			$this->result( $media );
		}
		if ( $persist && $chat_id > 0 ) {
			Affronter_Fortress_AI::store_message( $chat_id, 'user', '[/' . $media_type . '] ' . $prompt );
			$summary = '🎨 **Chat-Media (' . strtoupper( $media_type ) . ')**';
			if ( ! empty( $media['note'] ) ) {
				$summary .= "\n" . $media['note'];
			}
			if ( ! empty( $media['script'] ) ) {
				$summary .= "\n\n**Radio-Skript:**\n" . $media['script'];
			}
			if ( ! empty( $media['filename'] ) ) {
				$summary .= "\nDatei: `" . $media['filename'] . '` (' . ( isset( $media['mime'] ) ? $media['mime'] : 'media' ) . ')';
			}
			if ( ! empty( $media['job_id'] ) ) {
				$summary .= "\nAsync-Job: `" . $media['job_id'] . '`';
			}
			Affronter_Fortress_AI::store_message( $chat_id, 'assistant', $summary );
		}
		$this->ok( array(
			'chat_id'    => $chat_id,
			'media_type' => $media_type,
			'prompt'     => $prompt,
			'media'      => $media,
		) );
	}
	public function ajax_switch_lang() {
		Affronter_Fortress_Security::verify_ajax();
		$lang = Affronter_Fortress_I18n::set_lang( $this->post( 'lang', 'de' ) );
		$this->ok( array( 'lang' => $lang, 'i18n' => Affronter_Fortress_I18n::strings( $lang ) ) );
	}
	public function ajax_console_caps() { Affronter_Fortress_Security::verify_ajax(); $this->ok( array( 'capabilities' => Affronter_Fortress_Console::capabilities(), 'commands' => Affronter_Fortress_Console::local_commands() ) ); }
	public function ajax_console_run() { Affronter_Fortress_Security::verify_ajax( 'debug_tail' === $this->post( 'command' ) ); $this->result( Affronter_Fortress_Console::run_local( $this->post( 'command' ) ) ); }
	public function ajax_ssh_profiles() { Affronter_Fortress_Security::verify_ajax(); $this->ok( Affronter_Fortress_Console::public_profiles() ); }
	public function ajax_ssh_profile_save() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Console::save_profile( array( 'id' => $this->post( 'id' ), 'label' => $this->post( 'label' ), 'host' => $this->post( 'host' ), 'port' => $this->post( 'port' ), 'username' => $this->post( 'username' ), 'password' => $this->post( 'password' ), 'fingerprint' => $this->post( 'fingerprint' ) ) ) ); }
	public function ajax_sftp_test() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Console::test_sftp( $this->post( 'profile_id' ) ) ); }
	public function ajax_sftp_debug() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Console::debug_sftp( $this->post( 'profile_id' ) ) ); }
	public function ajax_ssh_run() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Console::run_remote( $this->post( 'profile_id' ), $this->post( 'command' ) ) ); }

	public function ajax_smtp_profiles() { Affronter_Fortress_Security::verify_ajax(); $this->ok( Affronter_Fortress_Console::public_smtp_profiles() ); }
	public function ajax_smtp_profile_save() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Console::save_smtp_profile( array( 'id' => $this->post( 'id' ), 'label' => $this->post( 'label' ), 'host' => $this->post( 'host' ), 'port' => $this->post( 'port' ), 'encryption' => $this->post( 'encryption' ), 'username' => $this->post( 'username' ), 'password' => $this->post( 'password' ), 'from_email' => $this->post( 'from_email' ), 'from_name' => $this->post( 'from_name' ), 'fingerprint' => $this->post( 'fingerprint' ) ) ) ); }
	public function ajax_smtp_test() { Affronter_Fortress_Security::verify_ajax( true ); $this->result( Affronter_Fortress_Console::test_smtp( $this->post( 'profile_id' ), $this->post( 'send_to' ) ) ); }
	public function ajax_tls_probe() { Affronter_Fortress_Security::verify_ajax(); $this->result( Affronter_Fortress_Console::probe_tls_fingerprint( $this->post( 'host' ), $this->post( 'port', 587 ) ) ); }

	public function ajax_stats_live() { Affronter_Fortress_Security::verify_ajax(); $this->ok( Affronter_Fortress_Stats::live_magiccards() ); }
	public function ajax_stats_map_save() { Affronter_Fortress_Security::verify_ajax(); $this->ok( Affronter_Fortress_Stats::save_map( $_POST ) ); }
	public function ajax_visitors_live() { Affronter_Fortress_Security::verify_ajax(); $this->ok( Affronter_Fortress_Stats::live_visitors( $this->post( 'filter', 'all' ), absint( $this->post( 'limit', 60 ) ) ) ); }
	public function ajax_visitors_toggle() { Affronter_Fortress_Security::verify_ajax(); $this->ok( array( 'tracking' => Affronter_Fortress_Stats::set_tracking( '1' === $this->post( 'enabled' ) ) ) ); }
	public function ajax_visitors_clear() { Affronter_Fortress_Security::verify_ajax( true ); $this->ok( Affronter_Fortress_Stats::clear_visitors() ); }

	public function render() {
		if ( ! Affronter_Fortress_Security::user_may_access() ) { wp_die( esc_html__( 'Zugriff verweigert.', 'affronter-fortress-ops' ) ); }
		Affronter_Fortress_AI::ensure_default_project();
		Affronter_Fortress_Modules::ensure_defaults();
		$map     = Affronter_Fortress_Stats::get_map();
		$lang    = Affronter_Fortress_I18n::current_lang();
		$langs   = Affronter_Fortress_I18n::supported_languages();
		$mp_url  = admin_url( 'admin.php?page=' . Affronter_Fortress_Marketplace::PAGE_SLUG );
		$posture = Affronter_Fortress_Extensions::security_posture();
		?>
<div class="wrap aff-wrap" id="aff-ops-root">
<header class="aff-head">
  <div>
    <h1>🛡️ Affronter Fortress Ops &amp; AI Console <small>v<?php echo esc_html( AFFRONTER_FORTRESS_VERSION ); ?></small></h1>
    <p>Zero Trust · 50-Extension Marketplace (6 Power-Packs · Claude.ai · Zapier/Slack-Killer) · 25-Agent AI Team · Chat Media &amp; Mic Studio · 10 Weltuhren · 12 Mars Magiccards · SMTP/SFTP Pinning</p>
  </div>
  <div class="aff-lock">
    <a class="aff-pill aff-pill--mars" href="<?php echo esc_url( $mp_url ); ?>" style="text-decoration:none;">🛒 Marketplace (<?php echo (int) $posture['active_extensions']; ?>/<?php echo (int) $posture['total_extensions']; ?>)</a>
    <button type="button" class="aff-pill aff-pill--ghost" id="aff-cmd-open" title="Befehlspalette öffnen (Strg+K / ⌘K)">⌘K</button>
    <button type="button" class="aff-pill aff-pill--ghost" id="aff-theme-toggle" aria-pressed="false">🌙 Mars Night</button>
    <select id="aff-lang-switch" aria-label="<?php echo esc_attr( Affronter_Fortress_I18n::t( 'lang_label', $lang ) ); ?>" style="max-width:170px;">
      <?php foreach ( $langs as $code => $label ) : ?>
        <option value="<?php echo esc_attr( $code ); ?>" <?php selected( $lang, $code ); ?>><?php echo esc_html( $label ); ?></option>
      <?php endforeach; ?>
    </select>
    <span class="aff-mars-badge" id="aff-mars-sol-chip">🔴 Sol --</span>
    <span id="aff-lock-state"></span>
    <button class="button" id="aff-unlock">Step-up</button>
    <button class="button" id="aff-lock">Sperren</button>
  </div>
</header>

<?php if ( ! Affronter_Fortress_Security::writes_allowed() ) : ?>
<div class="notice notice-warning inline"><p><strong>WordPress-Dateisperre aktiv:</strong> Dashboard, AI, Skills, Notebook, Scans und lokale Operations-Konsole funktionieren; Dateischreibvorgänge sind blockiert. Eine bewusste Ausnahme ist über <code>AFFRONTER_FORTRESS_OVERRIDE_FILE_LOCK</code> möglich.</p></div>
<?php endif; ?>

<nav class="aff-tabs" aria-label="Fortress Bereiche">
  <button data-tab="dashboard" class="active">Dashboard &amp; Live-Stats</button>
  <button data-tab="files">Dateien &amp; Scan</button>
  <button data-tab="console">SSH / SFTP / SMTP</button>
  <button data-tab="ai">Agent Team &amp; Chat</button>
  <button data-tab="agents">25 Agenten (GFM)</button>
  <button data-tab="skills">Skills &amp; Extensions</button>
  <button data-tab="media">Media Studio</button>
  <button data-tab="providers">AI-Profile</button>
  <button data-tab="audit">Audit</button>
  <a class="aff-tab-link" href="<?php echo esc_url( $mp_url ); ?>">🛒 Marketplace (50) ↗</a>
</nav>

<section id="aff-tab-dashboard" class="aff-panel active">
  <!-- Zero-Trust Security Posture Ring + Marketplace Quick-Strip -->
  <div class="aff-posture-band">
    <div class="aff-posture-ring-card">
      <div class="aff-ring-wrap" aria-label="Security Posture Score">
        <svg viewBox="0 0 120 120" class="aff-ring-svg" role="img" aria-label="Security Score <?php echo (int) $posture['score']; ?> von 100">
          <circle cx="60" cy="60" r="50" class="aff-ring-bg"></circle>
          <circle cx="60" cy="60" r="50" class="aff-ring-fg" id="aff-posture-arc" stroke-dasharray="314.16" stroke-dashoffset="<?php echo esc_attr( (string) round( 314.16 * ( 1 - ( $posture['score'] / 100 ) ), 2 ) ); ?>"></circle>
        </svg>
        <div class="aff-ring-center">
          <strong id="aff-posture-grade"><?php echo esc_html( $posture['grade'] ); ?></strong>
          <small id="aff-posture-score"><?php echo (int) $posture['score']; ?>/100</small>
        </div>
      </div>
      <div class="aff-posture-info">
        <div class="aff-pill-group">
          <span class="aff-pill aff-pill--mars">🛡️ Zero-Trust Posture</span>
          <span class="aff-pill aff-pill--new">🔥 50 Extensions · +15 NEU v3.2</span>
        </div>
        <h3>Affronter Fortress Sicherheitsstatus &amp; AI-Cloud Ökosystem</h3>
        <div class="aff-chip-row" id="aff-posture-chips">
          <?php foreach ( $posture['checks'] as $chk ) : ?>
            <span class="aff-chip <?php echo ! empty( $chk['ok'] ) ? 'aff-chip--ok' : 'aff-chip--warn'; ?>"><?php echo ! empty( $chk['ok'] ) ? '✓ ' : '⚠ '; ?><?php echo esc_html( $chk['label'] ); ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="aff-mp-promo-card">
      <span class="aff-pill aff-pill--ochre">🛒 50 Extensions · 6 Power-Packs</span>
      <h3>Fortress Extension Marketplace</h3>
      <p class="aff-muted">Starte <strong>Claude.ai Bridge</strong>, <strong>Zapier-Killer Automation</strong>, <strong>Slack-Killer War Room</strong>, <strong>12k-Connector Bridge</strong>, <strong>OWASP/PQC Shields</strong> &amp; <strong>DevOps Cloud</strong> mit Pills, Chips &amp; Magiccards.</p>
      <div class="aff-row">
        <a class="button button-primary" href="<?php echo esc_url( $mp_url ); ?>">🛒 Zum 50-Extension-Marketplace</a>
        <a class="button" href="<?php echo esc_url( admin_url( 'options-general.php?page=' . Affronter_Fortress_Marketplace::SETTINGS_PAGE_SLUG ) ); ?>">⚙️ Einstellungen-Ansicht</a>
      </div>
    </div>
  </div>

  <!-- 10 Global World Clocks (Affronter Mars Sol Standard) -->
  <div class="aff-world-clocks" id="aff-world-clocks" aria-label="10 Weltuhren &amp; Mars Sol"></div>

  <hr class="aff-sep">
  <h2>Runtime, Integrität &amp; Sicherheitsstatus</h2>
  <div id="aff-runtime" class="aff-cards"></div>

  <hr class="aff-sep">
  <div class="aff-bar-head">
    <div>
      <h2>🔴 Statistic-Live-Dashboard (12 Mars Magiccards)</h2>
      <p class="aff-muted">Live-Auswertung deiner Portale inkl. Trennung zwischen eigenen Affronter-Plugins und WordPress-Verzeichnis-Plugins.</p>
    </div>
    <div class="aff-row"><button class="button button-primary" id="aff-stats-refresh">🔄 Statistiken aktualisieren</button></div>
  </div>
  <div id="aff-live-stats-grid" class="aff-magic-12"></div>

  <div class="aff-grid2" style="margin-top:14px;">
    <div class="aff-card">
      <h3>🧩 Eigene Plugins vs. WordPress-Verzeichnis</h3>
      <div id="aff-plugin-split"></div>
    </div>
    <div class="aff-card">
      <h3>⚙️ CPT- / Portal-Quellzuordnung</h3>
      <p class="aff-muted">Falls ein Modul einen eigenen Custom-Post-Type-Slug verwendet, hier kommagetrennt ergänzen:</p>
      <div class="aff-map-grid">
        <label>Wiki CPTs <input id="aff-map-wiki" value="<?php echo esc_attr( $map['wiki_cpt'] ); ?>"></label>
        <label>Forum CPTs <input id="aff-map-forum" value="<?php echo esc_attr( $map['forum_cpt'] ); ?>"></label>
        <label>Webkatalog CPTs <input id="aff-map-webcatalog" value="<?php echo esc_attr( $map['webcatalog_cpt'] ); ?>"></label>
        <label>Kleinanzeigen CPTs <input id="aff-map-classifieds" value="<?php echo esc_attr( $map['classifieds_cpt'] ); ?>"></label>
        <label>Immobilien CPTs <input id="aff-map-realestate" value="<?php echo esc_attr( $map['realestate_cpt'] ); ?>"></label>
        <label>Shop CPTs <input id="aff-map-shop" value="<?php echo esc_attr( $map['shop_cpt'] ); ?>"></label>
        <label>Git Repo CPTs <input id="aff-map-git" value="<?php echo esc_attr( $map['git_cpt'] ); ?>"></label>
        <label>Photo-Blog CPTs <input id="aff-map-photoblog" value="<?php echo esc_attr( $map['photoblog_cpt'] ); ?>"></label>
      </div>
      <button class="button button-primary" id="aff-map-save" style="margin-top:10px;">Zuordnung speichern</button>
    </div>
  </div>

  <hr class="aff-sep">
  <div class="aff-bar-head">
    <div>
      <h2>👁️ Live-Besucher-Dashboard (Menschen, Suchmaschinen-Robots &amp; AI-Bots · IP DSGVO-verdeckt)</h2>
      <p class="aff-muted">Alle IP-Adressen werden vor Speicherung strikt maskiert (z. B. <code>203.0.xxx.xxx</code>). Erkennt GPTBot, ClaudeBot, Google-Extended, PerplexityBot, Googlebot, Bingbot &amp; echte Besucher.</p>
    </div>
    <div class="aff-row">
      <label><input type="checkbox" id="aff-vis-track-toggle" checked> Tracking aktiv</label>
      <label><input type="checkbox" id="aff-vis-autorefresh" checked> Live 10s</label>
      <button class="button" id="aff-vis-refresh">Aktualisieren</button>
      <button class="button button-link-delete" id="aff-vis-clear">Log leeren</button>
    </div>
  </div>
  <div id="aff-visitors-summary" class="aff-cards"></div>
  <div class="aff-row" id="aff-vis-filters">
    <button class="button button-primary aff-vis-filter" data-filter="all">Alle</button>
    <button class="button aff-vis-filter" data-filter="human">👤 Menschen</button>
    <button class="button aff-vis-filter" data-filter="search_bot">🔎 Suchmaschinen-Robots</button>
    <button class="button aff-vis-filter" data-filter="ai_bot">🤖 AI-Bots</button>
    <button class="button aff-vis-filter" data-filter="other_bot">🕷️ Sonstige Bots</button>
  </div>
  <div class="aff-mars-excel-wrap"><table class="aff-mars-excel" id="aff-visitors-table"><thead><tr><th>Zeit (UTC)</th><th>Typ</th><th>Client / Bot</th><th>Pfad</th><th>Referrer</th><th>Maskierte IP</th></tr></thead><tbody></tbody></table></div>
</section>

<section id="aff-tab-files" class="aff-panel">
  <div class="aff-grid2">
    <div>
      <h2>Datei-Explorer</h2>
      <div class="aff-row"><input id="aff-file-path" value="wp-content" aria-label="Pfad"><button class="button button-primary" id="aff-file-load">Öffnen</button><button class="button" id="aff-scan">Heuristisch scannen</button></div>
      <div id="aff-file-list" class="aff-list"></div>
    </div>
    <div>
      <h2>Editor</h2>
      <div id="aff-current-file" class="aff-muted">Keine Datei geöffnet</div>
      <textarea id="aff-editor" rows="24" spellcheck="false"></textarea>
      <button class="button button-primary" id="aff-file-save">Mit Snapshot speichern</button>
    </div>
  </div>
  <pre id="aff-scan-output" class="aff-output"></pre>
</section>

<section id="aff-tab-console" class="aff-panel">
  <h2>Lokale Operations-Konsole (ohne ssh2)</h2>
  <p id="aff-console-note"></p>
  <div class="aff-row"><select id="aff-local-command"></select><button class="button button-primary" id="aff-local-run">Ausführen</button></div>
  <pre id="aff-console-output" class="aff-output"></pre>

  <hr class="aff-sep">
  <h2>🔐 SFTP-Profil &amp; sicherer Verbindungstest (Host-Key SHA256:Base64)</h2>
  <p>SFTP läuft über PHP-cURL mit <strong>SHA-256-Host-Key-Pinning</strong> (ohne <code>ext-ssh2</code>).</p>
  <div class="aff-grid3">
    <input id="aff-ssh-label" placeholder="Profilname (z. B. All-Inkl SFTP)">
    <input id="aff-ssh-host" placeholder="w01xxxxx.kasserver.com">
    <input id="aff-ssh-port" type="number" value="22">
    <input id="aff-ssh-user" placeholder="SSH/SFTP-Benutzer">
    <input id="aff-ssh-password" type="password" autocomplete="new-password" placeholder="SFTP-Passwort (AES-256-GCM)">
    <input id="aff-ssh-fp" placeholder="SHA256:Base64 (cURL) oder 64× Hex (ssh2)">
    <button type="button" class="button" id="aff-ssh-probe">🔍 Host-Key abrufen (Port 22)</button>
    <button class="button button-primary" id="aff-ssh-save">SFTP-Profil speichern</button>
  </div>
  <div id="aff-ssh-keys-out" class="aff-muted" style="margin:6px 0;"></div>
  <div class="aff-row"><select id="aff-ssh-profile"></select><button class="button button-primary" id="aff-sftp-test">SFTP-Verbindung testen</button><button type="button" class="button" id="aff-sftp-debug">🩺 SFTP-Diagnose (Schritt-für-Schritt)</button></div>

  <div class="aff-card" style="margin-top:14px;">
    <h3>🧮 SHA256:Base64 Generator &amp; Konverter (Windows PowerShell &amp; All-Inkl)</h3>
    <div class="aff-grid2">
      <div>
        <label><strong>64× Hex-Fingerprint ODER OpenSSH <code>.pub</code> / <code>ssh-keyscan</code>-Zeile → SHA256:Base64:</strong></label>
        <div class="aff-row"><input id="aff-fp-hex-in" placeholder="64× Hex (aa:bb:...) ODER ssh-ed25519 AAAAC3..."><button class="button" id="aff-fp-convert">→ SHA256:Base64</button></div>
        <div class="aff-muted">Ergebnis: <code id="aff-fp-b64-out">—</code> <button class="button button-small" id="aff-fp-use-ssh">In SFTP-Feld übernehmen</button> <button class="button button-small" id="aff-fp-use-smtp">In SMTP-Feld übernehmen</button></div>
      </div>
      <div>
        <label><strong>Live Server-Probe (SFTP Port 22 &amp; SMTP TLS Port 587 / 465 / 443):</strong></label>
        <div class="aff-row"><input id="aff-probe-host" placeholder="Host (z. B. w021d52f.kasserver.com)"><input id="aff-probe-port" type="number" value="22" style="max-width:95px;"><button class="button button-primary" id="aff-tls-probe">🔍 SHA256:Base64 abrufen</button></div>
        <div class="aff-muted">Gefundener Pin: <code id="aff-probe-out">—</code></div>
      </div>
    </div>
    <p class="aff-muted" style="margin-top:8px;"><strong>Windows CMD / PowerShell (SFTP Port 22 ohne UTF-16-Pipe-Fehler):</strong> <code>cmd /c "ssh-keyscan -p 22 dein-server.kasserver.com &gt; %TEMP%\k.pub &amp;&amp; ssh-keygen -lf %TEMP%\k.pub -E sha256"</code></p>
  </div>

  <hr class="aff-sep">
  <h2>📧 SMTP-Profil &amp; Sicherer Verbindungstest (STARTTLS/SSL + AUTH + SHA256:Base64 Pinning)</h2>
  <p>Prüft All-Inkl- oder Enterprise-SMTP-Server direkt per <code>stream_socket_client</code> inkl. Zertifikatsprüfung, optionalem SHA256:Base64-Pin, AUTH LOGIN und optionaler Testmail.</p>
  <div class="aff-grid3">
    <input id="aff-smtp-label" placeholder="Profilname (z. B. All-Inkl SMTP)">
    <input id="aff-smtp-host" placeholder="w01xxxx.kasserver.com">
    <input id="aff-smtp-port" type="number" value="587">
    <select id="aff-smtp-enc"><option value="tls">STARTTLS (Port 587)</option><option value="ssl">SSL / SMTPS (Port 465)</option></select>
    <input id="aff-smtp-user" placeholder="SMTP-Benutzer / Postfach">
    <input id="aff-smtp-password" type="password" autocomplete="new-password" placeholder="SMTP-Passwort (AES-256-GCM)">
    <input id="aff-smtp-from-email" placeholder="Absender-E-Mail">
    <input id="aff-smtp-from-name" placeholder="Absendername" value="Affronter Fortress">
    <input id="aff-smtp-fp" placeholder="Optional: TLS-Pin SHA256:Base64">
    <button type="button" class="button" id="aff-smtp-probe">🔍 TLS-Pin abrufen</button>
    <button class="button button-primary" id="aff-smtp-save">SMTP-Profil speichern</button>
  </div>
  <div class="aff-row">
    <select id="aff-smtp-profile"></select>
    <input id="aff-smtp-test-to" placeholder="Optional: Testmail-Empfänger (E-Mail)">
    <button class="button button-primary" id="aff-smtp-test">📧 SMTP sicher testen</button>
  </div>

  <details id="aff-remote-shell"><summary>Optionale Remote-Shell (nur wenn ext-ssh2 vorhanden)</summary><div class="aff-row"><input id="aff-ssh-command" placeholder="Allowlist: uptime, df -h, ls ..."><button class="button button-primary" id="aff-ssh-run">Remote ausführen</button></div></details>
</section>

<section id="aff-tab-ai" class="aff-panel aff-chat-shell">
  <aside class="aff-chat-side">
    <button class="button button-primary" id="aff-project-new">+ Projekt</button>
    <div id="aff-projects"></div>
    <hr>
    <button class="button" id="aff-chat-new">+ Neuer Chat</button>
    <div id="aff-chats"></div>
    <hr>
    <h3>Agent-Tabs (max. 25)</h3>
    <div id="aff-team-tabs"></div>
  </aside>
  <main class="aff-chat-main">
    <div class="aff-ai-identity">
      <h2><?php echo esc_html( 'Affronter Cloud AI-Ecosystem - HostingSuite - AI-Agenten-Team' ); ?></h2>
      <p><em><?php echo esc_html( 'Per aspera ad Martem' ); ?></em> <span aria-hidden="true">—</span> <?php echo esc_html( 'Through hardships to Mars' ); ?></p>
    </div>
    <div class="aff-chat-toolbar">
      <select id="aff-chat-profile" aria-label="Einzelagent-Profil"></select>
      <select id="aff-chat-mode" aria-label="Chat-Ausgabe-Modus">
        <option value="chat">💬 Text-Chat</option>
        <option value="image">🖼️ Bild im Chat (Nano Banana)</option>
        <option value="video">🎬 Video im Chat (Omni 1.2)</option>
        <option value="music">🎵 Musik im Chat (Lyria 4)</option>
        <option value="radio">📻 Radio-Voice im Chat (3.8 TTS)</option>
      </select>
      <select id="aff-chat-radio-preset" aria-label="Radio-Preset" style="display:none;">
        <option value="radio-fm">📻 Warm FM Host</option>
        <option value="radio-news">📰 News Anchor</option>
        <option value="radio-mars">🔴 Mars Sol 104.8 DJ</option>
        <option value="radio-jingle">⚡ Spot / Jingle</option>
      </select>
      <label><input type="checkbox" id="aff-chat-persist" checked> verschlüsselt speichern</label>
      <select id="aff-export-format"><option>md</option><option>pdf</option><option>html</option><option>pptx</option><option>xlsx</option><option>docx</option><option>json</option><option>php</option><option>txt</option><option>code</option></select>
      <button class="button" id="aff-chat-export">Chat exportieren</button>
      <button class="button" id="aff-notebook-toggle">Notebook</button>
      <button class="button-link-delete" id="aff-chat-delete">Chat löschen</button>
    </div>
    <div class="aff-chat-work">
      <div id="aff-messages" class="aff-messages" aria-live="polite"></div>
      <aside id="aff-notebook" class="aff-notebook" hidden>
        <h3>Persönliches Notebook</h3>
        <input id="aff-note-title" placeholder="Notiztitel">
        <input id="aff-note-tags" placeholder="Tags">
        <textarea id="aff-note-text" rows="8" placeholder="Persönliche Notiz (GFM Markdown unterstützt) …"></textarea>
        <input id="aff-note-message" type="hidden" value="0">
        <button class="button button-primary" id="aff-note-save">Notiz speichern</button>
        <div id="aff-notes"></div>
      </aside>
    </div>
    <div class="aff-compose">
      <div class="aff-chat-mic-bar">
        <button type="button" class="button button-small" id="aff-chat-mic-record">🎙️ Sprache aufnehmen</button>
        <button type="button" class="button button-small" id="aff-chat-mic-text" disabled>🎙️→📝 Diktat</button>
        <button type="button" class="button button-small" id="aff-chat-mic-image" disabled>🎙️→🖼️ Bild</button>
        <button type="button" class="button button-small" id="aff-chat-mic-video" disabled>🎙️→🎬 Video</button>
        <button type="button" class="button button-small" id="aff-chat-mic-radio" disabled>🎙️→📻 Radio-Voice</button>
        <button type="button" class="button button-small" id="aff-chat-mic-music" disabled>🎙️→🎵 Musik</button>
        <span id="aff-chat-mic-status" class="aff-muted" style="font-size:11px;margin-bottom:0;">Slash-Befehle: <code>/bild</code>, <code>/video</code>, <code>/musik</code>, <code>/radio</code></span>
      </div>
      <div class="aff-compose-row">
        <textarea id="aff-prompt" rows="4" placeholder="Nachricht (GFM Markdown) oder /bild, /video, /musik, /radio …"></textarea>
        <div class="aff-compose-actions"><button class="button button-primary" id="aff-send">Einzelagent</button><button class="button button-primary" id="aff-team-send">Agent-Team</button></div>
      </div>
    </div>
  </main>
</section>

<section id="aff-tab-agents" class="aff-panel">
  <div class="aff-bar-head">
    <div>
      <h2>🤖 Affronter AI-Team — bis zu 25 Agentenprofile</h2>
      <p class="aff-muted">10 vordefinierte Standard-Agenten inkl. erweitertem Secure-Coding-Standard (PDF), GitHub-Flavored Markdown + HTML Editor &amp; Avataren (Upload, Gravatar, Favatar, Emoji).</p>
    </div>
    <div class="aff-row">
      <button class="button button-primary" id="aff-agents-seed">🔄 10 Standard-Agenten laden / aktualisieren</button>
      <button class="button" id="aff-agents-export">📤 Team JSON Export</button>
    </div>
  </div>

  <div class="aff-grid3">
    <input id="aff-agent-id" type="hidden">
    <input id="aff-agent-name" placeholder="Agentenname">
    <input id="aff-agent-role" placeholder="Rolle / Fachgebiet">
    <select id="aff-agent-profile"></select>
    <input id="aff-agent-color" type="color" value="#315ad8" title="Akzentfarbe">
    <label><input id="aff-agent-web" type="checkbox"> Web Search (Grounding)</label>
    <label><input id="aff-agent-dashboard" type="checkbox"> WP-Dashboard-Kontext (read-only)</label>
  </div>

  <!-- Agent Avatar Studio -->
  <div class="aff-card aff-avatar-studio" style="margin:12px 0;">
    <h3>🎨 Agenten-Avatar Studio (Emoji, Mediathek-Upload, Gravatar, Favatar, Initialen)</h3>
    <div class="aff-avatar-row">
      <div class="aff-avatar-preview" id="aff-agent-avatar-preview">🤖</div>
      <div class="aff-avatar-controls">
        <div class="aff-grid3">
          <select id="aff-agent-avatar-type" aria-label="Avatar-Typ">
            <option value="emoji">Emoji / Symbol</option>
            <option value="upload">WordPress Mediathek Upload</option>
            <option value="gravatar">Gravatar (E-Mail)</option>
            <option value="favatar">Favatar / Site-Icon</option>
            <option value="initials">Initialen-Badge</option>
          </select>
          <input id="aff-agent-avatar-emoji" placeholder="Emoji z. B. 🛡️ 🤖 🚀 🔐" value="🤖">
          <input id="aff-agent-avatar-email" type="email" placeholder="Gravatar E-Mail (optional)">
        </div>
        <div class="aff-row">
          <input id="aff-agent-avatar-att" type="hidden" value="0">
          <input id="aff-agent-avatar-url" type="url" placeholder="Favatar / HTTPS Bild-URL (optional)">
          <button type="button" class="button" id="aff-agent-avatar-upload">🖼️ Bild hochladen / Mediathek</button>
          <button type="button" class="button" id="aff-agent-avatar-clear">Zurücksetzen</button>
        </div>
        <div class="aff-emoji-bar" aria-label="Emoji Schnellauswahl">
          <?php foreach ( array( '🛡️', '🔐', '🤖', '✨', '🧠', '📊', '⚖️', '🪐', '🚨', '🔍', '🚀', '💻', '🌐', '⚡' ) as $em ) : ?>
            <button type="button" class="button button-small aff-emoji-pick" data-emoji="<?php echo esc_attr( $em ); ?>"><?php echo esc_html( $em ); ?></button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- GitHub-Flavored Markdown (GFM + HTML) + Source Editor -->
  <div class="aff-gfm-shell">
    <div class="aff-gfm-header">
      <div class="aff-gfm-tabs" role="tablist">
        <button type="button" class="button button-primary aff-gfm-mode active" data-mode="markdown">📝 GFM Markdown</button>
        <button type="button" class="button aff-gfm-mode" data-mode="source">&lt;/&gt; Quelltext / HTML</button>
        <button type="button" class="button aff-gfm-mode" data-mode="preview">👁️ Vorschau (GFM + Safe HTML)</button>
      </div>
      <span class="aff-muted" id="aff-gfm-stats">0 Wörter · 0 Zeichen (max. 24.000)</span>
    </div>
    <div class="aff-gfm-toolbar" id="aff-gfm-toolbar">
      <button type="button" class="button button-small aff-gfm-ins" data-wrap="## |">H2</button>
      <button type="button" class="button button-small aff-gfm-ins" data-wrap="### |">H3</button>
      <button type="button" class="button button-small aff-gfm-ins" data-wrap="**|**"><strong>B</strong></button>
      <button type="button" class="button button-small aff-gfm-ins" data-wrap="*|*"><em>I</em></button>
      <button type="button" class="button button-small aff-gfm-ins" data-wrap="~~|~~"><del>S</del></button>
      <button type="button" class="button button-small aff-gfm-ins" data-wrap="`|`">`Code`</button>
      <button type="button" class="button button-small aff-gfm-ins" data-insert="<?php echo esc_attr( "\n```php\n// PHP 7.4+ WordPress-native\n```\n" ); ?>">Codeblock</button>
      <button type="button" class="button button-small aff-gfm-ins" data-insert="<?php echo esc_attr( "\n| Bereich | Regel |\n|---|---|\n| AuthZ | `current_user_can()` |\n" ); ?>">Tabelle</button>
      <button type="button" class="button button-small aff-gfm-ins" data-insert="<?php echo esc_attr( "\n- [ ] Checkliste Punkt\n" ); ?>">Tasklist</button>
      <button type="button" class="button button-small aff-gfm-ins" data-wrap="> |">Zitat</button>
      <button type="button" class="button button-small aff-gfm-ins" data-insert="<?php echo esc_attr( "\n<details>\n<summary><strong>Details aufklappen</strong></summary>\n\nInhalt hier …\n\n</details>\n" ); ?>">&lt;details&gt;</button>
      <button type="button" class="button button-small aff-gfm-ins" data-insert="<?php echo esc_attr( "\n- **OWASP Top 10:2021:** Nonces, `current_user_can()`, `$wpdb->prepare()`, `esc_html()`, SSRF Allowlist, Redact Secrets, 4-Step Rollback Patch.\n" ); ?>">🔐 Secure-Coding-Block</button>
    </div>
    <textarea id="aff-agent-instructions" rows="12" spellcheck="false" placeholder="Systemanweisung in GitHub-Flavored Markdown (GFM) &amp; HTML …"></textarea>
    <div id="aff-agent-gfm-preview" class="aff-gfm-preview" hidden></div>
  </div>

  <fieldset style="margin-top:12px;"><legend>Skills</legend><div id="aff-agent-skills" class="aff-check-grid"></div></fieldset>
  <div class="aff-row">
    <button class="button button-primary" id="aff-agent-save">Agent speichern</button>
    <button class="button" id="aff-agent-reset">Neu / Zurücksetzen</button>
  </div>
  <div id="aff-agents" class="aff-list"></div>
</section>

<section id="aff-tab-skills" class="aff-panel">
  <div class="aff-grid2">
    <div><h2>Skill-Import</h2><p>Kompatibles ZIP: <code>skill.json</code> und/oder <code>SKILL.md</code>. Nur JSON/Markdown/Text; kein ausführbarer Code.</p><input id="aff-skill-file" type="file" accept=".zip"><button class="button button-primary" id="aff-skill-import">Skill-ZIP importieren</button><div id="aff-skills" class="aff-list"></div></div>
    <div>
      <div class="aff-bar-head">
        <div>
          <h2>🛒 Extension-Marktplatz (Schnellansicht)</h2>
          <p class="aff-muted">Alle <strong>35 Extensions (+25 NEU in v3.1)</strong> inkl. 5 Ein-Klick Power-Packs, Pills, Chips, Magiccards &amp; Live-Audits findest du auf der eigenen Marketplace-Seite.</p>
        </div>
        <a class="button button-primary" href="<?php echo esc_url( $mp_url ); ?>">🛒 Vollständigen Marketplace öffnen ↗</a>
      </div>
      <div class="aff-row">
        <input id="aff-extension-file" type="file" accept=".zip">
        <button class="button button-primary" id="aff-extension-import">Deklarative Extension importieren</button>
      </div>
      <div id="aff-extensions" class="aff-cards"></div>
    </div>
  </div>
</section>

<section id="aff-tab-media" class="aff-panel">
  <h2>🎨 Affronter Media Studio — Gemini, OpenAI &amp; xAI Kreativ-Suite</h2>
  <p>Volle Unterstützung für <strong>Google Gemini Interactions API (<code>v1beta</code>)</strong> — inkl. <strong>Nano Banana 3 / 2.1</strong> (bis <code>8K</code>, RGBA-Transparenz &amp; Layered SVG), <strong>Gemini 3.8 TTS &amp; Radio-Voice</strong>, <strong>Gemini Transcribe 1</strong> (Mikrofon-zu-Bild/Video/Radio/Musik), <strong>Lyria 4 / 3.5</strong> (48 kHz KI-Musik), <strong>Gemini Omni 1.2 Flash</strong> (HD/4K Video + natives Audio), <strong>Deep Research</strong>, <strong>Decision 2</strong> &amp; <strong>Embedding 2</strong> — sowie OpenAI &amp; xAI.</p>

  <div class="aff-row">
    <select id="aff-media-profile" aria-label="AI-Profil"></select>
    <select id="aff-media-type" aria-label="Medientyp">
      <option value="image">🖼️ Text zu Bild (Nano Banana 3 / 2.1 / OpenAI / xAI)</option>
      <option value="svg">✒️ Layered Vector SVG (Gemini Nano Banana 3)</option>
      <option value="speech">🎙️ Text zu Sprache / TTS &amp; Dialog (Gemini 3.8 / OpenAI)</option>
      <option value="radio">📻 Radio-Voice Studio Spot (Gemini 3.8 Broadcast TTS)</option>
      <option value="music">🎵 KI-Musik + Lyrics (Gemini Lyria 4 / 3.5)</option>
      <option value="video">🎬 Text zu Video + Audio (Gemini Omni 1.2 / xAI)</option>
      <option value="deep-research">🔬 Deep Research Dossier (Gemini Agent, async)</option>
      <option value="decision">⚖️ Calibrated Decision Check (Gemini Decision 2)</option>
      <option value="embedding">📐 Semantic Embedding Vektor (Gemini Embedding 2)</option>
      <option value="text">📝 KI-Text / Fachartikel (GFM Markdown)</option>
      <option value="summary">📋 Strukturierte Zusammenfassung</option>
      <option value="music-brief">🎼 Musik-Briefing (portabel)</option>
      <option value="video-brief">🎞️ Video-Briefing (portabel)</option>
    </select>
    <button class="button button-primary" id="aff-media-generate">🚀 Erzeugen &amp; Vorschau</button>
  </div>

  <div class="aff-grid3 aff-media-opts" style="margin:10px 0;">
    <select id="aff-media-model-override" aria-label="Modell-Auswahl">
      <option value="">Modell: Profil-Standard / Auto</option>
      <optgroup label="Gemini Bild (Nano Banana)">
        <option value="gemini-nano-banana-3">gemini-nano-banana-3 (1K–8K, RGBA, SVG)</option>
        <option value="gemini-nano-banana-2.1">gemini-nano-banana-2.1 (Schnell bis 4K)</option>
        <option value="gemini-3-pro-image">gemini-3-pro-image (Studio Pro)</option>
        <option value="gemini-3.1-flash-lite-image">gemini-3.1-flash-lite-image (Ultra-Fast)</option>
      </optgroup>
      <optgroup label="Gemini Sprache &amp; Musik">
        <option value="gemini-3.8-flash-tts">gemini-3.8-flash-tts (Expressive TTS)</option>
        <option value="gemini-3.8-flash-lite-tts">gemini-3.8-flash-lite-tts (Fast TTS)</option>
        <option value="lyria-4">lyria-4 (48 kHz Flagship Songs)</option>
        <option value="lyria-3.5">lyria-3.5 (44.1 kHz Songs / Image-to-Music)</option>
        <option value="lyria-3-clip-preview">lyria-3-clip-preview (30s Loops)</option>
      </optgroup>
      <optgroup label="Gemini Video, Research &amp; Decisions">
        <option value="gemini-omni-1.2-flash">gemini-omni-1.2-flash (HD/4K Video + Audio)</option>
        <option value="deep-research-preview-04-2026">deep-research-preview-04-2026 (Fast Research)</option>
        <option value="deep-research-max-preview-04-2026">deep-research-max-preview-04-2026 (Max Research)</option>
        <option value="gemini-decision-2">gemini-decision-2 (Zero-Token Scoring)</option>
        <option value="gemini-embedding-2">gemini-embedding-2 (Multimodal Vector)</option>
      </optgroup>
    </select>
    <select id="aff-media-aspect" aria-label="Seitenverhältnis">
      <option value="16:9">Seitenverhältnis: 16:9 (Widescreen / Hero)</option>
      <option value="21:9">Seitenverhältnis: 21:9 (Ultrawide / Banner 1250×650)</option>
      <option value="3:2">Seitenverhältnis: 3:2 (Editorial Foto)</option>
      <option value="4:3">Seitenverhältnis: 4:3 (Klassisch)</option>
      <option value="1:1">Seitenverhältnis: 1:1 (Quadrat / Avatar)</option>
      <option value="3:4">Seitenverhältnis: 3:4 (Poster Hochformat)</option>
      <option value="9:16">Seitenverhältnis: 9:16 (Reels / Shorts)</option>
    </select>
    <select id="aff-media-size" aria-label="Auflösung">
      <option value="2K">Auflösung: 2K (Empfohlen)</option>
      <option value="1K">Auflösung: 1K (Schnell / 720p)</option>
      <option value="4K">Auflösung: 4K (Ultra HD)</option>
      <option value="8K">Auflösung: 8K (Nano Banana 3 Max)</option>
      <option value="720P">Video: 720p</option>
      <option value="1080P">Video: 1080p Full HD</option>
    </select>
    <select id="aff-media-bg" aria-label="Hintergrund">
      <option value="auto">Hintergrund: Auto</option>
      <option value="opaque">Hintergrund: Vollflächig (Opaque)</option>
      <option value="transparent">Hintergrund: Transparent RGBA PNG (Nano Banana 3)</option>
    </select>
    <select id="aff-media-mime" aria-label="Bildformat">
      <option value="image/png">Format: PNG (Verlustfrei)</option>
      <option value="image/jpeg">Format: JPEG (Web / 1250×650 Banner)</option>
    </select>
    <select id="aff-media-voice" aria-label="TTS-Stimme">
      <option value="Kore">TTS Stimme: Kore (Klar &amp; Professionell)</option>
      <option value="Puck">TTS Stimme: Puck (Lebendig)</option>
      <option value="Fola">TTS Stimme: Fola (Live Default)</option>
      <option value="Aoede">TTS Stimme: Aoede (Warm &amp; Ruhig)</option>
      <option value="Charon">TTS Stimme: Charon (Tief &amp; Seriös)</option>
      <option value="Fenrir">TTS Stimme: Fenrir (Markant)</option>
      <option value="Zephyr">TTS Stimme: Zephyr (Modern)</option>
      <option value="Leda">TTS Stimme: Leda (Sanft)</option>
      <option value="Orus">TTS Stimme: Orus (Dokumentarisch)</option>
    </select>
    <input id="aff-media-style" value="warm and authoritative" placeholder="TTS Stil (z. B. warm and authoritative, whispered urgently)">
    <select id="aff-media-radio-preset" aria-label="Radio-Voice Stil">
      <option value="radio-fm">📻 Radio-Stil: Warm FM Studio Host</option>
      <option value="radio-news">📰 Radio-Stil: Eilmeldung / News Anchor</option>
      <option value="radio-mars">🔴 Radio-Stil: Mars Sol 104.8 Night DJ</option>
      <option value="radio-jingle">⚡ Radio-Stil: High-Impact Jingle / Spot</option>
    </select>
    <label style="display:flex;align-items:center;gap:6px;font-size:12px;"><input type="checkbox" id="aff-media-radio-script"> KI schreibt Radio-Spot vorab</label>
  </div>

  <div class="aff-row aff-mic-bar" style="margin-bottom:8px;padding:8px 10px;border-radius:8px;background:rgba(193,68,14,0.08);border:1px solid rgba(193,68,14,0.35);">
    <button type="button" class="button" id="aff-mic-record">🎙️ Mikrofon aufnehmen</button>
    <button type="button" class="button" id="aff-mic-text" disabled>🎙️→📝 Diktat in Prompt</button>
    <button type="button" class="button" id="aff-mic-image" disabled>🎙️→🖼️ Bild</button>
    <button type="button" class="button" id="aff-mic-video" disabled>🎙️→🎬 Video</button>
    <button type="button" class="button" id="aff-mic-radio" disabled>🎙️→📻 Radio-Voice</button>
    <button type="button" class="button" id="aff-mic-music" disabled>🎙️→🎵 Musik</button>
    <span id="aff-mic-status" class="aff-muted">Mikrofon bereit (Gemini Transcribe 1)</span>
  </div>

  <div class="aff-row aff-media-presets" style="margin-bottom:8px;">
    <span class="aff-muted">Schnell-Presets:</span>
    <button type="button" class="button button-small aff-media-preset" data-preset="impressum">🏛️ Impressum-Foto (affronter-group.com)</button>
    <button type="button" class="button button-small aff-media-preset" data-preset="mars-svg">🪐 Mars Sol Layered SVG</button>
    <button type="button" class="button button-small aff-media-preset" data-preset="tts-dialog">🎙️ Multi-Speaker Podcast Dialog</button>
    <button type="button" class="button button-small aff-media-preset" data-preset="radio-mars-spot">📻 Mars Sol Radio Broadcast</button>
    <button type="button" class="button button-small aff-media-preset" data-preset="lyria">🎵 Mars-Sol Synthwave (Lyria 4)</button>
    <button type="button" class="button button-small aff-media-preset" data-preset="omni-video">🎬 Enterprise AI Hero-Video (Omni 1.2)</button>
    <button type="button" class="button button-small aff-media-preset" data-preset="decision">⚖️ DDG/DSGVO Compliance Check</button>
  </div>

  <textarea id="aff-media-prompt" rows="8" placeholder="Prompt für Bild, SVG, Multi-Speaker TTS (Sprecher: Text), Radio-Voice, Lyria-4-Song, Omni-Video oder Deep Research …"></textarea>

  <div id="aff-media-stage" class="aff-card" style="margin-top:12px;" hidden>
    <div class="aff-bar-head">
      <strong id="aff-media-stage-title">Live-Medienvorschau</strong>
      <div class="aff-row">
        <button type="button" class="button button-small" id="aff-media-stage-dl">⬇️ Herunterladen</button>
        <button type="button" class="button button-small button-primary" id="aff-media-stage-wp">🖼️ In WordPress-Mediathek speichern</button>
      </div>
    </div>
    <div id="aff-media-stage-body" style="margin-top:10px;"></div>
  </div>

  <pre id="aff-media-output" class="aff-output"></pre>

  <details class="aff-card" style="margin-top:14px;">
    <summary><strong>🚀 Gemini API Capabilities &amp; Model Explorer (Aktueller Google Gemini Standard)</strong></summary>
    <div class="aff-grid3" style="margin-top:10px;">
      <div class="aff-stat-card">
        <h3>🖼️ Nano Banana 3 &amp; 2.1</h3>
        <p class="aff-muted"><code>gemini-nano-banana-3</code> (Paid Tier): <code>1K</code>–<code>8K</code>, RGBA-Transparenz, Hard-Mask-Editing, <code>upscale</code> &amp; <code>svg_layering</code> (editierbare Vektor-Gruppen). <code>gemini-nano-banana-2.1</code> für schnelle <code>4K</code>-Generierung.</p>
      </div>
      <div class="aff-stat-card">
        <h3>🎙️ Gemini 3.8 TTS &amp; Transcribe 1</h3>
        <p class="aff-muted"><code>gemini-3.8-flash-tts</code>: Expressives Audio mit <code>speech_metadata.style</code>, Vocal-Tags (<code>&lt;short pause&gt;</code>, <code>&lt;laugh&gt;</code>, <code>&lt;sigh&gt;</code>), Multi-Speaker-Dialogen &amp; Voice Design/Remix. <code>gemini-transcribe-1</code>: Bis 8h STT in 93 Sprachen.</p>
      </div>
      <div class="aff-stat-card">
        <h3>🎵 Lyria 4 &amp; Lyria 3.5</h3>
        <p class="aff-muted"><code>lyria-4</code>: 48 kHz Stereo-Songs (45s–5 Min) inkl. Song-Plan &amp; Lyrics, Multi-Turn-Inpainting &amp; Single-Stem-Edits. <code>lyria-3.5</code> unterstützt zusätzlich <em>Image-to-Music</em> (bis 10 Bilder).</p>
      </div>
      <div class="aff-stat-card">
        <h3>🎬 Gemini Omni 1.2 Flash &amp; Genie 4</h3>
        <p class="aff-muted"><code>gemini-omni-1.2-flash</code>: <code>3s</code>–<code>15s</code> HD/<code>4K</code> Video mit nativ Synchron-Audio, Start/End-Keyframe-Übergängen &amp; Verlängerung bis <code>30s</code>. <code>models/genie-4</code>: Interaktive 24fps-Weltsimulation über WebRTC/WebSocket.</p>
      </div>
      <div class="aff-stat-card">
        <h3>🔬 Deep Research &amp; Antigravity Agent</h3>
        <p class="aff-muted"><code>deep-research-preview-04-2026</code> / <code>-max-</code>: Asynchrone Web- &amp; Datei-Recherchen mit Zitationen. <code>antigravity-preview-09-2026</code>: Managed Sandbox-Agent (Bash, Python, Node.js, Web).</p>
      </div>
      <div class="aff-stat-card">
        <h3>⚖️ Decisions 2 &amp; Embedding 2</h3>
        <p class="aff-muted"><code>gemini-decision-2</code>: Kalibrierte Ja/Nein- (<code>noul</code>), Choice- &amp; Rubric-Bewertungen über Text/Bild/PDF/Video mit <code>0</code> Output-Tokens. <code>gemini-embedding-2</code>: Multimodale Vektoren über 100+ Sprachen.</p>
      </div>
    </div>
  </details>
</section>

<section id="aff-tab-providers" class="aff-panel">
  <h2>AI-Verbindungs- und Endpoint-Profile</h2>
  <p>Offizielle Hosts werden erzwungen; Azure/Foundry/Copilot nur auf Microsoft-Domains. API-Keys werden AES-256-GCM-verschlüsselt.</p>
  <div class="aff-grid3">
    <input id="aff-ai-label" placeholder="Profilname">
    <select id="aff-ai-provider">
      <option value="gemini">Google Gemini</option>
      <option value="openai">OpenAI API</option>
      <option value="chatgpt">ChatGPT (OpenAI Responses API)</option>
      <option value="claude">Anthropic Claude</option>
      <option value="grok">xAI Grok</option>
      <option value="azure">Azure OpenAI</option>
      <option value="foundry">Azure AI Foundry</option>
      <option value="copilot">Microsoft Copilot Studio</option>
    </select>
    <input id="aff-ai-endpoint" placeholder="HTTPS Endpoint">
    <input id="aff-ai-model" list="aff-models" placeholder="Chat-Modell-ID / Deployment">
    <datalist id="aff-models"></datalist>
    <input id="aff-ai-image-model" placeholder="Bildmodell (optional)">
    <input id="aff-ai-audio-model" placeholder="Audiomodell (optional)">
    <input id="aff-ai-video-model" placeholder="Videomodell (optional)">
    <input id="aff-ai-version" placeholder="API-Version (optional)">
    <input id="aff-ai-key" type="password" autocomplete="new-password" placeholder="API-Key">
    <button class="button button-primary" id="aff-ai-save">Profil speichern</button>
  </div>
  <div id="aff-ai-profiles" class="aff-list"></div>
</section>

<section id="aff-tab-audit" class="aff-panel">
  <div class="aff-bar-head">
    <div>
      <h2>🔐 HMAC-verkettetes Audit (Mars-Excel Ansicht)</h2>
      <p class="aff-muted" id="aff-audit-summary">Manipulationssichere SHA-256 HMAC-Audit-Kette.</p>
    </div>
    <div class="aff-row">
      <input type="search" id="aff-audit-filter" placeholder="🔍 Bereich, Aktion oder Detail filtern …" style="min-width:220px;">
      <button type="button" class="button" id="aff-audit-load">🔄 Neu laden</button>
      <button type="button" class="button" id="aff-audit-csv">⬇️ CSV Export</button>
      <button type="button" class="button" id="aff-audit-json">⬇️ JSON Export</button>
    </div>
  </div>
  <div class="aff-mars-excel-wrap">
    <table class="aff-mars-excel" id="aff-audit-table">
      <thead><tr><th>#</th><th>Zeit (UTC)</th><th>Bereich</th><th>Aktion</th><th>Status</th><th>Detail</th><th>HMAC Hash</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
  <details style="margin-top:12px;">
    <summary style="cursor:pointer;font-weight:600;">Raw HMAC JSON anzeigen</summary>
    <pre id="aff-audit-output" class="aff-output" style="margin-top:8px;"></pre>
  </details>
</section>

<footer class="aff-mp-footer">
  <span><strong>Affronter II | AI-Development and Digital Services GmbH</strong> · Leopoldstraße 2–8, 32051 Herford, Deutschland</span>
  <span>Affronter Cloud AI-Ecosystem · Fortress Ops &amp; AI Console v<?php echo esc_html( AFFRONTER_FORTRESS_VERSION ); ?></span>
</footer>

<div id="aff-toast" role="status" aria-live="polite" hidden></div>

<dialog id="aff-stepup-modal" class="aff-dialog" closedby="any" aria-labelledby="aff-stepup-title">
  <div class="aff-dialog-head">
    <h2 id="aff-stepup-title">🔐 Sichere Step-up-Freigabe</h2>
    <button type="button" class="button aff-dialog-close" id="aff-stepup-cancel-x" aria-label="Abbrechen">✕</button>
  </div>
  <div class="aff-dialog-body">
    <p>Bestätige die sensible Aktion mit deinem WordPress-Passwort. Die Eingabe ist maskiert, wird nicht gespeichert und nach der Prüfung sofort aus dem Feld entfernt.</p>
    <form id="aff-stepup-form">
      <label for="aff-stepup-password">WordPress-Passwort</label>
      <input id="aff-stepup-password" type="password" autocomplete="current-password" spellcheck="false" required>
      <div class="aff-row" style="margin-top:14px;"><button class="button button-primary" type="submit">Für 15 Minuten freigeben</button><button class="button" type="button" id="aff-stepup-cancel">Abbrechen</button></div>
    </form>
  </div>
</dialog>

<dialog id="aff-cmd-dialog" class="aff-dialog" closedby="any" aria-labelledby="aff-cmd-title">
  <div class="aff-dialog-head">
    <h2 id="aff-cmd-title">⌘K Fortress Schnellbefehle</h2>
    <button type="button" class="button aff-dialog-close" id="aff-cmd-close" aria-label="Schließen">✕</button>
  </div>
  <div class="aff-dialog-body">
    <input type="search" id="aff-cmd-input" placeholder="Tab, Marketplace, Theme oder Aktion suchen …" style="width:100%;margin-bottom:10px;">
    <div id="aff-cmd-list" class="aff-cmd-list"></div>
  </div>
</dialog>
</div>
<?php
	}
}
register_activation_hook( __FILE__, array( 'Affronter_Fortress_Ops', 'activate' ) );
add_action( 'plugins_loaded', array( 'Affronter_Fortress_Ops', 'instance' ) );
