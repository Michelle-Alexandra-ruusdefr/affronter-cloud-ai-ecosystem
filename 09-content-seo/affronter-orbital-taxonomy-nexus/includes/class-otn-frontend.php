<?php
/**
 * Frontend Category Archive Renderer, SEO <head> & JSON-LD Engine, and Shortcodes
 * Renders on Category Pages (is_category()):
 * - Full-width Canva Business+ Hero-Banner (optional custom height, overlay, kicker, CTA)
 * - First Mars Sol Dashboard A (5 Astronomy Magiccards + 10 Live World Clocks)
 * - Clickable Smooth-Scroll Table of Contents (auto-generated from H2/H3 in long guide)
 * - Up to 20,000+ Character Long-Form SEO Pillar-Guide
 * - Mars-Ocker Excel-Style Resource Table
 * - Accessible FAQ Accordion + Automatic FAQPage / CollectionPage / BreadcrumbList JSON-LD
 * - Related Category Pills for Internal SEO Linking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Affronter_OTN_Frontend {

	private $rendered_top    = false;
	private $rendered_bottom = false;

	public static function init() {
		$self = new self();
		add_action( 'wp_enqueue_scripts', array( $self, 'enqueue_frontend_assets' ) );
		add_filter( 'pre_get_document_title', array( $self, 'filter_document_title' ), 25 );
		add_action( 'wp_head', array( $self, 'render_seo_head' ), 5 );

		// Automatic theme-agnostic injection on category archive main query
		add_action( 'loop_start', array( $self, 'inject_archive_top' ), 5 );
		add_action( 'loop_end', array( $self, 'inject_archive_bottom' ), 20 );

		// Shortcodes for manual placement or Mars Sol Dashboard static pages
		add_shortcode( 'affronter_orbital_category_grid', array( $self, 'shortcode_category_grid' ) );
		add_shortcode( 'affronter_category_mars_hero', array( $self, 'shortcode_category_hero' ) );
		add_shortcode( 'affronter_category_long_guide', array( $self, 'shortcode_long_guide' ) );
		add_shortcode( 'affronter_category_faq', array( $self, 'shortcode_category_faq' ) );
		add_shortcode( 'affronter_mars_sol_astronomie', array( $self, 'shortcode_mars_sol' ) );
	}

	/**
	 * Enqueue frontend CSS and Mars Sol 1s ticker JS on category pages or when shortcodes are present.
	 */
	public function enqueue_frontend_assets() {
		global $post;
		$has_sc = is_a( $post, 'WP_Post' ) && (
			has_shortcode( $post->post_content, 'affronter_orbital_category_grid' ) ||
			has_shortcode( $post->post_content, 'affronter_category_mars_hero' ) ||
			has_shortcode( $post->post_content, 'affronter_category_long_guide' ) ||
			has_shortcode( $post->post_content, 'affronter_category_faq' ) ||
			has_shortcode( $post->post_content, 'affronter_mars_sol_astronomie' )
		);
		if ( ! is_category() && ! $has_sc ) {
			return;
		}
		wp_enqueue_style( 'aff-otn-frontend', AFF_OTN_URL . 'assets/otn-frontend.css', array(), AFF_OTN_VERSION );
		wp_enqueue_script( 'aff-otn-mars-sol', AFF_OTN_URL . 'assets/otn-mars-sol.js', array(), AFF_OTN_VERSION, true );
	}

	private function has_external_seo() {
		return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' );
	}

	/**
	 * Override <title> on category archives when no third-party SEO plugin handles it.
	 */
	public function filter_document_title( $title ) {
		$settings = Affronter_Orbital_Taxonomy_Nexus::get_settings();
		if ( ! is_category() || empty( $settings['enable_native_seo_head'] ) || $this->has_external_seo() ) {
			return $title;
		}
		$term = get_queried_object();
		if ( $term && isset( $term->term_id ) ) {
			$custom = (string) get_term_meta( $term->term_id, Affronter_Orbital_Taxonomy_Nexus::META_SEO_TITLE, true );
			if ( '' !== $custom ) {
				return $custom;
			}
		}
		return $title;
	}

	/**
	 * Emit SEO meta tags, OpenGraph (with Canva Hero as og:image), CollectionPage, BreadcrumbList & FAQPage JSON-LD.
	 */
	public function render_seo_head() {
		if ( ! is_category() ) {
			return;
		}
		$term = get_queried_object();
		if ( ! $term || ! isset( $term->term_id ) ) {
			return;
		}
		$tid       = (int) $term->term_id;
		$settings  = Affronter_Orbital_Taxonomy_Nexus::get_settings();
		$seo_title = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_TITLE, true ) ?: ( $term->name . ' | ' . get_bloginfo( 'name' ) );
		$seo_desc  = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_DESC, true );
		if ( '' === $seo_desc && ! empty( $term->description ) ) {
			$seo_desc = wp_trim_words( wp_strip_all_tags( $term->description ), 26, '…' );
		}
		$keywords  = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_KW, true );
		$robots    = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_ROBOTS, true ) ?: 'index, follow' );
		$canonical = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_CANONICAL, true ) ?: get_category_link( $tid );
		$hero_url  = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_URL, true );

		if ( ! empty( $settings['enable_native_seo_head'] ) && ! $this->has_external_seo() ) {
			echo "\n<!-- Affronter Orbital Taxonomy Nexus SEO v" . esc_html( AFF_OTN_VERSION ) . " -->\n";
			if ( '' !== $seo_desc ) {
				echo '<meta name="description" content="' . esc_attr( $seo_desc ) . '" />' . "\n";
			}
			if ( '' !== $keywords ) {
				echo '<meta name="keywords" content="' . esc_attr( $keywords ) . '" />' . "\n";
			}
			echo '<meta name="robots" content="' . esc_attr( $robots ) . '" />' . "\n";
			echo '<link rel="canonical" href="' . esc_url( $canonical ) . '" />' . "\n";
			echo '<meta property="og:type" content="website" />' . "\n";
			echo '<meta property="og:title" content="' . esc_attr( $seo_title ) . '" />' . "\n";
			if ( '' !== $seo_desc ) {
				echo '<meta property="og:description" content="' . esc_attr( $seo_desc ) . '" />' . "\n";
			}
			echo '<meta property="og:url" content="' . esc_url( $canonical ) . '" />' . "\n";
			if ( '' !== $hero_url ) {
				echo '<meta property="og:image" content="' . esc_url( $hero_url ) . '" />' . "\n";
				echo '<meta name="twitter:image" content="' . esc_url( $hero_url ) . '" />' . "\n";
			}
			echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
			echo '<meta name="twitter:title" content="' . esc_attr( $seo_title ) . '" />' . "\n";
			if ( '' !== $seo_desc ) {
				echo '<meta name="twitter:description" content="' . esc_attr( $seo_desc ) . '" />' . "\n";
			}
		}

		// Structured JSON-LD Graph: CollectionPage + BreadcrumbList + optional FAQPage
		$graph = array(
			array(
				'@type'       => 'CollectionPage',
				'name'        => $seo_title,
				'description' => $seo_desc,
				'url'         => $canonical,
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
			),
			array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => array(
					array( '@type' => 'ListItem', 'position' => 1, 'name' => get_bloginfo( 'name' ), 'item' => home_url( '/' ) ),
					array( '@type' => 'ListItem', 'position' => 2, 'name' => $term->name, 'item' => $canonical ),
				),
			),
		);

		if ( ! empty( $settings['enable_faq_schema'] ) ) {
			$faqs = Affronter_Orbital_Taxonomy_Nexus::parse_faqs( (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_FAQS_RAW, true ) );
			if ( ! empty( $faqs ) ) {
				$q_entities = array();
				foreach ( $faqs as $f ) {
					$q_entities[] = array(
						'@type'          => 'Question',
						'name'           => $f['q'],
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $f['a'],
						),
					);
				}
				$graph[] = array(
					'@type'      => 'FAQPage',
					'mainEntity' => $q_entities,
				);
			}
		}

		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
	}

	/**
	 * Process H2/H3 headings in the 20,000-char long guide to add unique smooth-scroll IDs & build TOC items.
	 *
	 * @param string $html Raw HTML content.
	 * @return array{html:string, toc:array<int, array{id:string, text:string, level:int}>}
	 */
	public static function enrich_headings_and_toc( $html ) {
		$toc  = array();
		$used = array();

		$processed = preg_replace_callback(
			'/<(h[23])([^>]*)>(.*?)<\/\1>/is',
			function ( $m ) use ( &$toc, &$used ) {
				$tag   = strtolower( $m[1] );
				$attrs = $m[2];
				$inner = $m[3];
				$plain = trim( wp_strip_all_tags( $inner ) );
				if ( '' === $plain ) {
					return $m[0];
				}
				$base = 'sec-' . sanitize_title( $plain );
				$id   = $base;
				$n    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n;
					$n++;
				}
				$used[ $id ] = true;
				$toc[]       = array(
					'id'    => $id,
					'text'  => $plain,
					'level' => ( 'h2' === $tag ) ? 2 : 3,
				);

				if ( false === stripos( $attrs, 'id=' ) ) {
					$attrs .= ' id="' . esc_attr( $id ) . '"';
				}
				return '<' . $tag . $attrs . ' class="otn-sec-heading">' . $inner . ' <a class="otn-back-top" href="#otn-toc" aria-label="Zurück zum Inhaltsverzeichnis">↑</a></' . $tag . '>';
			},
			$html
		);

		return array(
			'html' => is_string( $processed ) ? $processed : $html,
			'toc'  => $toc,
		);
	}

	/**
	 * Render Category Hero Banner + optional Mars Sol Dashboard A.
	 */
	public static function render_category_top_block( $term ) {
		$tid       = (int) $term->term_id;
		$settings  = Affronter_Orbital_Taxonomy_Nexus::get_settings();
		$hero_url  = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_URL, true );
		$hero_alt  = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_ALT, true ) ?: $term->name );
		$kicker    = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_KICKER, true ) ?: ( ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_ICON, true ) ?: '🪐' ) . ' ' . ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_CLUSTER, true ) ?: 'Affronter Cloud AI-Ecosystem' ) ) );
		$h1_text   = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_H1, true ) ?: $term->name );
		$height    = (int) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_HEIGHT, true ) ?: $settings['default_hero_height'] );
		$overlay   = (int) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_OVERLAY, true ) ?: 55 );
		$cta_label = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_CTA_LABEL, true );
		$cta_url   = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_CTA_URL, true );
		$accent    = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_COLOR, true ) ?: '#C1272D' );

		$show_mars_raw = get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_MARS_SOL, true );
		$show_mars     = ( '' === $show_mars_raw ) ? ! empty( $settings['default_show_mars_sol'] ) : ( '1' === (string) $show_mars_raw );
		$long_pos      = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_LONG_POSITION, true ) ?: $settings['default_long_position'] );

		$bg_style = '' !== $hero_url
			? 'min-height:' . intval( $height ) . 'px;background-image:linear-gradient(120deg,rgba(11,21,48,' . ( $overlay / 100 ) . '),rgba(193,39,45,' . max( 0.15, ( $overlay - 20 ) / 100 ) . ')),url(' . esc_url( $hero_url ) . ');'
			: 'min-height:220px;background:linear-gradient(135deg,#0B1530 0%,#162447 58%,' . esc_attr( $accent ) . ' 100%);';

		ob_start();
		?>
		<div class="otn-cat-shell">
			<header class="otn-cat-hero" style="<?php echo esc_attr( $bg_style ); ?>" role="banner" aria-label="<?php echo esc_attr( $hero_alt ); ?>">
				<div class="otn-cat-hero-inner">
					<span class="otn-hero-kicker"><?php echo esc_html( $kicker ); ?> · <?php echo intval( $term->count ); ?> Beiträge</span>
					<h1 class="otn-hero-title"><?php echo esc_html( $h1_text ); ?></h1>
					<?php if ( ! empty( $term->description ) ) : ?>
						<p class="otn-hero-lead"><?php echo esc_html( wp_strip_all_tags( $term->description ) ); ?></p>
					<?php endif; ?>
					<div class="otn-hero-actions">
						<?php if ( '' !== $cta_label && '' !== $cta_url ) : ?>
							<a class="otn-pill otn-pill-mars" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_label ); ?></a>
						<?php endif; ?>
						<?php if ( '' !== trim( (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_LONG_CONTENT, true ) ) ) : ?>
							<a class="otn-pill otn-pill-glass" href="#otn-pillar-guide">📖 Zum ausführlichen Guide ↓</a>
						<?php endif; ?>
					</div>
				</div>
			</header>

			<?php if ( $show_mars ) : ?>
				<?php echo Affronter_OTN_Mars_Sol::render( $term->name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>

			<?php
			if ( 'above' === $long_pos ) {
				echo self::render_long_guide_block( $term ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Auto-TOC + up to 20,000+ Character Long-Form SEO Pillar-Guide + Mars-Ocker Excel Resources + FAQs + Related Pills.
	 */
	public static function render_long_guide_block( $term ) {
		$tid      = (int) $term->term_id;
		$settings = Affronter_Orbital_Taxonomy_Nexus::get_settings();
		$raw_html = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_LONG_CONTENT, true );
		$res_list = Affronter_Orbital_Taxonomy_Nexus::parse_resources( (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_RESOURCES_RAW, true ) );
		$faqs     = Affronter_Orbital_Taxonomy_Nexus::parse_faqs( (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_FAQS_RAW, true ) );

		$show_toc_raw = get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_TOC, true );
		$show_toc     = ( '' === $show_toc_raw ) ? ! empty( $settings['default_show_toc'] ) : ( '1' === (string) $show_toc_raw );
		$show_rel_raw = get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_RELATED, true );
		$show_rel     = ( '' === $show_rel_raw ) ? ! empty( $settings['default_show_related'] ) : ( '1' === (string) $show_rel_raw );

		if ( '' === trim( $raw_html ) && empty( $res_list ) && empty( $faqs ) && ! $show_rel ) {
			return '';
		}

		$enriched = self::enrich_headings_and_toc( wpautop( wp_kses_post( $raw_html ) ) );
		$chars    = mb_strlen( wp_strip_all_tags( $raw_html ), 'UTF-8' );
		$mins     = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( $raw_html ) ) / 210 ) );

		ob_start();
		?>
		<div class="otn-cat-shell otn-pillar-shell" id="otn-pillar-guide">
			<?php if ( $show_toc && ! empty( $enriched['toc'] ) ) : ?>
				<nav class="otn-toc" id="otn-toc" aria-label="Inhaltsverzeichnis dieser Kategorie">
					<div class="otn-toc-head">
						<strong>📑 Inhaltsverzeichnis · <?php echo esc_html( $term->name ); ?></strong>
						<span class="otn-toc-meta"><?php echo number_format_i18n( $chars ); ?> Zeichen · ca. <?php echo intval( $mins ); ?> Min. Lesezeit</span>
					</div>
					<ol class="otn-toc-list">
						<?php foreach ( $enriched['toc'] as $item ) : ?>
							<li class="otn-toc-lvl-<?php echo intval( $item['level'] ); ?>">
								<a href="#<?php echo esc_attr( $item['id'] ); ?>"><?php echo esc_html( $item['text'] ); ?></a>
							</li>
						<?php endforeach; ?>
					</ol>
				</nav>
			<?php endif; ?>

			<?php if ( '' !== trim( $raw_html ) ) : ?>
				<article class="otn-long-article">
					<?php echo $enriched['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</article>
			<?php endif; ?>

			<?php if ( ! empty( $res_list ) ) : ?>
				<section class="otn-excel-section" aria-label="Empfohlene Ressourcen">
					<h2 class="otn-section-title">📊 Kuratierte Ressourcen-Matrix (Mars-Ocker Excel-Ansicht)</h2>
					<div class="otn-excel-scroll">
						<table class="otn-excel-table">
							<thead>
								<tr><th>#</th><th>A · Ressource / Plattform</th><th>B · Bereich</th><th>C · Nutzen &amp; Beschreibung</th><th>D · Link</th></tr>
							</thead>
							<tbody>
								<?php foreach ( $res_list as $idx => $r ) : ?>
									<tr class="otn-row-tint-<?php echo intval( $idx % 5 ); ?>">
										<th scope="row" class="otn-rownum"><?php echo intval( $idx + 1 ); ?></th>
										<td><strong><?php echo esc_html( $r['name'] ); ?></strong></td>
										<td><span class="otn-chip-mini"><?php echo esc_html( $r['type'] ); ?></span></td>
										<td><?php echo esc_html( $r['desc'] ); ?></td>
										<td>
											<?php if ( '' !== $r['url'] ) : ?>
												<a class="otn-pill otn-pill-small" href="<?php echo esc_url( $r['url'] ); ?>" target="_blank" rel="noopener noreferrer">Öffnen ↗</a>
											<?php else : ?>
												—
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( ! empty( $faqs ) ) : ?>
				<section class="otn-faq-section" aria-label="Häufige Fragen">
					<h2 class="otn-section-title">❓ Häufige Fragen zu <?php echo esc_html( $term->name ); ?></h2>
					<div class="otn-faq-list">
						<?php foreach ( $faqs as $f ) : ?>
							<details class="otn-faq-item">
								<summary><?php echo esc_html( $f['q'] ); ?></summary>
								<p><?php echo esc_html( $f['a'] ); ?></p>
							</details>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( $show_rel ) :
				$siblings = get_terms(
					array(
						'taxonomy'   => 'category',
						'hide_empty' => false,
						'exclude'    => array( $tid ),
						'number'     => 12,
						'orderby'    => 'name',
					)
				);
				if ( is_array( $siblings ) && ! empty( $siblings ) ) :
					?>
					<nav class="otn-related-section" aria-label="Weitere Themen-Kategorien">
						<h3 class="otn-related-title">🌌 Weitere Themenwelten im Affronter Cloud AI-Ecosystem</h3>
						<div class="otn-related-pills">
							<?php foreach ( $siblings as $sib ) :
								if ( 'uncategorized' === $sib->slug ) {
									continue;
								}
								$ic = (string) ( get_term_meta( $sib->term_id, Affronter_Orbital_Taxonomy_Nexus::META_ICON, true ) ?: '🪐' );
								?>
								<a class="otn-rel-pill" href="<?php echo esc_url( get_category_link( $sib->term_id ) ); ?>">
									<?php echo esc_html( $ic . ' ' . $sib->name ); ?>
								</a>
							<?php endforeach; ?>
						</div>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Inject Hero + Mars Sol Dashboard A above the main category loop.
	 */
	public function inject_archive_top( $query ) {
		if ( $this->rendered_top || is_admin() || ! $query->is_main_query() || ! $query->is_category() ) {
			return;
		}
		$settings = Affronter_Orbital_Taxonomy_Nexus::get_settings();
		if ( empty( $settings['auto_inject_archive'] ) ) {
			return;
		}
		$term = get_queried_object();
		if ( ! $term || ! isset( $term->term_id ) ) {
			return;
		}
		$this->rendered_top = true;
		echo self::render_category_top_block( $term ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Inject Long-Form SEO Pillar-Guide, Mars-Ocker Resources, FAQs & Related Pills below the category loop.
	 */
	public function inject_archive_bottom( $query ) {
		if ( $this->rendered_bottom || is_admin() || ! $query->is_main_query() || ! $query->is_category() ) {
			return;
		}
		$settings = Affronter_Orbital_Taxonomy_Nexus::get_settings();
		if ( empty( $settings['auto_inject_archive'] ) ) {
			return;
		}
		$term = get_queried_object();
		if ( ! $term || ! isset( $term->term_id ) ) {
			return;
		}
		$long_pos = (string) ( get_term_meta( $term->term_id, Affronter_Orbital_Taxonomy_Nexus::META_LONG_POSITION, true ) ?: $settings['default_long_position'] );
		if ( 'below' !== $long_pos ) {
			return;
		}
		$this->rendered_bottom = true;
		echo self::render_long_guide_block( $term ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/* --- Shortcodes --- */

	public function shortcode_mars_sol( $atts ) {
		$atts = shortcode_atts( array( 'label' => '' ), $atts );
		return Affronter_OTN_Mars_Sol::render( sanitize_text_field( $atts['label'] ) );
	}

	public function shortcode_category_hero() {
		if ( ! is_category() ) {
			return '';
		}
		$term = get_queried_object();
		return ( $term && isset( $term->term_id ) ) ? self::render_category_top_block( $term ) : '';
	}

	public function shortcode_long_guide() {
		if ( ! is_category() ) {
			return '';
		}
		$term = get_queried_object();
		return ( $term && isset( $term->term_id ) ) ? self::render_long_guide_block( $term ) : '';
	}

	public function shortcode_category_faq() {
		if ( ! is_category() ) {
			return '';
		}
		$term = get_queried_object();
		if ( ! $term || ! isset( $term->term_id ) ) {
			return '';
		}
		$faqs = Affronter_Orbital_Taxonomy_Nexus::parse_faqs( (string) get_term_meta( $term->term_id, Affronter_Orbital_Taxonomy_Nexus::META_FAQS_RAW, true ) );
		if ( empty( $faqs ) ) {
			return '';
		}
		ob_start();
		echo '<div class="otn-faq-list">';
		foreach ( $faqs as $f ) {
			echo '<details class="otn-faq-item"><summary>' . esc_html( $f['q'] ) . '</summary><p>' . esc_html( $f['a'] ) . '</p></details>';
		}
		echo '</div>';
		return (string) ob_get_clean();
	}

	/**
	 * Magiccards Directory of all Blog Categories for Mars Sol Dashboard Static Pages.
	 */
	public function shortcode_category_grid( $atts ) {
		$atts  = shortcode_atts( array( 'hide_uncategorized' => '1' ), $atts );
		$terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return '';
		}
		ob_start();
		?>
		<div class="otn-dir-grid">
			<?php foreach ( $terms as $t ) :
				if ( '1' === (string) $atts['hide_uncategorized'] && in_array( $t->slug, array( 'uncategorized', 'allgemein' ), true ) ) {
					continue;
				}
				$icon    = (string) ( get_term_meta( $t->term_id, Affronter_Orbital_Taxonomy_Nexus::META_ICON, true ) ?: '🪐' );
				$cluster = (string) ( get_term_meta( $t->term_id, Affronter_Orbital_Taxonomy_Nexus::META_CLUSTER, true ) ?: 'Kategorie' );
				$color   = (string) ( get_term_meta( $t->term_id, Affronter_Orbital_Taxonomy_Nexus::META_COLOR, true ) ?: '#C1272D' );
				$hero    = (string) get_term_meta( $t->term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_URL, true );
				?>
				<a class="otn-dir-card" style="border-top-color:<?php echo esc_attr( $color ); ?>" href="<?php echo esc_url( get_category_link( $t->term_id ) ); ?>">
					<?php if ( '' !== $hero ) : ?>
						<div class="otn-dir-thumb" style="background-image:url(<?php echo esc_url( $hero ); ?>)"></div>
					<?php endif; ?>
					<div class="otn-dir-body">
						<span class="otn-dir-chip"><?php echo esc_html( $icon . ' ' . $cluster ); ?> · <?php echo intval( $t->count ); ?> Artikel</span>
						<h3><?php echo esc_html( $t->name ); ?></h3>
						<p><?php echo esc_html( $t->description ?: 'Beiträge &amp; Pillar-Guides dieser Kategorie.' ); ?></p>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
