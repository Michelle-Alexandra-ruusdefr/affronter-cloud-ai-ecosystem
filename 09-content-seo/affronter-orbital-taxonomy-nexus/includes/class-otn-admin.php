<?php
/**
 * Affronter Orbital Taxonomy Nexus — Admin Command Center
 * Submenu under Posts -> Orbital Taxonomy Nexus (25 SEO)
 * Features: 1-Click 25 Categories Deployment (with starter Pillar-Guides, FAQs, Mars-Ocker resources & SEO Meta),
 * Global Display Options, 25 Magiccards with SEO Readiness Scores, and Full JSON Import/Export.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Affronter_OTN_Admin {

	public static function init() {
		$self = new self();
		add_action( 'admin_menu', array( $self, 'register_menu' ) );
		add_action( 'admin_post_aff_otn_install_all', array( $self, 'handle_install_all' ) );
		add_action( 'admin_post_aff_otn_install_one', array( $self, 'handle_install_one' ) );
		add_action( 'admin_post_aff_otn_save_settings', array( $self, 'handle_save_settings' ) );
		add_action( 'admin_post_aff_otn_import_json', array( $self, 'handle_import_json' ) );
		add_action( 'admin_post_aff_otn_export_json', array( $self, 'handle_export_json' ) );
	}

	public function register_menu() {
		add_posts_page(
			'Affronter Orbital Taxonomy Nexus',
			'🪐 Orbital Taxonomy Nexus',
			'manage_categories',
			'affronter-orbital-taxonomy-nexus',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Upsert a category blueprint safely (preserves custom long_content & hero_url if already edited unless overwrite=true).
	 */
	public static function upsert_category( $item, $overwrite_content = false ) {
		$name = sanitize_text_field( $item['name'] ?? '' );
		$slug = sanitize_title( $item['slug'] ?? $name );
		if ( '' === $name || '' === $slug ) {
			return array( 'status' => 'error', 'term_id' => 0 );
		}

		$desc     = sanitize_textarea_field( $item['description'] ?? '' );
		$existing = get_term_by( 'slug', $slug, 'category' );
		if ( ! $existing ) {
			$existing = get_term_by( 'name', $name, 'category' );
		}

		if ( $existing && ! is_wp_error( $existing ) ) {
			$term_id = (int) $existing->term_id;
			wp_update_term( $term_id, 'category', array( 'name' => $name, 'slug' => $slug, 'description' => $desc ) );
			$status = 'updated';
		} else {
			$created = wp_insert_term( $name, 'category', array( 'slug' => $slug, 'description' => $desc ) );
			if ( is_wp_error( $created ) ) {
				return array( 'status' => 'error', 'term_id' => 0 );
			}
			$term_id = (int) $created['term_id'];
			$status  = 'created';
		}

		$seo_title = sanitize_text_field( $item['seo_title'] ?? '' );
		$seo_desc  = sanitize_textarea_field( $item['seo_desc'] ?? '' );
		$keywords  = sanitize_text_field( $item['keywords'] ?? '' );
		$hero_url  = esc_url_raw( $item['hero_url'] ?? '' );

		update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SEO_TITLE, $seo_title );
		update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SEO_DESC, $seo_desc );
		update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SEO_KW, $keywords );
		update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SEO_ROBOTS, sanitize_text_field( $item['robots'] ?? 'index, follow' ) );
		update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_CLUSTER, sanitize_text_field( $item['cluster'] ?? 'Ökosystem' ) );
		update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_ICON, sanitize_text_field( $item['icon'] ?? '🪐' ) );
		update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_COLOR, sanitize_hex_color( $item['color'] ?? '#C1272D' ) ?: '#C1272D' );

		if ( '' === (string) get_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_MARS_SOL, true ) ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_MARS_SOL, '1' );
		}
		if ( '' === (string) get_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_TOC, true ) ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_TOC, '1' );
		}
		if ( '' === (string) get_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_RELATED, true ) ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_RELATED, '1' );
		}

		// Preserve user's custom 20k Pillar-Guide, FAQs, Resources & Canva Hero unless empty or explicitly overwritten
		$cur_long = trim( (string) get_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_LONG_CONTENT, true ) );
		if ( ( $overwrite_content || '' === $cur_long ) && ! empty( $item['long_content'] ) ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_LONG_CONTENT, wp_kses_post( $item['long_content'] ) );
		}
		$cur_faqs = trim( (string) get_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_FAQS_RAW, true ) );
		if ( ( $overwrite_content || '' === $cur_faqs ) && ! empty( $item['faqs'] ) ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_FAQS_RAW, sanitize_textarea_field( $item['faqs'] ) );
		}
		$cur_res = trim( (string) get_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_RESOURCES_RAW, true ) );
		if ( ( $overwrite_content || '' === $cur_res ) && ! empty( $item['resources'] ) ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_RESOURCES_RAW, sanitize_textarea_field( $item['resources'] ) );
		}
		if ( '' !== $hero_url ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_URL, $hero_url );
		}

		$effective_hero = (string) get_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_URL, true );
		Affronter_Orbital_Taxonomy_Nexus::sync_external_seo( $term_id, $seo_title, $seo_desc, $keywords, $effective_hero );

		return array( 'status' => $status, 'term_id' => $term_id );
	}

	public function handle_install_all() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'aff_otn_install_all' );
		$overwrite = ! empty( $_POST['overwrite_content'] );

		$created = 0;
		$updated = 0;
		$errors  = 0;
		foreach ( Affronter_OTN_Catalog::get_25_categories() as $item ) {
			$res = self::upsert_category( $item, $overwrite );
			if ( 'created' === $res['status'] ) {
				$created++;
			} elseif ( 'updated' === $res['status'] ) {
				$updated++;
			} else {
				$errors++;
			}
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'affronter-orbital-taxonomy-nexus', 'otn_c' => $created, 'otn_u' => $updated, 'otn_e' => $errors ), admin_url( 'edit.php' ) ) );
		exit;
	}

	public function handle_install_one() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'aff_otn_install_one' );
		$slug = sanitize_title( wp_unslash( $_POST['cat_slug'] ?? '' ) );

		$created = 0;
		$updated = 0;
		$errors  = 0;
		foreach ( Affronter_OTN_Catalog::get_25_categories() as $item ) {
			if ( $item['slug'] === $slug ) {
				$res = self::upsert_category( $item, false );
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
		wp_safe_redirect( add_query_arg( array( 'page' => 'affronter-orbital-taxonomy-nexus', 'otn_c' => $created, 'otn_u' => $updated, 'otn_e' => $errors ), admin_url( 'edit.php' ) ) );
		exit;
	}

	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'aff_otn_save_settings' );

		$pos = sanitize_key( $_POST['default_long_position'] ?? 'below' );
		$clean = array(
			'auto_inject_archive'    => ! empty( $_POST['auto_inject_archive'] ) ? 1 : 0,
			'default_show_mars_sol'  => ! empty( $_POST['default_show_mars_sol'] ) ? 1 : 0,
			'default_show_toc'       => ! empty( $_POST['default_show_toc'] ) ? 1 : 0,
			'default_show_related'   => ! empty( $_POST['default_show_related'] ) ? 1 : 0,
			'default_hero_height'    => max( 240, min( 650, intval( $_POST['default_hero_height'] ?? 380 ) ) ),
			'default_long_position'  => in_array( $pos, array( 'below', 'above', 'shortcode' ), true ) ? $pos : 'below',
			'enable_faq_schema'      => ! empty( $_POST['enable_faq_schema'] ) ? 1 : 0,
			'enable_native_seo_head' => ! empty( $_POST['enable_native_seo_head'] ) ? 1 : 0,
		);
		update_option( AFF_OTN_OPTION_KEY, $clean, false );

		wp_safe_redirect( add_query_arg( array( 'page' => 'affronter-orbital-taxonomy-nexus', 'otn_saved' => 1 ), admin_url( 'edit.php' ) ) );
		exit;
	}

	public function handle_import_json() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'aff_otn_import_json' );

		$decoded = json_decode( trim( (string) wp_unslash( $_POST['categories_json'] ?? '' ) ), true );
		$created = 0;
		$updated = 0;
		$errors  = 0;
		if ( is_array( $decoded ) ) {
			$list = isset( $decoded['categories'] ) && is_array( $decoded['categories'] ) ? $decoded['categories'] : $decoded;
			foreach ( $list as $item ) {
				if ( ! is_array( $item ) || empty( $item['name'] ) ) {
					continue;
				}
				$res = self::upsert_category( $item, true );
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
		wp_safe_redirect( add_query_arg( array( 'page' => 'affronter-orbital-taxonomy-nexus', 'otn_c' => $created, 'otn_u' => $updated, 'otn_e' => $errors ), admin_url( 'edit.php' ) ) );
		exit;
	}

	public function handle_export_json() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'aff_otn_export_json' );

		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) );
		$out   = array();
		if ( is_array( $terms ) ) {
			foreach ( $terms as $t ) {
				$tid   = (int) $t->term_id;
				$out[] = array(
					'name'         => $t->name,
					'slug'         => $t->slug,
					'description'  => $t->description,
					'seo_title'    => (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_TITLE, true ),
					'seo_desc'     => (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_DESC, true ),
					'keywords'     => (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_KW, true ),
					'robots'       => (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_ROBOTS, true ) ?: 'index, follow' ),
					'cluster'      => (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_CLUSTER, true ),
					'icon'         => (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_ICON, true ),
					'color'        => (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_COLOR, true ),
					'hero_url'     => (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_URL, true ),
					'long_content' => (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_LONG_CONTENT, true ),
					'faqs'         => (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_FAQS_RAW, true ),
					'resources'    => (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_RESOURCES_RAW, true ),
				);
			}
		}

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="affronter-orbital-categories-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode(
			array(
				'generator'  => 'Affronter Orbital Taxonomy Nexus v' . AFF_OTN_VERSION,
				'site'       => home_url(),
				'exported'   => gmdate( 'c' ),
				'count'      => count( $out ),
				'categories' => $out,
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);
		exit;
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		$catalog  = Affronter_OTN_Catalog::get_25_categories();
		$settings = Affronter_Orbital_Taxonomy_Nexus::get_settings();

		$live_cnt   = 0;
		$hero_cnt   = 0;
		$score_sum  = 0;
		$status_map = array();

		foreach ( $catalog as $item ) {
			$term = get_term_by( 'slug', $item['slug'], 'category' );
			if ( $term && ! is_wp_error( $term ) ) {
				$live_cnt++;
				$m = Affronter_Orbital_Taxonomy_Nexus::compute_seo_score( (int) $term->term_id );
				if ( $m['has_hero'] ) {
					$hero_cnt++;
				}
				$score_sum += $m['score'];
				$status_map[ $item['slug'] ] = array(
					'installed' => true,
					'term_id'   => (int) $term->term_id,
					'metrics'   => $m,
					'edit_url'  => get_edit_term_link( $term->term_id, 'category' ),
					'view_url'  => get_category_link( $term->term_id ),
				);
			} else {
				$status_map[ $item['slug'] ] = array( 'installed' => false, 'term_id' => 0 );
			}
		}
		$avg_score = $live_cnt > 0 ? (int) round( $score_sum / $live_cnt ) : 0;

		$c_msg = isset( $_GET['otn_c'] ) ? intval( $_GET['otn_c'] ) : -1;
		$u_msg = isset( $_GET['otn_u'] ) ? intval( $_GET['otn_u'] ) : 0;
		$e_msg = isset( $_GET['otn_e'] ) ? intval( $_GET['otn_e'] ) : 0;
		?>
		<style>
			.otn-adm{max-width:1400px;margin:20px 20px 40px 0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#0B1530}
			.otn-hero{background:linear-gradient(135deg,#0B1530 0%,#162447 60%,#C1272D 100%);color:#F8FAFC;border-radius:16px;padding:26px 28px;margin-bottom:20px;box-shadow:0 14px 32px rgba(11,21,48,.18)}
			.otn-hero h1{margin:0 0 8px;font-size:25px;color:#fff;font-weight:800}
			.otn-hero p{margin:0;color:#E2E8F0;font-size:14px;max-width:980px;line-height:1.55}
			.otn-pills{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px;align-items:center}
			.otn-btn{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;border-radius:999px;font-weight:700;font-size:13px;border:none;cursor:pointer;text-decoration:none;transition:transform .15s ease,box-shadow .15s ease}
			.otn-btn:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(0,0,0,.22)}
			.otn-btn-mars{background:#C1272D;color:#fff}
			.otn-btn-ochre{background:#D97706;color:#fff}
			.otn-btn-navy{background:#0B1530;color:#fff;border:1px solid rgba(255,255,255,.25)}
			.otn-btn-sm{padding:6px 12px;font-size:12px}
			.otn-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:20px}
			.otn-kpi{background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:15px 18px;box-shadow:0 4px 12px rgba(11,21,48,.05)}
			.otn-kpi .lbl{font-size:11.5px;color:#64748B;text-transform:uppercase;letter-spacing:.04em;font-weight:700}
			.otn-kpi .val{font-size:26px;font-weight:800;color:#0B1530;margin-top:4px}
			.otn-panel{background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:20px;margin-bottom:20px;box-shadow:0 4px 12px rgba(11,21,48,.04)}
			.otn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(370px,1fr));gap:16px;margin-bottom:24px}
			.otn-card{background:#fff;border:1px solid #E2E8F0;border-top:4px solid #C1272D;border-radius:14px;padding:18px;display:flex;flex-direction:column;gap:10px;box-shadow:0 4px 14px rgba(11,21,48,.05);transition:transform .18s ease,box-shadow .18s ease}
			.otn-card:hover{transform:translateY(-3px);box-shadow:0 12px 24px rgba(11,21,48,.12)}
			.otn-chip{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700}
			.otn-chip-navy{background:#0B1530;color:#fff}
			.otn-chip-ok{background:#DCFCE7;color:#166534}
			.otn-chip-pend{background:#FEF3C7;color:#92400E}
			.otn-seo-box{background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:10px 12px;font-size:12px;line-height:1.45;color:#1E293B}
			.otn-notice{background:#DCFCE7;border:1px solid #86EFAC;color:#14532D;padding:14px 18px;border-radius:12px;margin-bottom:18px;font-weight:600}
		</style>

		<div class="wrap otn-adm">
			<div class="otn-hero">
				<h1>🪐 Affronter Orbital Taxonomy Nexus — Mars Sol Category Suite (v<?php echo esc_html( AFF_OTN_VERSION ); ?>)</h1>
				<p>
					<strong>Eigenständige Lösung für affronter-group.com</strong> (kollisionsfrei zu <em>Affronter Category Atelier</em> auf cms-blogger.eu) · <strong>Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford</strong>.<br />
					Enthält <strong>25 kuratierte Cloud-AI Blog-Kategorien</strong> inkl. <strong>erstem Mars Sol Dashboard A</strong> (5 Astronomie-Magiccards + 10 Weltuhren), <strong>Canva Business+ Hero-Banner Studio</strong>, <strong>20.000+ Zeichen Pillar-Guide Editor</strong> mit Auto-TOC, <strong>FAQPage JSON-LD</strong> &amp; <strong>Mars-Ocker Excel-Ressourcen-Matrix</strong>.
				</p>
				<div class="otn-pills">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;display:inline-flex;align-items:center;gap:10px;flex-wrap:wrap;">
						<input type="hidden" name="action" value="aff_otn_install_all" />
						<?php wp_nonce_field( 'aff_otn_install_all' ); ?>
						<button type="submit" class="otn-btn otn-btn-mars">🚀 Alle 25 Blog-Kategorien + SEO + FAQs &amp; Pillar-Struktur anlegen</button>
						<label style="font-size:12px;color:#E2E8F0;cursor:pointer;"><input type="checkbox" name="overwrite_content" value="1" /> Bestehende Langtexte überschreiben</label>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
						<input type="hidden" name="action" value="aff_otn_export_json" />
						<?php wp_nonce_field( 'aff_otn_export_json' ); ?>
						<button type="submit" class="otn-btn otn-btn-ochre">⬇ Voll-Export (JSON inkl. Langtexte &amp; FAQs)</button>
					</form>
					<a class="otn-btn otn-btn-navy" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=category' ) ); ?>">✏️ Kategorien aufpeppen (WP-Liste) →</a>
				</div>
			</div>

			<?php if ( $c_msg >= 0 ) : ?>
				<div class="otn-notice">✅ Fertig! <strong><?php echo intval( $c_msg ); ?></strong> neu angelegt · <strong><?php echo intval( $u_msg ); ?></strong> aktualisiert<?php echo $e_msg > 0 ? ' · ⚠ ' . intval( $e_msg ) . ' Fehler' : ''; ?>.</div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['otn_saved'] ) ) : ?>
				<div class="otn-notice">✅ Globale Einstellungen für Affronter Orbital Taxonomy Nexus gespeichert!</div>
			<?php endif; ?>

			<div class="otn-kpis">
				<div class="otn-kpi"><div class="lbl">Kuratierte Blog-Kategorien</div><div class="val"><?php echo intval( $live_cnt ); ?> / <?php echo count( $catalog ); ?></div></div>
				<div class="otn-kpi"><div class="lbl">Ø SEO &amp; UX Score</div><div class="val"><?php echo intval( $avg_score ); ?> / 100</div></div>
				<div class="otn-kpi"><div class="lbl">Canva Hero-Banner aktiv</div><div class="val"><?php echo intval( $hero_cnt ); ?></div></div>
				<div class="otn-kpi"><div class="lbl">Mars Sol Dashboard A</div><div class="val" style="font-size:18px;padding-top:6px;"><?php echo ! empty( $settings['default_show_mars_sol'] ) ? '🟢 Aktiv (5+10)' : '⚪ Optional'; ?></div></div>
				<div class="otn-kpi"><div class="lbl">Mars-Dashboard Shortcode</div><div class="val" style="font-size:13px;padding-top:10px;"><code>[affronter_orbital_category_grid]</code></div></div>
			</div>

			<!-- Global Settings Panel -->
			<div class="otn-panel">
				<h2 style="margin-top:0;">⚙️ Globale Kategorie-Seiten-Optionen (für alle Archive auf affronter-group.com)</h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="aff_otn_save_settings" />
					<?php wp_nonce_field( 'aff_otn_save_settings' ); ?>
					<div style="display:flex;flex-wrap:wrap;gap:18px;margin-bottom:14px;">
						<label><input type="checkbox" name="auto_inject_archive" value="1" <?php checked( ! empty( $settings['auto_inject_archive'] ) ); ?> /> <strong>Automatische Darstellung</strong> auf allen Kategorie-Seiten (Hero + Mars Sol + 20k Guide + FAQs)</label>
						<label><input type="checkbox" name="default_show_mars_sol" value="1" <?php checked( ! empty( $settings['default_show_mars_sol'] ) ); ?> /> 🪐 <strong>Erstes Mars Sol Dashboard A</strong> standardmäßig aktiv</label>
						<label><input type="checkbox" name="default_show_toc" value="1" <?php checked( ! empty( $settings['default_show_toc'] ) ); ?> /> 📑 <strong>Auto-Inhaltsverzeichnis (TOC)</strong> standardmäßig aktiv</label>
						<label><input type="checkbox" name="default_show_related" value="1" <?php checked( ! empty( $settings['default_show_related'] ) ); ?> /> 🔗 <strong>Verwandte Kategorie-Pills</strong> aktiv</label>
						<label><input type="checkbox" name="enable_faq_schema" value="1" <?php checked( ! empty( $settings['enable_faq_schema'] ) ); ?> /> ❓ <strong>FAQPage JSON-LD</strong> Schema ausgeben</label>
						<label><input type="checkbox" name="enable_native_seo_head" value="1" <?php checked( ! empty( $settings['enable_native_seo_head'] ) ); ?> /> 🔎 <strong>Eigenes SEO-&lt;head&gt;</strong> aktiv (auto-pausiert bei Yoast/RankMath)</label>
					</div>
					<div style="display:flex;flex-wrap:wrap;gap:18px;align-items:center;">
						<label>Standard Hero-Höhe (px): <input type="number" name="default_hero_height" min="240" max="650" value="<?php echo intval( $settings['default_hero_height'] ); ?>" style="width:90px;" /></label>
						<label>Standard Langtext-Position:
							<select name="default_long_position">
								<option value="below" <?php selected( $settings['default_long_position'], 'below' ); ?>>Unterhalb der Beiträge (Split-SEO)</option>
								<option value="above" <?php selected( $settings['default_long_position'], 'above' ); ?>>Oberhalb der Beiträge</option>
								<option value="shortcode" <?php selected( $settings['default_long_position'], 'shortcode' ); ?>>Nur per Shortcode</option>
							</select>
						</label>
						<button type="submit" class="otn-btn otn-btn-navy otn-btn-sm">💾 Optionen speichern</button>
					</div>
				</form>
			</div>

			<!-- 25 Category Magiccards -->
			<div class="otn-grid">
				<?php foreach ( $catalog as $idx => $item ) :
					$st = $status_map[ $item['slug'] ];
					?>
					<div class="otn-card" style="border-top-color:<?php echo esc_attr( $item['color'] ); ?>">
						<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
							<span class="otn-chip otn-chip-navy">#<?php echo intval( $idx + 1 ); ?> · <?php echo esc_html( $item['icon'] . ' ' . $item['cluster'] ); ?></span>
							<?php if ( $st['installed'] ) : ?>
								<span class="otn-chip otn-chip-ok">✅ Live · SEO <?php echo intval( $st['metrics']['score'] ); ?>/100</span>
							<?php else : ?>
								<span class="otn-chip otn-chip-pend">⏳ Bereit</span>
							<?php endif; ?>
						</div>
						<h3 style="margin:0;font-size:16.5px;"><?php echo esc_html( $item['name'] ); ?></h3>
						<p style="margin:0;font-size:13px;color:#334155;line-height:1.5;"><?php echo esc_html( $item['description'] ); ?></p>
						<div class="otn-seo-box">
							<div><strong>Slug:</strong> <code>/category/<?php echo esc_html( $item['slug'] ); ?>/</code></div>
							<div><strong>SEO-Titel (<?php echo intval( mb_strlen( $item['seo_title'], 'UTF-8' ) ); ?> Z.):</strong> <?php echo esc_html( $item['seo_title'] ); ?></div>
							<div><strong>Meta-Desc (<?php echo intval( mb_strlen( $item['seo_desc'], 'UTF-8' ) ); ?> Z.):</strong> <?php echo esc_html( $item['seo_desc'] ); ?></div>
							<?php if ( $st['installed'] ) : ?>
								<div style="margin-top:4px;color:#0B1530;"><strong>Live-Status:</strong> <?php echo number_format_i18n( $st['metrics']['long_chars'] ); ?> Z. Langtext · <?php echo intval( $st['metrics']['faq_count'] ); ?> FAQs · <?php echo $st['metrics']['has_hero'] ? '🎨 Hero aktiv' : '🖼 Hero fehlt noch'; ?></div>
							<?php endif; ?>
						</div>
						<div style="display:flex;gap:8px;justify-content:space-between;align-items:center;margin-top:auto;flex-wrap:wrap;">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
								<input type="hidden" name="action" value="aff_otn_install_one" />
								<input type="hidden" name="cat_slug" value="<?php echo esc_attr( $item['slug'] ); ?>" />
								<?php wp_nonce_field( 'aff_otn_install_one' ); ?>
								<button type="submit" class="otn-btn otn-btn-mars otn-btn-sm"><?php echo $st['installed'] ? '🔄 Sync' : '+ Anlegen'; ?></button>
							</form>
							<?php if ( $st['installed'] ) : ?>
								<div style="display:flex;gap:10px;font-size:12px;font-weight:700;">
									<a href="<?php echo esc_url( $st['edit_url'] ); ?>" style="color:#C1272D;">🎨 Aufpeppen (Edit) →</a>
									<a href="<?php echo esc_url( $st['view_url'] ); ?>" target="_blank" style="color:#0B1530;">Ansehen ↗</a>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- JSON Batch Import -->
			<div class="otn-panel">
				<h2 style="margin-top:0;">📦 JSON-Batch-Import (inkl. Canva Hero-URL, 20.000-Zeichen Langtext, FAQs &amp; SEO)</h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="aff_otn_import_json" />
					<?php wp_nonce_field( 'aff_otn_import_json' ); ?>
					<textarea name="categories_json" rows="6" style="width:100%;font-family:monospace;font-size:12px;border-radius:10px;border:1px solid #CBD5E1;padding:12px;" placeholder='[{"name":"Meine Kategorie","slug":"meine-kategorie","description":"Kurzbeschreibung...","seo_title":"SEO Titel | Affronter AI","seo_desc":"Meta Description 130-160 Zeichen...","keywords":"Key1, Key2","hero_url":"https://...","long_content":"<h2>Pillar Guide</h2><p>Bis 20.000+ Zeichen...</p>","faqs":"Frage? | Antwort."}]'></textarea>
					<p style="margin-bottom:0;"><button type="submit" class="otn-btn otn-btn-navy otn-btn-sm">⬆ JSON importieren</button></p>
				</form>
			</div>
		</div>
		<?php
	}
}
