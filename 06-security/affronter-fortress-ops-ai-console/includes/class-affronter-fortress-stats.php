<?php
/** Live 12-Magiccards Site Statistics, GDPR-safe Visitor/Bot Telemetry & Self-Integrity Audit. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Affronter_Fortress_Stats {
	const VISITOR_TABLE = 'aff_fortress_visitors';
	const MAP_OPTION = 'affronter_fortress_stat_map_v1';
	const TRACK_OPTION = 'affronter_fortress_visitor_tracking_v1';

	public static function register() {
		add_action( 'template_redirect', array( __CLASS__, 'capture_visit' ), 99 );
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$table = $wpdb->prefix . self::VISITOR_TABLE;
		dbDelta( "CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			visited_at datetime NOT NULL,
			visitor_type varchar(20) NOT NULL,
			agent_name varchar(120) NOT NULL,
			ua_snippet varchar(220) NOT NULL DEFAULT '',
			request_path varchar(255) NOT NULL DEFAULT '/',
			referer_host varchar(190) NOT NULL DEFAULT '',
			masked_ip varchar(64) NOT NULL DEFAULT '0.0.xxx.xxx',
			ip_hash char(16) NOT NULL DEFAULT '',
			PRIMARY KEY (id),
			KEY type_time (visitor_type, visited_at),
			KEY visited_at (visited_at)
		) $charset;" );
	}

	public static function default_map() {
		return array(
			'wiki_cpt'        => 'wiki,epkb_post_type,docs,knowledge_base,betterdocs,aff_wiki',
			'forum_cpt'       => 'topic,reply,forum,aff_forum,forum_topic',
			'webcatalog_cpt'  => 'webcatalog,webkatalog,directory,listing,gd_place,aff_katalog,at_biz_dir',
			'classifieds_cpt' => 'classified,kleinanzeige,ad_listing,hp_listing,rtcl_listing,aff_classified',
			'realestate_cpt'  => 'property,immobilie,estate_property,real_estate,aff_immobilie,rem_property',
			'shop_cpt'        => 'product,download,aff_product',
			'git_cpt'         => 'git_repo,repository,aff_git',
			'photoblog_cpt'   => 'photo_blog,photoblog,aff_photoblog,gallery',
			'photoblog_cat'   => 'photo-blog,photoblog,fotoblog,photography',
		);
	}

	public static function get_map() {
		$saved = get_option( self::MAP_OPTION, array() );
		return is_array( $saved ) ? array_merge( self::default_map(), $saved ) : self::default_map();
	}

	public static function save_map( $data ) {
		$defaults = self::default_map();
		$clean = array();
		foreach ( $defaults as $k => $v ) {
			$raw = isset( $data[ $k ] ) ? (string) $data[ $k ] : $v;
			$parts = array_filter( array_map( 'sanitize_key', explode( ',', $raw ) ) );
			$clean[ $k ] = implode( ',', $parts );
		}
		update_option( self::MAP_OPTION, $clean, false );
		Affronter_Fortress_Security::audit( 'stats', 'map_save', 'ok', 'cpt_mapping' );
		return $clean;
	}

	public static function tracking_enabled() {
		return '0' !== (string) get_option( self::TRACK_OPTION, '1' );
	}

	public static function set_tracking( $enabled ) {
		update_option( self::TRACK_OPTION, $enabled ? '1' : '0', false );
		Affronter_Fortress_Security::audit( 'stats', 'tracking_toggle', 'ok', $enabled ? 'on' : 'off' );
		return (bool) $enabled;
	}

	/** Mask IPv4/IPv6 strictly before persistence (GDPR privacy-by-design). */
	public static function mask_ip( $ip ) {
		$ip = trim( (string) $ip );
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$parts = explode( '.', $ip );
			return $parts[0] . '.' . $parts[1] . '.xxx.xxx';
		}
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$chunks = explode( ':', $ip );
			$prefix = array_slice( $chunks, 0, 3 );
			return implode( ':', $prefix ) . ':xxxx:xxxx::xxxx';
		}
		return 'xxx.xxx.xxx.xxx';
	}

	private static function client_ip() {
		$candidates = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' );
		foreach ( $candidates as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				$raw = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
				if ( filter_var( $raw, FILTER_VALIDATE_IP ) ) {
					return $raw;
				}
			}
		}
		return '';
	}

	public static function classify_ua( $ua ) {
		$ua_str = (string) $ua;
		$ai_bots = array(
			'GPTBot', 'ChatGPT-User', 'OAI-SearchBot', 'ClaudeBot', 'Claude-Web',
			'anthropic-ai', 'Google-Extended', 'Gemini', 'PerplexityBot',
			'Perplexity-User', 'Bytespider', 'CCBot', 'Meta-ExternalAgent',
			'Applebot-Extended', 'Amazonbot', 'YouBot', 'Cohere-ai', 'Diffbot',
			'Mistral', 'AI2Bot', 'Omgilibot', 'FacebookBot'
		);
		foreach ( $ai_bots as $bot ) {
			if ( false !== stripos( $ua_str, $bot ) ) {
				return array( 'type' => 'ai_bot', 'name' => $bot );
			}
		}

		$search_bots = array(
			'Googlebot', 'Google-InspectionTool', 'Bingbot', 'bingpreview', 'msnbot',
			'DuckDuckBot', 'Slurp', 'Baiduspider', 'YandexBot', 'Applebot',
			'Sogou', 'SeznamBot', 'Qwantify', 'Ecosia', 'PetalBot'
		);
		foreach ( $search_bots as $bot ) {
			if ( false !== stripos( $ua_str, $bot ) ) {
				return array( 'type' => 'search_bot', 'name' => $bot );
			}
		}

		$other_bots = array(
			'AhrefsBot', 'SemrushBot', 'MJ12bot', 'DotBot', 'Scrapy', 'HeadlessChrome',
			'curl/', 'Wget/', 'python-requests', 'Go-http-client', 'Java/', 'UptimeRobot',
			'WordPress/', 'crawler', 'spider', 'bot', 'fetcher', 'scanner'
		);
		foreach ( $other_bots as $bot ) {
			if ( false !== stripos( $ua_str, $bot ) ) {
				return array( 'type' => 'other_bot', 'name' => trim( $bot, '/' ) );
			}
		}

		$browser = 'Browser / Mensch';
		if ( false !== stripos( $ua_str, 'Edg/' ) ) { $browser = 'Microsoft Edge'; }
		elseif ( false !== stripos( $ua_str, 'Chrome/' ) && false === stripos( $ua_str, 'Chromium' ) ) { $browser = 'Google Chrome'; }
		elseif ( false !== stripos( $ua_str, 'Firefox/' ) ) { $browser = 'Mozilla Firefox'; }
		elseif ( false !== stripos( $ua_str, 'Safari/' ) ) { $browser = 'Apple Safari'; }

		if ( '' === trim( $ua_str ) ) {
			return array( 'type' => 'other_bot', 'name' => 'Unbekannter Client' );
		}
		return array( 'type' => 'human', 'name' => $browser );
	}

	public static function capture_visit() {
		if ( ! self::tracking_enabled() ) { return; }
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) { return; }
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) { return; }
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'GET' !== $method ) { return; }

		$req = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path = (string) wp_parse_url( $req, PHP_URL_PATH );
		if ( '' === $path ) { $path = '/'; }
		if ( preg_match( '#\.(css|js|png|jpg|jpeg|gif|svg|ico|woff2?|map)$#i', $path ) ) { return; }

		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$cls = self::classify_ua( $ua );

		$ref_raw = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		$ref_host = $ref_raw ? (string) wp_parse_url( $ref_raw, PHP_URL_HOST ) : '';

		$raw_ip = self::client_ip();
		$masked_ip = self::mask_ip( $raw_ip );
		$ip_hash = $raw_ip ? substr( hash_hmac( 'sha256', gmdate( 'Y-m-d' ) . '|' . $raw_ip, wp_salt( 'auth' ) ), 0, 16 ) : '';

		global $wpdb;
		$table = $wpdb->prefix . self::VISITOR_TABLE;
		$wpdb->insert(
			$table,
			array(
				'visited_at'   => current_time( 'mysql', true ),
				'visitor_type' => $cls['type'],
				'agent_name'   => substr( sanitize_text_field( $cls['name'] ), 0, 120 ),
				'ua_snippet'   => substr( $ua, 0, 220 ),
				'request_path' => substr( $path, 0, 255 ),
				'referer_host' => substr( sanitize_text_field( $ref_host ), 0, 190 ),
				'masked_ip'    => $masked_ip,
				'ip_hash'      => $ip_hash,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		// Probabilistic pruning to keep max 2500 rows cleanly
		if ( 1 === wp_rand( 1, 25 ) ) {
			$cutoff = $wpdb->get_var( "SELECT id FROM $table ORDER BY id DESC LIMIT 1 OFFSET 2500" );
			if ( $cutoff ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE id <= %d", (int) $cutoff ) );
			}
		}
	}

	private static function count_cpts( $csv_slugs ) {
		global $wpdb;
		$slugs = array_filter( array_map( 'sanitize_key', explode( ',', (string) $csv_slugs ) ) );
		if ( empty( $slugs ) ) { return 0; }
		$placeholders = implode( ',', array_fill( 0, count( $slugs ), '%s' ) );
		$sql = $wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status='publish' AND post_type IN ($placeholders)",
			$slugs
		);
		return (int) $wpdb->get_var( $sql );
	}

	private static function count_forum_items( $csv_slugs ) {
		global $wpdb;
		$total = self::count_cpts( $csv_slugs );
		$wpforo_topics = $wpdb->prefix . 'wpforo_topics';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpforo_topics ) ) === $wpforo_topics ) {
			$total += (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$wpforo_topics`" );
		}
		$asgaros_topics = $wpdb->prefix . 'forum_topics';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $asgaros_topics ) ) === $asgaros_topics ) {
			$total += (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$asgaros_topics`" );
		}
		return $total;
	}

	private static function count_git_repos( $csv_slugs ) {
		$count = self::count_cpts( $csv_slugs );
		$scan_dirs = array( WP_PLUGIN_DIR, get_theme_root() );
		foreach ( $scan_dirs as $dir ) {
			if ( ! is_dir( $dir ) ) { continue; }
			$entries = @scandir( $dir );
			if ( ! is_array( $entries ) ) { continue; }
			foreach ( $entries as $e ) {
				if ( '.' === $e || '..' === $e ) { continue; }
				$sub = $dir . '/' . $e;
				if ( is_dir( $sub ) && is_dir( $sub . '/.git' ) ) {
					$count++;
				}
			}
		}
		return (int) apply_filters( 'affronter_fortress_stat_git_repos', $count );
	}

	private static function count_photoblog( $csv_slugs, $csv_cats ) {
		global $wpdb;
		$count = self::count_cpts( $csv_slugs );
		$cats = array_filter( array_map( 'sanitize_key', explode( ',', (string) $csv_cats ) ) );
		if ( ! empty( $cats ) ) {
			$ph = implode( ',', array_fill( 0, count( $cats ), '%s' ) );
			$sql = $wpdb->prepare(
				"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
				INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
				INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
				WHERE p.post_status='publish' AND p.post_type='post' AND tt.taxonomy IN ('category','post_format')
				AND (t.slug IN ($ph) OR t.slug IN ('post-format-image','post-format-gallery'))",
				$cats
			);
			$count += (int) $wpdb->get_var( $sql );
		}
		return $count;
	}

	private static function plugin_breakdown() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all = get_plugins();
		$active = get_option( 'active_plugins', array() );
		if ( ! is_array( $active ) ) { $active = array(); }
		$own = array();
		$wporg = array();

		foreach ( $all as $file => $info ) {
			$author = isset( $info['Author'] ) ? (string) $info['Author'] : '';
			$name = isset( $info['Name'] ) ? (string) $info['Name'] : $file;
			$is_own = ( false !== stripos( $author, 'Affronter' ) )
				|| ( false !== stripos( $author, 'Michelle' ) )
				|| ( 0 === stripos( $file, 'affronter-' ) )
				|| ( false !== stripos( $name, 'Affronter' ) );
			$item = array(
				'file'    => $file,
				'name'    => $name,
				'version' => isset( $info['Version'] ) ? $info['Version'] : '',
				'active'  => in_array( $file, $active, true ),
			);
			if ( $is_own ) {
				$own[] = $item;
			} else {
				$wporg[] = $item;
			}
		}
		return array( 'total' => count( $all ), 'active' => count( $active ), 'own' => $own, 'wporg' => $wporg );
	}

	/** Return the 12 Live Statistics Magiccards. */
	public static function live_magiccards() {
		global $wpdb;
		$map = self::get_map();
		$plugins = self::plugin_breakdown();
		$posts_pub = (int) wp_count_posts( 'post' )->publish;
		$pages_pub = (int) wp_count_posts( 'page' )->publish;
		$mars_profiles = post_type_exists( 'ampe_bio' ) ? (int) wp_count_posts( 'ampe_bio' )->publish : 0;

		$own_active = count( array_filter( $plugins['own'], function( $p ) { return ! empty( $p['active'] ); } ) );
		$wporg_active = count( array_filter( $plugins['wporg'], function( $p ) { return ! empty( $p['active'] ); } ) );

		$cards = array(
			array( 'key' => 'blogposts',     'cat' => 'Editorial',  'title' => 'Blogposts',              'value' => $posts_pub,                                                 'sub' => 'Veröffentlichte Artikel (post)' ),
			array( 'key' => 'wiki',          'cat' => 'Knowledge',  'title' => 'Wiki-Einträge',          'value' => self::count_cpts( $map['wiki_cpt'] ),                       'sub' => 'CPT: ' . $map['wiki_cpt'] ),
			array( 'key' => 'forum',         'cat' => 'Community',  'title' => 'Forum-Threads / Posts',  'value' => self::count_forum_items( $map['forum_cpt'] ),               'sub' => 'Threads, Topics & Replies' ),
			array( 'key' => 'webcatalog',    'cat' => 'Portal',     'title' => 'Webkatalog-Einträge',    'value' => self::count_cpts( $map['webcatalog_cpt'] ),                 'sub' => 'Verzeichnis & Katalog' ),
			array( 'key' => 'classifieds',   'cat' => 'Markt',      'title' => 'Kleinanzeigen-Inserate', 'value' => self::count_cpts( $map['classifieds_cpt'] ),                'sub' => 'Marktplatz & Anzeigen' ),
			array( 'key' => 'realestate',    'cat' => 'Immo',       'title' => 'Immobilien-Annoncen',    'value' => self::count_cpts( $map['realestate_cpt'] ),                 'sub' => 'Objekte & Exposés' ),
			array( 'key' => 'shop',          'cat' => 'Commerce',   'title' => 'Shop-Produkte',          'value' => self::count_cpts( $map['shop_cpt'] ),                       'sub' => 'WooCommerce / Digital Goods' ),
			array( 'key' => 'git',           'cat' => 'DevOps',     'title' => 'Git-Repositories',       'value' => self::count_git_repos( $map['git_cpt'] ),                   'sub' => 'CPTs + lokale .git-Ordner' ),
			array( 'key' => 'photoblog',     'cat' => 'Media',      'title' => 'Photo-Blogposts',        'value' => self::count_photoblog( $map['photoblog_cpt'], $map['photoblog_cat'] ), 'sub' => 'Photo-Blog CPT & Bildformate' ),
			array( 'key' => 'own_plugins',   'cat' => 'Affronter',  'title' => 'Eigene Plugins',         'value' => count( $plugins['own'] ),                                   'sub' => $own_active . ' aktiv (Affronter / Custom)' ),
			array( 'key' => 'wporg_plugins', 'cat' => 'WordPress',  'title' => 'WP-Verzeichnis-Plugins', 'value' => count( $plugins['wporg'] ),                                 'sub' => $wporg_active . ' aktiv von ' . $plugins['total'] . ' gesamt' ),
			array( 'key' => 'static_pages',  'cat' => 'Plattform',  'title' => 'Pages & Mars-Profile',   'value' => $pages_pub + $mars_profiles,                                'sub' => $pages_pub . ' Pages · ' . $mars_profiles . ' Mars-Profile' ),
		);

		return array(
			'cards'       => $cards,
			'map'         => $map,
			'own_list'    => $plugins['own'],
			'wporg_list'  => $plugins['wporg'],
		);
	}

	public static function live_visitors( $filter = 'all', $limit = 60 ) {
		global $wpdb;
		$table = $wpdb->prefix . self::VISITOR_TABLE;
		$limit = max( 10, min( 200, (int) $limit ) );
		$filter = sanitize_key( $filter );

		$counts_raw = $wpdb->get_results( "SELECT visitor_type, COUNT(*) AS cnt FROM $table GROUP BY visitor_type", ARRAY_A );
		$summary = array( 'human' => 0, 'search_bot' => 0, 'ai_bot' => 0, 'other_bot' => 0, 'total' => 0 );
		foreach ( is_array( $counts_raw ) ? $counts_raw : array() as $r ) {
			$t = isset( $r['visitor_type'] ) ? $r['visitor_type'] : '';
			$c = isset( $r['cnt'] ) ? (int) $r['cnt'] : 0;
			if ( isset( $summary[ $t ] ) ) {
				$summary[ $t ] = $c;
			}
			$summary['total'] += $c;
		}

		$since_24h = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
		$last_24h = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE visited_at >= %s", $since_24h ) );

		if ( in_array( $filter, array( 'human', 'search_bot', 'ai_bot', 'other_bot' ), true ) ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, visited_at, visitor_type, agent_name, request_path, referer_host, masked_ip FROM $table WHERE visitor_type=%s ORDER BY id DESC LIMIT %d",
					$filter,
					$limit
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, visited_at, visitor_type, agent_name, request_path, referer_host, masked_ip FROM $table ORDER BY id DESC LIMIT %d",
					$limit
				),
				ARRAY_A
			);
		}

		return array(
			'tracking' => self::tracking_enabled(),
			'summary'  => $summary,
			'last_24h' => $last_24h,
			'rows'     => is_array( $rows ) ? $rows : array(),
		);
	}

	public static function clear_visitors() {
		global $wpdb;
		$table = $wpdb->prefix . self::VISITOR_TABLE;
		$wpdb->query( "TRUNCATE TABLE `$table`" );
		Affronter_Fortress_Security::audit( 'stats', 'visitors_clear', 'ok', 'truncated' );
		return true;
	}

	/** Verify manifest.sha256 live against plugin files on disk. */
	public static function manifest_integrity() {
		$manifest = AFFRONTER_FORTRESS_DIR . 'manifest.sha256';
		if ( ! is_readable( $manifest ) ) {
			return array( 'available' => false, 'ok' => false, 'checked' => 0, 'mismatches' => array() );
		}
		$lines = preg_split( '/\R/', (string) file_get_contents( $manifest ) );
		$checked = 0;
		$mismatches = array();
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) { continue; }
			if ( preg_match( '/^([a-f0-9]{64})\s+\.\/(.+)$/', $line, $m ) ) {
				$expected = $m[1];
				$rel = $m[2];
				$full = AFFRONTER_FORTRESS_DIR . $rel;
				$checked++;
				if ( ! is_readable( $full ) || ! hash_equals( $expected, hash_file( 'sha256', $full ) ) ) {
					$mismatches[] = $rel;
				}
			}
		}
		return array(
			'available'  => true,
			'ok'         => empty( $mismatches ) && $checked > 0,
			'checked'    => $checked,
			'mismatches' => $mismatches,
		);
	}
}
