<?php
/**
 * Plugin Name: Affronter Category Atelier — Cloud AI & SEO Taxonomy Studio
 * Plugin URI: https://affronter-group.com
 * Description: Affronter Group Category & SEO Studio: 1-Click Deployment of 25 Curated Cloud-AI Blog Categories with German Descriptions & Full SEO Metadata (SEO Title, Meta Description, Focus Keywords, OpenGraph, JSON-LD CollectionPage Schema, Yoast/RankMath/SEOPress Sync), Mars Magiccards Admin UI, JSON Import/Export & [affronter_category_grid] Shortcode.
 * Version: 1.0.0
 * Author: Michelle-Sandra Affronter II — Affronter II | AI-Development and Digital Services GmbH
 * Author URI: https://affronter-group.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: affronter-category-atelier
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AFFRONTER_CAT_ATELIER_VERSION', '1.0.0' );
define( 'AFFRONTER_CAT_ATELIER_DIR', plugin_dir_path( __FILE__ ) );

require_once AFFRONTER_CAT_ATELIER_DIR . 'includes/class-affronter-category-catalog.php';

class Affronter_Category_Atelier {

	const META_SEO_TITLE   = '_aff_cat_seo_title';
	const META_SEO_DESC    = '_aff_cat_seo_desc';
	const META_SEO_KW      = '_aff_cat_seo_keywords';
	const META_SEO_ROBOTS  = '_aff_cat_seo_robots';
	const META_CLUSTER     = '_aff_cat_cluster';
	const META_ICON        = '_aff_cat_icon';
	const META_COLOR       = '_aff_cat_color';

	private static $instance = null;

	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// Admin menus & handlers
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_post_aff_cat_atelier_install_all', array( $this, 'handle_install_all' ) );
		add_action( 'admin_post_aff_cat_atelier_install_one', array( $this, 'handle_install_one' ) );
		add_action( 'admin_post_aff_cat_atelier_import_json', array( $this, 'handle_import_json' ) );
		add_action( 'admin_post_aff_cat_atelier_export_json', array( $this, 'handle_export_json' ) );

		// Native WP Category Add/Edit SEO fields & columns
		add_action( 'category_add_form_fields', array( $this, 'render_add_term_fields' ) );
		add_action( 'category_edit_form_fields', array( $this, 'render_edit_term_fields' ), 10, 1 );
		add_action( 'created_category', array( $this, 'save_term_meta_fields' ), 10, 1 );
		add_action( 'edited_category', array( $this, 'save_term_meta_fields' ), 10, 1 );
		add_filter( 'manage_edit-category_columns', array( $this, 'add_category_columns' ) );
		add_filter( 'manage_category_custom_column', array( $this, 'render_category_column' ), 10, 3 );

		// Frontend SEO <head> output & document title for Category archives
		add_filter( 'pre_get_document_title', array( $this, 'filter_category_document_title' ), 20 );
		add_action( 'wp_head', array( $this, 'render_category_seo_head' ), 5 );

		// Shortcode for Mars Sol Dashboard / Static Pages
		add_shortcode( 'affronter_category_grid', array( $this, 'shortcode_category_grid' ) );
	}

	/**
	 * Register submenu under Posts -> Affronter Category Atelier.
	 */
	public function register_admin_menu() {
		add_posts_page(
			'Affronter Category Atelier',
			'Category Atelier (25 SEO)',
			'manage_categories',
			'affronter-category-atelier',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Upsert a single category blueprint with full description + SEO term meta + Yoast/RankMath/SEOPress sync.
	 *
	 * @param array<string, string> $item Category definition.
	 * @return array{status:string, term_id:int, name:string}
	 */
	public static function upsert_category( $item ) {
		$name = sanitize_text_field( $item['name'] ?? '' );
		$slug = sanitize_title( $item['slug'] ?? $name );
		if ( '' === $name || '' === $slug ) {
			return array( 'status' => 'error', 'term_id' => 0, 'name' => $name );
		}

		$desc = sanitize_textarea_field( $item['description'] ?? '' );
		$existing = get_term_by( 'slug', $slug, 'category' );
		if ( ! $existing ) {
			$existing = get_term_by( 'name', $name, 'category' );
		}

		if ( $existing && ! is_wp_error( $existing ) ) {
			$term_id = (int) $existing->term_id;
			wp_update_term(
				$term_id,
				'category',
				array(
					'name'        => $name,
					'slug'        => $slug,
					'description' => $desc,
				)
			);
			$status = 'updated';
		} else {
			$created = wp_insert_term(
				$name,
				'category',
				array(
					'slug'        => $slug,
					'description' => $desc,
				)
			);
			if ( is_wp_error( $created ) ) {
				return array( 'status' => 'error', 'term_id' => 0, 'name' => $name );
			}
			$term_id = (int) $created['term_id'];
			$status  = 'created';
		}

		$seo_title = sanitize_text_field( $item['seo_title'] ?? '' );
		$seo_desc  = sanitize_textarea_field( $item['seo_desc'] ?? '' );
		$keywords  = sanitize_text_field( $item['keywords'] ?? '' );
		$robots    = sanitize_text_field( $item['robots'] ?? 'index, follow' );
		$cluster   = sanitize_text_field( $item['cluster'] ?? 'Ökosystem' );
		$icon      = sanitize_text_field( $item['icon'] ?? '🪐' );
		$color     = sanitize_hex_color( $item['color'] ?? '#C1272D' ) ?: '#C1272D';

		self::persist_seo_meta( $term_id, $seo_title, $seo_desc, $keywords, $robots, $cluster, $icon, $color );

		return array(
			'status'  => $status,
			'term_id' => $term_id,
			'name'    => $name,
		);
	}

	/**
	 * Persist SEO metadata into Affronter native term meta + sync to Yoast, Rank Math, and SEOPress.
	 */
	public static function persist_seo_meta( $term_id, $seo_title, $seo_desc, $keywords, $robots = 'index, follow', $cluster = '', $icon = '', $color = '' ) {
		update_term_meta( $term_id, self::META_SEO_TITLE, $seo_title );
		update_term_meta( $term_id, self::META_SEO_DESC, $seo_desc );
		update_term_meta( $term_id, self::META_SEO_KW, $keywords );
		update_term_meta( $term_id, self::META_SEO_ROBOTS, $robots ?: 'index, follow' );
		if ( '' !== $cluster ) {
			update_term_meta( $term_id, self::META_CLUSTER, $cluster );
		}
		if ( '' !== $icon ) {
			update_term_meta( $term_id, self::META_ICON, $icon );
		}
		if ( '' !== $color ) {
			update_term_meta( $term_id, self::META_COLOR, $color );
		}

		// Sync Rank Math SEO term meta
		update_term_meta( $term_id, 'rank_math_title', $seo_title );
		update_term_meta( $term_id, 'rank_math_description', $seo_desc );
		$first_kw = trim( explode( ',', $keywords )[0] ?? '' );
		if ( '' !== $first_kw ) {
			update_term_meta( $term_id, 'rank_math_focus_keyword', $first_kw );
		}

		// Sync SEOPress term meta
		update_term_meta( $term_id, '_seopress_titles_title', $seo_title );
		update_term_meta( $term_id, '_seopress_titles_desc', $seo_desc );

		// Sync Yoast SEO taxonomy option map safely
		$yoast_meta = get_option( 'wpseo_taxonomy_meta', array() );
		if ( ! is_array( $yoast_meta ) ) {
			$yoast_meta = array();
		}
		if ( ! isset( $yoast_meta['category'] ) || ! is_array( $yoast_meta['category'] ) ) {
			$yoast_meta['category'] = array();
		}
		$yoast_meta['category'][ $term_id ] = array_merge(
			isset( $yoast_meta['category'][ $term_id ] ) && is_array( $yoast_meta['category'][ $term_id ] ) ? $yoast_meta['category'][ $term_id ] : array(),
			array(
				'wpseo_title'   => $seo_title,
				'wpseo_desc'    => $seo_desc,
				'wpseo_focuskw' => $first_kw,
			)
		);
		update_option( 'wpseo_taxonomy_meta', $yoast_meta, false );
	}

	/**
	 * Handle 1-Click install/update of all 25 curated blog categories.
	 */
	public function handle_install_all() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung (manage_categories erforderlich).' );
		}
		check_admin_referer( 'aff_cat_atelier_install_all' );

		$created = 0;
		$updated = 0;
		$errors  = 0;

		foreach ( Affronter_Category_Atelier_Catalog::get_25_categories() as $item ) {
			$res = self::upsert_category( $item );
			if ( 'created' === $res['status'] ) {
				$created++;
			} elseif ( 'updated' === $res['status'] ) {
				$updated++;
			} else {
				$errors++;
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => 'affronter-category-atelier',
					'aff_created' => $created,
					'aff_updated' => $updated,
					'aff_errors'  => $errors,
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}

	/**
	 * Handle single category install/update by slug.
	 */
	public function handle_install_one() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'aff_cat_atelier_install_one' );

		$slug = sanitize_title( wp_unslash( $_POST['cat_slug'] ?? '' ) );
		$created = 0;
		$updated = 0;
		$errors  = 0;

		foreach ( Affronter_Category_Atelier_Catalog::get_25_categories() as $item ) {
			if ( $item['slug'] === $slug ) {
				$res = self::upsert_category( $item );
				if ( 'created' === $res['status'] ) {
					$created = 1;
				} elseif ( 'updated' === $res['status'] ) {
					$updated = 1;
				} else {
					$errors = 1;
				}
				break;
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => 'affronter-category-atelier',
					'aff_created' => $created,
					'aff_updated' => $updated,
					'aff_errors'  => $errors,
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}

	/**
	 * Handle custom JSON batch import (for future cms-blogger.eu or extra category packs).
	 */
	public function handle_import_json() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'aff_cat_atelier_import_json' );

		$raw = trim( (string) wp_unslash( $_POST['categories_json'] ?? '' ) );
		$decoded = json_decode( $raw, true );
		$created = 0;
		$updated = 0;
		$errors  = 0;

		if ( is_array( $decoded ) ) {
			$list = isset( $decoded['categories'] ) && is_array( $decoded['categories'] ) ? $decoded['categories'] : $decoded;
			foreach ( $list as $item ) {
				if ( ! is_array( $item ) || empty( $item['name'] ) ) {
					continue;
				}
				$res = self::upsert_category( $item );
				if ( 'created' === $res['status'] ) {
					$created++;
				} elseif ( 'updated' === $res['status'] ) {
					$updated++;
				} else {
					$errors++;
				}
			}
		} else {
			$errors = 1;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => 'affronter-category-atelier',
					'aff_created' => $created,
					'aff_updated' => $updated,
					'aff_errors'  => $errors,
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}

	/**
	 * Export all current WordPress categories + SEO metadata as clean JSON.
	 */
	public function handle_export_json() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'aff_cat_atelier_export_json' );

		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) );
		$out   = array();
		if ( is_array( $terms ) ) {
			foreach ( $terms as $t ) {
				$out[] = array(
					'name'        => $t->name,
					'slug'        => $t->slug,
					'description' => $t->description,
					'seo_title'   => (string) get_term_meta( $t->term_id, self::META_SEO_TITLE, true ),
					'seo_desc'    => (string) get_term_meta( $t->term_id, self::META_SEO_DESC, true ),
					'keywords'    => (string) get_term_meta( $t->term_id, self::META_SEO_KW, true ),
					'robots'      => (string) ( get_term_meta( $t->term_id, self::META_SEO_ROBOTS, true ) ?: 'index, follow' ),
					'cluster'     => (string) get_term_meta( $t->term_id, self::META_CLUSTER, true ),
					'icon'        => (string) get_term_meta( $t->term_id, self::META_ICON, true ),
					'color'       => (string) get_term_meta( $t->term_id, self::META_COLOR, true ),
				);
			}
		}

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="affronter-categories-seo-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode(
			array(
				'generator'  => 'Affronter Category Atelier v' . AFFRONTER_CAT_ATELIER_VERSION,
				'site'       => home_url(),
				'exported'   => gmdate( 'c' ),
				'count'      => count( $out ),
				'categories' => $out,
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);
		exit;
	}

	/**
	 * Render SEO fields on "Add New Category" form.
	 */
	public function render_add_term_fields() {
		wp_nonce_field( 'aff_cat_atelier_term_meta', 'aff_cat_atelier_term_nonce' );
		?>
		<div class="form-field">
			<label for="aff_cat_seo_title">Affronter SEO-Titel (max. 65 Zeichen)</label>
			<input type="text" name="aff_cat_seo_title" id="aff_cat_seo_title" maxlength="70" value="" placeholder="Kategorie-Name | Affronter AI" />
		</div>
		<div class="form-field">
			<label for="aff_cat_seo_desc">Affronter Meta-Description (ideal 130–160 Zeichen)</label>
			<textarea name="aff_cat_seo_desc" id="aff_cat_seo_desc" rows="3" maxlength="200" placeholder="Prägnante Beschreibung für Google & KI-Suchmaschinen…"></textarea>
		</div>
		<div class="form-field">
			<label for="aff_cat_seo_keywords">Fokus-Keywords (kommagetrennt)</label>
			<input type="text" name="aff_cat_seo_keywords" id="aff_cat_seo_keywords" value="" placeholder="MCP Server, Cloud AI, Affronter" />
		</div>
		<?php
	}

	/**
	 * Render SEO fields on "Edit Category" screen.
	 *
	 * @param WP_Term $term Term object.
	 */
	public function render_edit_term_fields( $term ) {
		wp_nonce_field( 'aff_cat_atelier_term_meta', 'aff_cat_atelier_term_nonce' );
		$seo_title = (string) get_term_meta( $term->term_id, self::META_SEO_TITLE, true );
		$seo_desc  = (string) get_term_meta( $term->term_id, self::META_SEO_DESC, true );
		$keywords  = (string) get_term_meta( $term->term_id, self::META_SEO_KW, true );
		$robots    = (string) ( get_term_meta( $term->term_id, self::META_SEO_ROBOTS, true ) ?: 'index, follow' );
		?>
		<tr class="form-field">
			<th scope="row"><label for="aff_cat_seo_title">🪐 Affronter SEO-Titel</label></th>
			<td>
				<input type="text" name="aff_cat_seo_title" id="aff_cat_seo_title" class="large-text" maxlength="70" value="<?php echo esc_attr( $seo_title ); ?>" />
				<p class="description">Aktuell <?php echo intval( mb_strlen( $seo_title ) ); ?> Zeichen (ideal 50–65). Wird automatisch auch mit Yoast, Rank Math &amp; SEOPress synchronisiert.</p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="aff_cat_seo_desc">🔎 Affronter Meta-Description</label></th>
			<td>
				<textarea name="aff_cat_seo_desc" id="aff_cat_seo_desc" class="large-text" rows="3" maxlength="200"><?php echo esc_textarea( $seo_desc ); ?></textarea>
				<p class="description">Aktuell <?php echo intval( mb_strlen( $seo_desc ) ); ?> Zeichen (ideal 130–160).</p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="aff_cat_seo_keywords">🏷️ Fokus-Keywords</label></th>
			<td>
				<input type="text" name="aff_cat_seo_keywords" id="aff_cat_seo_keywords" class="large-text" value="<?php echo esc_attr( $keywords ); ?>" />
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="aff_cat_seo_robots">🤖 Robots-Direktive</label></th>
			<td>
				<select name="aff_cat_seo_robots" id="aff_cat_seo_robots">
					<option value="index, follow" <?php selected( $robots, 'index, follow' ); ?>>index, follow (Standard)</option>
					<option value="noindex, follow" <?php selected( $robots, 'noindex, follow' ); ?>>noindex, follow</option>
				</select>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save SEO term meta when a category is created or updated in WP Admin.
	 *
	 * @param int $term_id Term ID.
	 */
	public function save_term_meta_fields( $term_id ) {
		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		if ( ! isset( $_POST['aff_cat_atelier_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aff_cat_atelier_term_nonce'] ) ), 'aff_cat_atelier_term_meta' ) ) {
			return;
		}
		$seo_title = sanitize_text_field( wp_unslash( $_POST['aff_cat_seo_title'] ?? '' ) );
		$seo_desc  = sanitize_textarea_field( wp_unslash( $_POST['aff_cat_seo_desc'] ?? '' ) );
		$keywords  = sanitize_text_field( wp_unslash( $_POST['aff_cat_seo_keywords'] ?? '' ) );
		$robots    = sanitize_text_field( wp_unslash( $_POST['aff_cat_seo_robots'] ?? 'index, follow' ) );

		self::persist_seo_meta( $term_id, $seo_title, $seo_desc, $keywords, $robots );
	}

	/**
	 * Add SEO status column to WP Categories list table.
	 */
	public function add_category_columns( $columns ) {
		$columns['aff_seo_status'] = 'SEO-Meta (Atelier)';
		return $columns;
	}

	/**
	 * Render SEO status pill in WP Categories list table.
	 */
	public function render_category_column( $content, $column_name, $term_id ) {
		if ( 'aff_seo_status' !== $column_name ) {
			return $content;
		}
		$t = (string) get_term_meta( $term_id, self::META_SEO_TITLE, true );
		$d = (string) get_term_meta( $term_id, self::META_SEO_DESC, true );
		if ( '' !== $t && '' !== $d ) {
			return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#DCFCE7;color:#166534;font-weight:700;font-size:11px;">✅ SEO OK (' . intval( mb_strlen( $d ) ) . ' Z.)</span>';
		}
		return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#FEF3C7;color:#92400E;font-weight:700;font-size:11px;">⚠ Offen</span>';
	}

	/**
	 * Detect if a third-party SEO plugin already handles head output.
	 */
	private function has_external_seo_plugin() {
		return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' );
	}

	/**
	 * Filter <title> tag on category archive pages when native SEO title is set.
	 */
	public function filter_category_document_title( $title ) {
		if ( ! is_category() || $this->has_external_seo_plugin() ) {
			return $title;
		}
		$term = get_queried_object();
		if ( $term && isset( $term->term_id ) ) {
			$custom = (string) get_term_meta( $term->term_id, self::META_SEO_TITLE, true );
			if ( '' !== $custom ) {
				return $custom;
			}
		}
		return $title;
	}

	/**
	 * Output SEO Meta Description, Keywords, OpenGraph, Twitter Card & JSON-LD CollectionPage Schema on category archives.
	 */
	public function render_category_seo_head() {
		if ( ! is_category() ) {
			return;
		}
		$term = get_queried_object();
		if ( ! $term || ! isset( $term->term_id ) ) {
			return;
		}
		$seo_title = (string) get_term_meta( $term->term_id, self::META_SEO_TITLE, true );
		$seo_desc  = (string) get_term_meta( $term->term_id, self::META_SEO_DESC, true );
		$keywords  = (string) get_term_meta( $term->term_id, self::META_SEO_KW, true );
		$robots    = (string) ( get_term_meta( $term->term_id, self::META_SEO_ROBOTS, true ) ?: 'index, follow' );
		$term_url  = get_category_link( $term->term_id );

		if ( '' === $seo_title ) {
			$seo_title = $term->name . ' | ' . get_bloginfo( 'name' );
		}
		if ( '' === $seo_desc && ! empty( $term->description ) ) {
			$seo_desc = wp_trim_words( wp_strip_all_tags( $term->description ), 26, '…' );
		}

		if ( ! $this->has_external_seo_plugin() ) {
			echo "\n<!-- Affronter Category Atelier SEO v" . esc_html( AFFRONTER_CAT_ATELIER_VERSION ) . " -->\n";
			if ( '' !== $seo_desc ) {
				echo '<meta name="description" content="' . esc_attr( $seo_desc ) . '" />' . "\n";
			}
			if ( '' !== $keywords ) {
				echo '<meta name="keywords" content="' . esc_attr( $keywords ) . '" />' . "\n";
			}
			echo '<meta name="robots" content="' . esc_attr( $robots ) . '" />' . "\n";
			echo '<meta property="og:type" content="website" />' . "\n";
			echo '<meta property="og:title" content="' . esc_attr( $seo_title ) . '" />' . "\n";
			if ( '' !== $seo_desc ) {
				echo '<meta property="og:description" content="' . esc_attr( $seo_desc ) . '" />' . "\n";
			}
			echo '<meta property="og:url" content="' . esc_url( $term_url ) . '" />' . "\n";
			echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
			echo '<meta name="twitter:title" content="' . esc_attr( $seo_title ) . '" />' . "\n";
			if ( '' !== $seo_desc ) {
				echo '<meta name="twitter:description" content="' . esc_attr( $seo_desc ) . '" />' . "\n";
			}
		}

		// Always emit clean Schema.org CollectionPage JSON-LD
		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'CollectionPage',
			'name'        => $seo_title,
			'description' => $seo_desc,
			'url'         => $term_url,
			'inLanguage'  => 'de-DE',
			'isPartOf'    => array(
				'@type' => 'WebSite',
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			),
			'publisher'   => array(
				'@type' => 'Organization',
				'name'  => 'Affronter II | AI-Development and Digital Services GmbH',
				'url'   => 'https://affronter-group.com',
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
	}

	/**
	 * Frontend Shortcode [affronter_category_grid] — renders Mars Magiccards for all categories.
	 */
	public function shortcode_category_grid( $atts ) {
		$atts = shortcode_atts( array( 'hide_uncategorized' => '1' ), $atts, 'affronter_category_grid' );
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return '';
		}
		ob_start();
		?>
		<style>
			.aff-cat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:16px;margin:20px 0}
			.aff-cat-card{background:#fff;border:1px solid #E2E8F0;border-top:4px solid #C1272D;border-radius:14px;padding:18px;box-shadow:0 4px 14px rgba(11,21,48,.06);transition:transform .18s ease,box-shadow .18s ease;text-decoration:none;color:#0B1530;display:flex;flex-direction:column;gap:8px}
			.aff-cat-card:hover{transform:translateY(-3px);box-shadow:0 12px 24px rgba(11,21,48,.12)}
			.aff-cat-chip{display:inline-block;font-size:11px;font-weight:700;padding:3px 10px;border-radius:999px;background:#0B1530;color:#F8FAFC;width:fit-content}
			.aff-cat-card h3{margin:2px 0 0;font-size:17px;line-height:1.3;color:#0B1530}
			.aff-cat-card p{margin:0;font-size:13.5px;line-height:1.5;color:#334155;flex:1}
		</style>
		<div class="aff-cat-grid">
			<?php foreach ( $terms as $t ) :
				if ( '1' === (string) $atts['hide_uncategorized'] && ( 'uncategorized' === $t->slug || 'allgemein' === $t->slug ) ) {
					continue;
				}
				$icon    = (string) ( get_term_meta( $t->term_id, self::META_ICON, true ) ?: '🪐' );
				$cluster = (string) ( get_term_meta( $t->term_id, self::META_CLUSTER, true ) ?: 'Kategorie' );
				$color   = (string) ( get_term_meta( $t->term_id, self::META_COLOR, true ) ?: '#C1272D' );
				?>
				<a class="aff-cat-card" style="border-top-color:<?php echo esc_attr( $color ); ?>" href="<?php echo esc_url( get_category_link( $t->term_id ) ); ?>">
					<span class="aff-cat-chip"><?php echo esc_html( $icon . ' ' . $cluster ); ?> · <?php echo intval( $t->count ); ?> Artikel</span>
					<h3><?php echo esc_html( $t->name ); ?></h3>
					<p><?php echo esc_html( $t->description ?: 'Beiträge und Praxis-Guides aus dieser Kategorie.' ); ?></p>
				</a>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Admin Page (Pills, Chips & 3px Hover-Lift Magiccards + 1-Click 25 Categories Installer).
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		$catalog = Affronter_Category_Atelier_Catalog::get_25_categories();
		$installed_count = 0;
		$seo_ready_count = 0;
		$status_map      = array();

		foreach ( $catalog as $item ) {
			$term = get_term_by( 'slug', $item['slug'], 'category' );
			if ( $term && ! is_wp_error( $term ) ) {
				$installed_count++;
				$has_seo = '' !== (string) get_term_meta( $term->term_id, self::META_SEO_DESC, true );
				if ( $has_seo ) {
					$seo_ready_count++;
				}
				$status_map[ $item['slug'] ] = array( 'installed' => true, 'term_id' => $term->term_id, 'has_seo' => $has_seo, 'link' => get_edit_term_link( $term->term_id, 'category' ) );
			} else {
				$status_map[ $item['slug'] ] = array( 'installed' => false, 'term_id' => 0, 'has_seo' => false, 'link' => '' );
			}
		}

		$msg_created = isset( $_GET['aff_created'] ) ? intval( $_GET['aff_created'] ) : -1;
		$msg_updated = isset( $_GET['aff_updated'] ) ? intval( $_GET['aff_updated'] ) : 0;
		$msg_errors  = isset( $_GET['aff_errors'] ) ? intval( $_GET['aff_errors'] ) : 0;
		?>
		<style>
			.aff-ca-wrap{max-width:1380px;margin:20px 20px 40px 0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#0B1530}
			.aff-ca-hero{background:linear-gradient(135deg,#0B1530 0%,#162447 62%,#C1272D 100%);color:#F8FAFC;border-radius:16px;padding:26px 28px;margin-bottom:20px;box-shadow:0 14px 32px rgba(11,21,48,.18)}
			.aff-ca-hero h1{margin:0 0 8px;font-size:26px;color:#fff;font-weight:800}
			.aff-ca-hero p{margin:0;color:#E2E8F0;font-size:14px;max-width:920px;line-height:1.55}
			.aff-ca-pills{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px;align-items:center}
			.aff-ca-btn{display:inline-flex;align-items:center;gap:8px;padding:11px 18px;border-radius:999px;font-weight:700;font-size:13.5px;border:none;cursor:pointer;text-decoration:none;transition:transform .15s ease,box-shadow .15s ease}
			.aff-ca-btn:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(0,0,0,.22)}
			.aff-ca-btn-mars{background:#C1272D;color:#fff}
			.aff-ca-btn-ochre{background:#D97706;color:#fff}
			.aff-ca-btn-navy{background:#0B1530;color:#fff;border:1px solid rgba(255,255,255,.25)}
			.aff-ca-btn-small{padding:6px 12px;font-size:12px}
			.aff-ca-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:20px}
			.aff-ca-kpi{background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:16px 18px;box-shadow:0 4px 12px rgba(11,21,48,.05)}
			.aff-ca-kpi .val{font-size:28px;font-weight:800;color:#0B1530}
			.aff-ca-kpi .lbl{font-size:12px;color:#64748B;text-transform:uppercase;letter-spacing:.04em;font-weight:700}
			.aff-ca-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:16px;margin-bottom:28px}
			.aff-ca-card{background:#fff;border:1px solid #E2E8F0;border-top:4px solid #C1272D;border-radius:14px;padding:18px;display:flex;flex-direction:column;gap:10px;box-shadow:0 4px 14px rgba(11,21,48,.05);transition:transform .18s ease,box-shadow .18s ease}
			.aff-ca-card:hover{transform:translateY(-3px);box-shadow:0 12px 24px rgba(11,21,48,.12)}
			.aff-ca-card-top{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
			.aff-ca-chip{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700}
			.aff-ca-chip-navy{background:#0B1530;color:#fff}
			.aff-ca-chip-ok{background:#DCFCE7;color:#166534}
			.aff-ca-chip-pend{background:#FEF3C7;color:#92400E}
			.aff-ca-card h3{margin:0;font-size:16.5px;color:#0B1530}
			.aff-ca-desc{margin:0;font-size:13px;color:#334155;line-height:1.5}
			.aff-ca-seo-box{background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:10px 12px;font-size:12px;line-height:1.45;color:#1E293B}
			.aff-ca-seo-box code{background:#E2E8F0;padding:1px 5px;border-radius:4px;font-size:11px}
			.aff-ca-panel{background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:20px;margin-top:20px}
			.aff-ca-notice{background:#DCFCE7;border:1px solid #86EFAC;color:#14532D;padding:14px 18px;border-radius:12px;margin-bottom:18px;font-weight:600}
		</style>

		<div class="wrap aff-ca-wrap">
			<div class="aff-ca-hero">
				<h1>🪐 Affronter Category Atelier — 25 Blog-Kategorien &amp; SEO-Studio (v<?php echo esc_html( AFFRONTER_CAT_ATELIER_VERSION ); ?>)</h1>
				<p>
					<strong>Affronter Cloud AI-Ecosystem · Affronter II | AI-Development and Digital Services GmbH (Leopoldstraße 2–8, 32051 Herford)</strong><br />
					Lege mit <strong>1 Klick</strong> alle <strong>25 kuratierten Blog-Kategorien</strong> inkl. deutscher Archiv-Beschreibung, SEO-Titel, Meta-Description, Fokus-Keywords, OpenGraph, JSON-LD <code>CollectionPage</code>-Schema sowie automatischer Yoast/RankMath/SEOPress-Synchronisation an. Bestehende Legal-Kategorien bleiben unberührt!
				</p>
				<div class="aff-ca-pills">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
						<input type="hidden" name="action" value="aff_cat_atelier_install_all" />
						<?php wp_nonce_field( 'aff_cat_atelier_install_all' ); ?>
						<button type="submit" class="aff-ca-btn aff-ca-btn-mars">🚀 Alle 25 Blog-Kategorien + SEO-Meta anlegen / aktualisieren</button>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
						<input type="hidden" name="action" value="aff_cat_atelier_export_json" />
						<?php wp_nonce_field( 'aff_cat_atelier_export_json' ); ?>
						<button type="submit" class="aff-ca-btn aff-ca-btn-ochre">⬇ Kategorien + SEO als JSON exportieren</button>
					</form>
					<a class="aff-ca-btn aff-ca-btn-navy" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=category' ) ); ?>">📋 Zu WordPress Kategorien →</a>
				</div>
			</div>

			<?php if ( $msg_created >= 0 ) : ?>
				<div class="aff-ca-notice">
					✅ Fertig! <strong><?php echo intval( $msg_created ); ?></strong> neu angelegt · <strong><?php echo intval( $msg_updated ); ?></strong> aktualisiert (inkl. Beschreibung &amp; SEO-Metadaten)<?php echo $msg_errors > 0 ? ' · ⚠ ' . intval( $msg_errors ) . ' Fehler' : ''; ?>.
				</div>
			<?php endif; ?>

			<div class="aff-ca-kpis">
				<div class="aff-ca-kpi"><div class="lbl">Kuratierte Blueprints</div><div class="val"><?php echo count( $catalog ); ?></div></div>
				<div class="aff-ca-kpi"><div class="lbl">Live in WordPress aktiv</div><div class="val"><?php echo intval( $installed_count ); ?> / <?php echo count( $catalog ); ?></div></div>
				<div class="aff-ca-kpi"><div class="lbl">Mit SEO-Metadaten</div><div class="val"><?php echo intval( $seo_ready_count ); ?> / <?php echo count( $catalog ); ?></div></div>
				<div class="aff-ca-kpi"><div class="lbl">Shortcode für Mars Dashboard</div><div class="val" style="font-size:16px;padding-top:8px;"><code>[affronter_category_grid]</code></div></div>
			</div>

			<div class="aff-ca-grid">
				<?php foreach ( $catalog as $idx => $item ) :
					$st = $status_map[ $item['slug'] ];
					?>
					<div class="aff-ca-card" style="border-top-color:<?php echo esc_attr( $item['color'] ); ?>">
						<div class="aff-ca-card-top">
							<span class="aff-ca-chip aff-ca-chip-navy">#<?php echo intval( $idx + 1 ); ?> · <?php echo esc_html( $item['icon'] . ' ' . $item['cluster'] ); ?></span>
							<?php if ( $st['installed'] ) : ?>
								<span class="aff-ca-chip aff-ca-chip-ok">✅ Live<?php echo $st['has_seo'] ? ' + SEO' : ''; ?></span>
							<?php else : ?>
								<span class="aff-ca-chip aff-ca-chip-pend">⏳ Bereit</span>
							<?php endif; ?>
						</div>
						<h3><?php echo esc_html( $item['name'] ); ?></h3>
						<p class="aff-ca-desc"><?php echo esc_html( $item['description'] ); ?></p>
						<div class="aff-ca-seo-box">
							<div><strong>Slug:</strong> <code>/category/<?php echo esc_html( $item['slug'] ); ?>/</code></div>
							<div><strong>SEO-Titel (<?php echo intval( mb_strlen( $item['seo_title'] ) ); ?> Z.):</strong> <?php echo esc_html( $item['seo_title'] ); ?></div>
							<div><strong>Meta-Desc (<?php echo intval( mb_strlen( $item['seo_desc'] ) ); ?> Z.):</strong> <?php echo esc_html( $item['seo_desc'] ); ?></div>
							<div><strong>Keywords:</strong> <?php echo esc_html( $item['keywords'] ); ?></div>
						</div>
						<div style="display:flex;gap:8px;justify-content:space-between;align-items:center;margin-top:auto;">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
								<input type="hidden" name="action" value="aff_cat_atelier_install_one" />
								<input type="hidden" name="cat_slug" value="<?php echo esc_attr( $item['slug'] ); ?>" />
								<?php wp_nonce_field( 'aff_cat_atelier_install_one' ); ?>
								<button type="submit" class="aff-ca-btn aff-ca-btn-mars aff-ca-btn-small">
									<?php echo $st['installed'] ? '🔄 Aktualisieren' : '+ Einzeln anlegen'; ?>
								</button>
							</form>
							<?php if ( $st['installed'] && ! empty( $st['link'] ) ) : ?>
								<a href="<?php echo esc_url( $st['link'] ); ?>" style="font-size:12px;font-weight:700;color:#0B1530;">Bearbeiten →</a>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="aff-ca-panel">
				<h2 style="margin-top:0;">📦 JSON-Batch-Import (für weitere Kategorien oder Transfer zu cms-blogger.eu)</h2>
				<p style="color:#475569;font-size:13px;">Füge hier ein JSON-Array mit <code>name</code>, <code>slug</code>, <code>description</code>, <code>seo_title</code>, <code>seo_desc</code> und <code>keywords</code> ein, um beliebig viele weitere Blog-Kategorien samt SEO-Metadaten in einem Durchgang anzulegen.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="aff_cat_atelier_import_json" />
					<?php wp_nonce_field( 'aff_cat_atelier_import_json' ); ?>
					<textarea name="categories_json" rows="6" style="width:100%;font-family:monospace;font-size:12px;border-radius:10px;border:1px solid #CBD5E1;padding:12px;" placeholder='[{"name":"Meine Kategorie","slug":"meine-kategorie","description":"Beschreibung...","seo_title":"SEO Titel | Affronter AI","seo_desc":"Meta Description 130-160 Zeichen...","keywords":"Key1, Key2"}]'></textarea>
					<p style="margin-bottom:0;"><button type="submit" class="aff-ca-btn aff-ca-btn-navy aff-ca-btn-small">⬆ JSON importieren &amp; SEO speichern</button></p>
				</form>
			</div>
		</div>
		<?php
	}
}

Affronter_Category_Atelier::init();
