<?php
/**
 * Plugin Name: Affronter Orbital Taxonomy Nexus — Mars Sol Category Suite
 * Plugin URI: https://affronter-group.com
 * Description: Futuristic Enterprise Category & SEO Pillar Suite for affronter-group.com (collision-free alongside cms-blogger.eu): Supercharged Edit-Category Studio with Canva Business+ Hero-Banner Media Uploader, First Mars Sol Dashboard A (5 Astronomy Magiccards + 10 Live World Clocks), Long-Form Category Guides up to 20,000+ Characters with Auto-TOC, FAQPage JSON-LD Rich Snippets, Mars-Ocker Excel Resource Matrix, Live Google SERP Preview, 0–100 SEO Readiness Score, Yoast/RankMath/SEOPress Sync & 1-Click Deployment of 25 Curated Cloud-AI Blog Categories.
 * Version: 2.0.0
 * Author: Michelle-Sandra Affronter II — Affronter II | AI-Development and Digital Services GmbH
 * Author URI: https://affronter-group.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: affronter-orbital-taxonomy-nexus
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AFF_OTN_VERSION', '2.0.0' );
define( 'AFF_OTN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AFF_OTN_URL', plugin_dir_url( __FILE__ ) );
define( 'AFF_OTN_OPTION_KEY', 'aff_otn_settings_v2' );

require_once AFF_OTN_DIR . 'includes/class-otn-catalog.php';
require_once AFF_OTN_DIR . 'includes/class-otn-mars-sol.php';
require_once AFF_OTN_DIR . 'includes/class-otn-term-editor.php';
require_once AFF_OTN_DIR . 'includes/class-otn-frontend.php';
require_once AFF_OTN_DIR . 'includes/class-otn-admin.php';

class Affronter_Orbital_Taxonomy_Nexus {

	const META_SEO_TITLE       = '_aff_otn_seo_title';
	const META_SEO_DESC        = '_aff_otn_seo_desc';
	const META_SEO_KW          = '_aff_otn_seo_keywords';
	const META_SEO_CANONICAL   = '_aff_otn_seo_canonical';
	const META_SEO_ROBOTS      = '_aff_otn_seo_robots';
	const META_CLUSTER         = '_aff_otn_cluster';
	const META_ICON            = '_aff_otn_icon';
	const META_COLOR           = '_aff_otn_color';
	const META_HERO_URL        = '_aff_otn_hero_url';
	const META_HERO_ALT        = '_aff_otn_hero_alt';
	const META_HERO_KICKER     = '_aff_otn_hero_kicker';
	const META_HERO_H1         = '_aff_otn_hero_h1';
	const META_HERO_HEIGHT     = '_aff_otn_hero_height';
	const META_HERO_OVERLAY    = '_aff_otn_hero_overlay';
	const META_HERO_CTA_LABEL  = '_aff_otn_hero_cta_label';
	const META_HERO_CTA_URL    = '_aff_otn_hero_cta_url';
	const META_SHOW_MARS_SOL   = '_aff_otn_show_mars_sol';
	const META_SHOW_TOC        = '_aff_otn_show_toc';
	const META_SHOW_RELATED    = '_aff_otn_show_related';
	const META_LONG_CONTENT    = '_aff_otn_long_content';
	const META_LONG_POSITION   = '_aff_otn_long_position';
	const META_FAQS_RAW        = '_aff_otn_faqs_raw';
	const META_RESOURCES_RAW   = '_aff_otn_resources_raw';

	private static $instance = null;

	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		Affronter_OTN_Term_Editor::init();
		Affronter_OTN_Frontend::init();
		Affronter_OTN_Admin::init();
	}

	/**
	 * Retrieve global plugin settings with safe defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$defaults = array(
			'auto_inject_archive'    => 1,
			'default_show_mars_sol'  => 1,
			'default_show_toc'       => 1,
			'default_show_related'   => 1,
			'default_hero_height'    => 380,
			'default_long_position'  => 'below',
			'enable_faq_schema'      => 1,
			'enable_native_seo_head' => 1,
		);
		$saved = get_option( AFF_OTN_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( $defaults, $saved );
	}

	/**
	 * Parse FAQ lines ("Frage | Antwort") into structured array.
	 *
	 * @param string $raw Raw multiline FAQ string.
	 * @return array<int, array{q:string, a:string}>
	 */
	public static function parse_faqs( $raw ) {
		$out   = array();
		$lines = preg_split( '/\r\n|\r|\n/', (string) $raw );
		if ( ! is_array( $lines ) ) {
			return $out;
		}
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line || false === strpos( $line, '|' ) ) {
				continue;
			}
			$parts = explode( '|', $line, 2 );
			$q     = trim( wp_strip_all_tags( $parts[0] ) );
			$a     = trim( wp_strip_all_tags( $parts[1] ) );
			if ( '' !== $q && '' !== $a ) {
				$out[] = array( 'q' => $q, 'a' => $a );
			}
		}
		return $out;
	}

	/**
	 * Parse Mars-Ocker Excel Resource rows ("Name | Cloud/Typ | Beschreibung | URL").
	 *
	 * @param string $raw Raw multiline resource string.
	 * @return array<int, array{name:string, type:string, desc:string, url:string}>
	 */
	public static function parse_resources( $raw ) {
		$out   = array();
		$lines = preg_split( '/\r\n|\r|\n/', (string) $raw );
		if ( ! is_array( $lines ) ) {
			return $out;
		}
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line || false === strpos( $line, '|' ) ) {
				continue;
			}
			$parts = array_map( 'trim', explode( '|', $line, 4 ) );
			$name  = wp_strip_all_tags( $parts[0] ?? '' );
			$type  = wp_strip_all_tags( $parts[1] ?? 'Cloud' );
			$desc  = wp_strip_all_tags( $parts[2] ?? '' );
			$url   = esc_url_raw( $parts[3] ?? '' );
			if ( '' !== $name ) {
				$out[] = array( 'name' => $name, 'type' => $type, 'desc' => $desc, 'url' => $url );
			}
		}
		return $out;
	}

	/**
	 * Compute 0-100 SEO & UX Readiness Score for a category term.
	 *
	 * @param int $term_id Category term ID.
	 * @return array{score:int, long_chars:int, faq_count:int, has_hero:bool, has_mars:bool}
	 */
	public static function compute_seo_score( $term_id ) {
		$score      = 0;
		$seo_title  = (string) get_term_meta( $term_id, self::META_SEO_TITLE, true );
		$seo_desc   = (string) get_term_meta( $term_id, self::META_SEO_DESC, true );
		$keywords   = (string) get_term_meta( $term_id, self::META_SEO_KW, true );
		$hero_url   = (string) get_term_meta( $term_id, self::META_HERO_URL, true );
		$long_html  = (string) get_term_meta( $term_id, self::META_LONG_CONTENT, true );
		$faqs       = self::parse_faqs( (string) get_term_meta( $term_id, self::META_FAQS_RAW, true ) );
		$show_mars  = get_term_meta( $term_id, self::META_SHOW_MARS_SOL, true );
		$has_mars   = ( '' === $show_mars ) ? true : ( '1' === (string) $show_mars );
		$long_chars = mb_strlen( wp_strip_all_tags( $long_html ), 'UTF-8' );

		$tlen = mb_strlen( $seo_title, 'UTF-8' );
		$dlen = mb_strlen( $seo_desc, 'UTF-8' );

		if ( $tlen >= 30 && $tlen <= 65 ) {
			$score += 20;
		} elseif ( $tlen > 0 ) {
			$score += 10;
		}

		if ( $dlen >= 120 && $dlen <= 165 ) {
			$score += 20;
		} elseif ( $dlen > 0 ) {
			$score += 10;
		}

		if ( '' !== trim( $keywords ) ) {
			$score += 10;
		}
		if ( '' !== trim( $hero_url ) ) {
			$score += 15;
		}
		if ( $long_chars >= 2000 ) {
			$score += 20;
		} elseif ( $long_chars >= 400 ) {
			$score += 12;
		} elseif ( $long_chars > 0 ) {
			$score += 6;
		}
		if ( count( $faqs ) >= 2 ) {
			$score += 15;
		} elseif ( count( $faqs ) === 1 ) {
			$score += 8;
		}

		return array(
			'score'      => min( 100, $score ),
			'long_chars' => $long_chars,
			'faq_count'  => count( $faqs ),
			'has_hero'   => '' !== trim( $hero_url ),
			'has_mars'   => $has_mars,
		);
	}

	/**
	 * Persist SEO + Orbital metadata and sync with Yoast SEO, Rank Math & SEOPress.
	 */
	public static function sync_external_seo( $term_id, $seo_title, $seo_desc, $keywords, $hero_url = '' ) {
		$first_kw = trim( explode( ',', (string) $keywords )[0] ?? '' );

		// Rank Math
		update_term_meta( $term_id, 'rank_math_title', $seo_title );
		update_term_meta( $term_id, 'rank_math_description', $seo_desc );
		if ( '' !== $first_kw ) {
			update_term_meta( $term_id, 'rank_math_focus_keyword', $first_kw );
		}
		if ( '' !== $hero_url ) {
			update_term_meta( $term_id, 'rank_math_facebook_image', $hero_url );
			update_term_meta( $term_id, 'rank_math_twitter_image', $hero_url );
		}

		// SEOPress
		update_term_meta( $term_id, '_seopress_titles_title', $seo_title );
		update_term_meta( $term_id, '_seopress_titles_desc', $seo_desc );
		if ( '' !== $hero_url ) {
			update_term_meta( $term_id, '_seopress_social_fb_img', $hero_url );
		}

		// Yoast SEO taxonomy map
		$yoast = get_option( 'wpseo_taxonomy_meta', array() );
		if ( ! is_array( $yoast ) ) {
			$yoast = array();
		}
		if ( ! isset( $yoast['category'] ) || ! is_array( $yoast['category'] ) ) {
			$yoast['category'] = array();
		}
		$prev = isset( $yoast['category'][ $term_id ] ) && is_array( $yoast['category'][ $term_id ] ) ? $yoast['category'][ $term_id ] : array();
		$yoast['category'][ $term_id ] = array_merge(
			$prev,
			array(
				'wpseo_title'   => $seo_title,
				'wpseo_desc'    => $seo_desc,
				'wpseo_focuskw' => $first_kw,
			)
		);
		update_option( 'wpseo_taxonomy_meta', $yoast, false );
	}
}

Affronter_Orbital_Taxonomy_Nexus::boot();
