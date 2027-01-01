<?php
/**
 * Supercharged Per-Category "Edit Category" & "Add Category" Studio
 * Adds:
 * 1. Canva Business+ Hero-Banner Studio (WP Media Library Picker, Alt, Height, Overlay, Kicker, Custom H1, CTA)
 * 2. Mars Sol Dashboard A Toggle, Auto-TOC Toggle & Related Category Pills Toggle
 * 3. Long-Form SEO Pillar-Guide Editor (wp_editor, up to 20,000+ characters with live char/word counter & position switch)
 * 4. Structured Category FAQs (FAQPage JSON-LD Rich Snippets)
 * 5. Mars-Ocker Excel Resource Matrix (Name | Cloud/Typ | Beschreibung | URL)
 * 6. Full SEO/GEO/Social Meta Cockpit + Live Google SERP Preview + 0-100 Score Column
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Affronter_OTN_Term_Editor {

	public static function init() {
		$self = new self();
		add_action( 'admin_enqueue_scripts', array( $self, 'enqueue_term_assets' ) );
		add_action( 'category_add_form_fields', array( $self, 'render_add_fields' ) );
		add_action( 'category_edit_form_fields', array( $self, 'render_edit_fields' ), 10, 1 );
		add_action( 'created_category', array( $self, 'save_fields' ), 10, 1 );
		add_action( 'edited_category', array( $self, 'save_fields' ), 10, 1 );
		add_filter( 'manage_edit-category_columns', array( $self, 'add_columns' ) );
		add_filter( 'manage_category_custom_column', array( $self, 'render_column' ), 10, 3 );
	}

	/**
	 * Load WordPress Media Library and OTN admin JS only on category edit/list screens.
	 */
	public function enqueue_term_assets( $hook ) {
		if ( ! in_array( $hook, array( 'term.php', 'edit-tags.php', 'posts_page_affronter-orbital-taxonomy-nexus' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script(
			'aff-otn-admin',
			AFF_OTN_URL . 'assets/otn-admin.js',
			array( 'jquery' ),
			AFF_OTN_VERSION,
			true
		);
	}

	/**
	 * Compact starter fields on "Add New Category" form.
	 */
	public function render_add_fields() {
		wp_nonce_field( 'aff_otn_save_term', 'aff_otn_term_nonce' );
		?>
		<div class="form-field">
			<label for="otn_seo_title">🪐 Orbital SEO-Titel (≤ 65 Zeichen)</label>
			<input type="text" name="otn_seo_title" id="otn_seo_title" maxlength="70" value="" placeholder="Kategorie-Name | Affronter AI" />
		</div>
		<div class="form-field">
			<label for="otn_seo_desc">🔎 Meta-Description (ideal 130–160 Zeichen)</label>
			<textarea name="otn_seo_desc" id="otn_seo_desc" rows="3" maxlength="200" placeholder="Klickstarke Beschreibung für Google &amp; KI-Antwortmaschinen…"></textarea>
		</div>
		<div class="form-field">
			<label for="otn_seo_keywords">🏷️ Fokus-Keywords (kommagetrennt)</label>
			<input type="text" name="otn_seo_keywords" id="otn_seo_keywords" value="" placeholder="Cloud AI, MCP Server, Affronter" />
		</div>
		<div class="form-field">
			<label><input type="checkbox" name="otn_show_mars_sol" value="1" checked /> 🪐 Erstes Mars Sol Dashboard A (5 Magiccards + 10 Weltuhren) aktivieren</label>
		</div>
		<p class="description">Nach dem Anlegen kannst du unter <strong>Bearbeiten</strong> das Canva-Business+-Hero-Banner, den 20.000-Zeichen-Pillar-Guide, FAQs &amp; die Mars-Ocker Excel-Tabelle hinzufügen.</p>
		<?php
	}

	/**
	 * Supercharged Edit-Category Studio on term.php?taxonomy=category.
	 *
	 * @param WP_Term $term Term object.
	 */
	public function render_edit_fields( $term ) {
		$tid      = (int) $term->term_id;
		$settings = Affronter_Orbital_Taxonomy_Nexus::get_settings();
		$metrics  = Affronter_Orbital_Taxonomy_Nexus::compute_seo_score( $tid );

		$seo_title      = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_TITLE, true );
		$seo_desc       = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_DESC, true );
		$keywords       = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_KW, true );
		$canonical      = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_CANONICAL, true );
		$robots         = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SEO_ROBOTS, true ) ?: 'index, follow' );
		$cluster        = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_CLUSTER, true ) ?: 'Ökosystem' );
		$icon           = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_ICON, true ) ?: '🪐' );
		$color          = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_COLOR, true ) ?: '#C1272D' );

		$hero_url       = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_URL, true );
		$hero_alt       = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_ALT, true );
		$hero_kicker    = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_KICKER, true );
		$hero_h1        = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_H1, true );
		$hero_height    = (int) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_HEIGHT, true ) ?: $settings['default_hero_height'] );
		$hero_overlay   = (int) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_OVERLAY, true ) ?: 55 );
		$hero_cta_label = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_CTA_LABEL, true );
		$hero_cta_url   = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_HERO_CTA_URL, true );

		$show_mars_raw  = get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_MARS_SOL, true );
		$show_mars      = ( '' === $show_mars_raw ) ? ! empty( $settings['default_show_mars_sol'] ) : ( '1' === (string) $show_mars_raw );
		$show_toc_raw   = get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_TOC, true );
		$show_toc       = ( '' === $show_toc_raw ) ? ! empty( $settings['default_show_toc'] ) : ( '1' === (string) $show_toc_raw );
		$show_rel_raw   = get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_RELATED, true );
		$show_rel       = ( '' === $show_rel_raw ) ? ! empty( $settings['default_show_related'] ) : ( '1' === (string) $show_rel_raw );

		$long_content   = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_LONG_CONTENT, true );
		$long_position  = (string) ( get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_LONG_POSITION, true ) ?: $settings['default_long_position'] );
		$faqs_raw       = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_FAQS_RAW, true );
		$resources_raw  = (string) get_term_meta( $tid, Affronter_Orbital_Taxonomy_Nexus::META_RESOURCES_RAW, true );

		$canva_prompt = 'Ultrawide 1400x650 cinematic sci-fi editorial hero banner (no text, no logos) for "' . $term->name . '" in Affronter Computing Planet Mars palette (#0B1530 deep navy, #C1272D Mars crimson, #D97706 ochre glow, #38BDF8 quantum cyan), calm left negative space for heading overlay, crisp 8k photorealistic style.';
		$term_link    = get_category_link( $tid );
		$score_color  = $metrics['score'] >= 80 ? '#16A34A' : ( $metrics['score'] >= 50 ? '#D97706' : '#C1272D' );

		wp_nonce_field( 'aff_otn_save_term', 'aff_otn_term_nonce' );
		?>
		<tr class="form-field">
			<td colspan="2" style="padding:18px 0 0;">
				<style>
					.otn-ed-studio{background:#F8FAFC;border:1px solid #CBD5E1;border-radius:16px;overflow:hidden;box-shadow:0 10px 26px rgba(11,21,48,.08);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;max-width:1180px}
					.otn-ed-banner{background:linear-gradient(135deg,#0B1530 0%,#162447 62%,#C1272D 100%);color:#F8FAFC;padding:20px 24px;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}
					.otn-ed-banner h2{margin:0;color:#fff;font-size:19px;font-weight:800}
					.otn-ed-banner p{margin:4px 0 0;color:#E2E8F0;font-size:13px}
					.otn-ed-score{background:rgba(255,255,255,.12);border:2px solid <?php echo esc_attr( $score_color ); ?>;border-radius:14px;padding:10px 16px;text-align:center;min-width:118px}
					.otn-ed-score strong{display:block;font-size:24px;color:#fff;line-height:1.1}
					.otn-ed-score span{font-size:11px;color:#E2E8F0;text-transform:uppercase;letter-spacing:.05em}
					.otn-ed-body{padding:20px 24px;display:flex;flex-direction:column;gap:18px}
					.otn-ed-card{background:#fff;border:1px solid #E2E8F0;border-top:4px solid #0B1530;border-radius:14px;padding:18px 20px}
					.otn-ed-card.is-mars{border-top-color:#C1272D}
					.otn-ed-card.is-ochre{border-top-color:#D97706}
					.otn-ed-card.is-cyan{border-top-color:#0284C7}
					.otn-ed-card h3{margin:0 0 12px;font-size:16px;color:#0B1530;display:flex;align-items:center;gap:8px}
					.otn-ed-grid-2{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px}
					.otn-ed-grid-3{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px}
					.otn-ed-field label{display:block;font-weight:700;font-size:12.5px;color:#0B1530;margin-bottom:5px}
					.otn-ed-field input[type=text],.otn-ed-field input[type=url],.otn-ed-field input[type=number],.otn-ed-field select,.otn-ed-field textarea{width:100%;max-width:100%;border:1px solid #CBD5E1;border-radius:9px;padding:8px 11px;font-size:13px;background:#fff}
					.otn-ed-hero-preview{margin-top:10px;border-radius:12px;overflow:hidden;border:1px dashed #94A3B8;background:#0B1530;min-height:110px;display:flex;align-items:center;justify-content:center;color:#CBD5E1;position:relative}
					.otn-ed-hero-preview img{width:100%;max-height:240px;object-fit:cover;display:block}
					.otn-ed-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:999px;font-weight:700;font-size:12.5px;border:none;cursor:pointer;text-decoration:none}
					.otn-ed-btn-mars{background:#C1272D;color:#fff}
					.otn-ed-btn-navy{background:#0B1530;color:#fff}
					.otn-ed-btn-ghost{background:#E2E8F0;color:#0B1530}
					.otn-ed-meter{height:8px;background:#E2E8F0;border-radius:999px;overflow:hidden;margin-top:6px}
					.otn-ed-meter-fill{height:100%;background:linear-gradient(90deg,#D97706,#16A34A);transition:width .2s ease}
					.otn-serp-box{background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:14px 16px;margin-top:12px}
					.otn-serp-url{font-size:12px;color:#15803D;margin-bottom:2px}
					.otn-serp-title{font-size:18px;color:#1D4ED8;font-weight:600;line-height:1.3;margin-bottom:4px}
					.otn-serp-desc{font-size:13px;color:#475569;line-height:1.45}
					.otn-canva-box{background:#FFF7ED;border:1px solid #FDBA74;border-radius:10px;padding:10px 12px;margin-top:10px;font-size:12px;color:#7C2D12}
					.otn-ed-checks{display:flex;flex-wrap:wrap;gap:16px}
					.otn-ed-checks label{display:inline-flex;align-items:center;gap:6px;font-weight:600;font-size:13px;color:#0B1530;cursor:pointer}
				</style>

				<div class="otn-ed-studio">
					<div class="otn-ed-banner">
						<div>
							<h2>🪐 Affronter Orbital Taxonomy Nexus — Category Super-Studio (v<?php echo esc_html( AFF_OTN_VERSION ); ?>)</h2>
							<p>Pimpe diese Kategorieseite mit Canva Business+ Hero-Banner, erstem Mars Sol Dashboard A, bis zu 20.000+ Zeichen Pillar-Content, FAQ-Schema &amp; Mars-Ocker Ressourcen-Tabelle.</p>
						</div>
						<div class="otn-ed-score">
							<strong><?php echo intval( $metrics['score'] ); ?> / 100</strong>
							<span>SEO &amp; UX Score</span>
						</div>
					</div>

					<div class="otn-ed-body">

						<!-- 1. CANVA BUSINESS+ HERO BANNER STUDIO -->
						<div class="otn-ed-card is-mars">
							<h3>🎨 1. Canva Business+ Hero-Banner Studio (1400×650 Ultrawide empfohlen)</h3>
							<div class="otn-ed-grid-2">
								<div class="otn-ed-field">
									<label for="otn_hero_url">Hero-Banner Bild-URL (Mediathek / Canva WebP oder PNG)</label>
									<div style="display:flex;gap:8px;align-items:center;">
										<input type="url" name="otn_hero_url" id="otn_hero_url" value="<?php echo esc_attr( $hero_url ); ?>" placeholder="https://affronter-group.com/wp-content/uploads/…" />
										<button type="button" class="otn-ed-btn otn-ed-btn-mars" id="otn-pick-hero-btn">🖼️ Mediathek</button>
										<button type="button" class="otn-ed-btn otn-ed-btn-ghost" id="otn-clear-hero-btn">✕</button>
									</div>
									<div class="otn-ed-hero-preview" id="otn-hero-preview">
										<?php if ( '' !== $hero_url ) : ?>
											<img src="<?php echo esc_url( $hero_url ); ?>" alt="<?php echo esc_attr( $hero_alt ?: $term->name ); ?>" />
										<?php else : ?>
											<span>Noch kein Hero-Banner gewählt — lade dein Canva-Business+ Banner (1400×650 WebP) hoch!</span>
										<?php endif; ?>
									</div>
								</div>
								<div style="display:flex;flex-direction:column;gap:10px;">
									<div class="otn-ed-grid-2">
										<div class="otn-ed-field">
											<label for="otn_hero_kicker">Kicker-Badge über H1</label>
											<input type="text" name="otn_hero_kicker" id="otn_hero_kicker" value="<?php echo esc_attr( $hero_kicker ); ?>" placeholder="z. B. Affronter Cloud AI-Ecosystem · Pillar Hub" />
										</div>
										<div class="otn-ed-field">
											<label for="otn_hero_h1">Custom H1-Überschrift (optional)</label>
											<input type="text" name="otn_hero_h1" id="otn_hero_h1" value="<?php echo esc_attr( $hero_h1 ); ?>" placeholder="Leer = Kategorie-Name" />
										</div>
									</div>
									<div class="otn-ed-grid-3">
										<div class="otn-ed-field">
											<label for="otn_hero_alt">Alt-Text (Barrierefreiheit &amp; SEO)</label>
											<input type="text" name="otn_hero_alt" id="otn_hero_alt" value="<?php echo esc_attr( $hero_alt ); ?>" placeholder="Canva Hero-Banner zu <?php echo esc_attr( $term->name ); ?>" />
										</div>
										<div class="otn-ed-field">
											<label for="otn_hero_height">Banner-Höhe (px, 240–650)</label>
											<input type="number" name="otn_hero_height" id="otn_hero_height" min="240" max="650" value="<?php echo intval( $hero_height ); ?>" />
										</div>
										<div class="otn-ed-field">
											<label for="otn_hero_overlay">Overlay-Kontrast (%, 10–90)</label>
											<input type="number" name="otn_hero_overlay" id="otn_hero_overlay" min="10" max="90" value="<?php echo intval( $hero_overlay ); ?>" />
										</div>
									</div>
									<div class="otn-ed-grid-2">
										<div class="otn-ed-field">
											<label for="otn_hero_cta_label">Hero CTA-Button Text (optional)</label>
											<input type="text" name="otn_hero_cta_label" id="otn_hero_cta_label" value="<?php echo esc_attr( $hero_cta_label ); ?>" placeholder="z. B. Zum Mars Sol Dashboard →" />
										</div>
										<div class="otn-ed-field">
											<label for="otn_hero_cta_url">Hero CTA-Button Link (URL oder #Anker)</label>
											<input type="text" name="otn_hero_cta_url" id="otn_hero_cta_url" value="<?php echo esc_attr( $hero_cta_url ); ?>" placeholder="https://… oder #otn-pillar-guide" />
										</div>
									</div>
									<div class="otn-canva-box">
										<strong>✨ Kopierfertiger Canva-KI / Gemini Prompt (1400×650 px) für diese Kategorie:</strong><br />
										<span id="otn-canva-prompt-text"><?php echo esc_html( $canva_prompt ); ?></span>
										<button type="button" class="otn-ed-btn otn-ed-btn-navy" style="margin-left:8px;padding:4px 10px;font-size:11px;" id="otn-copy-canva-prompt">📋 Kopieren</button>
									</div>
								</div>
							</div>
						</div>

						<!-- 2. MARS SOL DASHBOARD A & LAYOUT SWITCHES -->
						<div class="otn-ed-card is-ochre">
							<h3>🪐 2. Erstes Mars Sol Dashboard A &amp; Kategorie-Layout-Optionen</h3>
							<div class="otn-ed-checks">
								<label><input type="checkbox" name="otn_show_mars_sol" value="1" <?php checked( $show_mars ); ?> /> 🪐 <strong>Erstes Mars Sol Dashboard A</strong> anzeigen (5 Astronomie-Magiccards + 10 Live-Weltuhren)</label>
								<label><input type="checkbox" name="otn_show_toc" value="1" <?php checked( $show_toc ); ?> /> 📑 <strong>Automatisches anklickbares Inhaltsverzeichnis (TOC)</strong> über dem Langtext</label>
								<label><input type="checkbox" name="otn_show_related" value="1" <?php checked( $show_rel ); ?> /> 🔗 <strong>Verwandte Kategorie-Pills</strong> am Seitenende (interne SEO-Verlinkung)</label>
							</div>
							<div class="otn-ed-grid-3" style="margin-top:14px;">
								<div class="otn-ed-field">
									<label for="otn_cluster">Cluster-Badge</label>
									<input type="text" name="otn_cluster" id="otn_cluster" value="<?php echo esc_attr( $cluster ); ?>" />
								</div>
								<div class="otn-ed-field">
									<label for="otn_icon">Kategorie-Icon (Emoji)</label>
									<input type="text" name="otn_icon" id="otn_icon" value="<?php echo esc_attr( $icon ); ?>" />
								</div>
								<div class="otn-ed-field">
									<label for="otn_color">Mars-Akzentfarbe (Hex)</label>
									<input type="text" name="otn_color" id="otn_color" value="<?php echo esc_attr( $color ); ?>" placeholder="#C1272D" />
								</div>
							</div>
						</div>

						<!-- 3. LONG-FORM SEO PILLAR GUIDE (UP TO 20,000+ CHARS) -->
						<div class="otn-ed-card is-cyan">
							<h3>📝 3. Ausführliche Kategorie-Beschreibung / SEO Pillar-Guide (locker bis 20.000+ Zeichen)</h3>
							<div class="otn-ed-grid-2" style="margin-bottom:12px;">
								<div class="otn-ed-field">
									<label for="otn_long_position">Position des Langtextes auf der Kategorieseite</label>
									<select name="otn_long_position" id="otn_long_position">
										<option value="below" <?php selected( $long_position, 'below' ); ?>>Split-Modus (Empfohlen): Kurzintro oben + 20.000-Zeichen-Pillar-Guide unter den Artikeln</option>
										<option value="above" <?php selected( $long_position, 'above' ); ?>>Direkt oberhalb der Artikel (voller Pillar-Hub zuerst)</option>
										<option value="shortcode" <?php selected( $long_position, 'shortcode' ); ?>>Nur per Shortcode [affronter_category_long_guide] ausgeben</option>
									</select>
								</div>
								<div class="otn-ed-field">
									<label>Live-Längenkontrolle (Ziel für Google Pillar-Hubs: 3.000 – 20.000+ Zeichen)</label>
									<div style="font-size:13px;font-weight:700;color:#0B1530;">
										<span id="otn-long-chars"><?php echo intval( $metrics['long_chars'] ); ?></span> / 20.000+ Zeichen ·
										<span id="otn-long-words"><?php echo intval( str_word_count( wp_strip_all_tags( $long_content ) ) ); ?></span> Wörter
									</div>
									<div class="otn-ed-meter"><div class="otn-ed-meter-fill" id="otn-long-meter" style="width:<?php echo min( 100, intval( round( ( $metrics['long_chars'] / 20000 ) * 100 ) ) ); ?>%"></div></div>
								</div>
							</div>
							<?php
							wp_editor(
								$long_content,
								'otn_long_content',
								array(
									'textarea_name' => 'otn_long_content',
									'textarea_rows' => 14,
									'media_buttons' => true,
									'tinymce'       => true,
									'quicktags'     => true,
								)
							);
							?>
							<p class="description" style="margin-top:8px;">Tipp: Alle <code>&lt;h2&gt;</code>- und <code>&lt;h3&gt;</code>-Überschriften im Langtext bekommen automatisch saubere Sprunganker (<code>id="sec-…"</code>) für das anklickbare Inhaltsverzeichnis und „↑ Zurück nach oben“-Links!</p>
						</div>

						<!-- 4. STRUCTURED FAQS & MARS-OCKER EXCEL RESOURCES -->
						<div class="otn-ed-grid-2">
							<div class="otn-ed-card is-mars">
								<h3>❓ 4. Kategorie-FAQs (Automatisches <code>FAQPage</code> JSON-LD Schema)</h3>
								<div class="otn-ed-field">
									<label for="otn_faqs_raw">Eine FAQ pro Zeile im Format: <code>Frage | Antwort</code></label>
									<textarea name="otn_faqs_raw" id="otn_faqs_raw" rows="7" placeholder="Was bringt diese Kategorie? | Sie bietet praxiserprobte Cloud- &amp; KI-Guides…"><?php echo esc_textarea( $faqs_raw ); ?></textarea>
									<p class="description">Aktuell erkannt: <strong><?php echo intval( $metrics['faq_count'] ); ?> FAQ(s)</strong> — werden als barrierefreies Akkordeon &amp; Google Rich-Snippet-Schema ausgegeben.</p>
								</div>
							</div>

							<div class="otn-ed-card is-ochre">
								<h3>📊 5. Mars-Ocker Excel-Ressourcen-Matrix (Pinnwand)</h3>
								<div class="otn-ed-field">
									<label for="otn_resources_raw">Eine Zeile pro Tool/Link: <code>Name | Cloud/Typ | Kurzbeschreibung | https://…</code></label>
									<textarea name="otn_resources_raw" id="otn_resources_raw" rows="7" placeholder="AWS Docs | Cloud Suite | Offizielle Bedrock- &amp; Lambda-Doku | https://docs.aws.amazon.com"><?php echo esc_textarea( $resources_raw ); ?></textarea>
									<p class="description">Wird auf der Kategorieseite als echte <strong>Mars-Ocker Excel-Tabelle</strong> (Spalten A–D, Zeilennummern) gerendert.</p>
								</div>
							</div>
						</div>

						<!-- 5. SEO / GEO / SOCIAL META COCKPIT + LIVE GOOGLE SERP PREVIEW -->
						<div class="otn-ed-card">
							<h3>🔎 6. SEO-, GEO- &amp; Social-Meta-Cockpit + Live Google SERP-Vorschau</h3>
							<div class="otn-ed-grid-2">
								<div class="otn-ed-field">
									<label for="otn_seo_title">SEO-Titel (<span id="otn-title-len"><?php echo intval( mb_strlen( $seo_title, 'UTF-8' ) ); ?></span> / 65 Zeichen)</label>
									<input type="text" name="otn_seo_title" id="otn_seo_title" maxlength="75" value="<?php echo esc_attr( $seo_title ); ?>" />
								</div>
								<div class="otn-ed-field">
									<label for="otn_seo_keywords">Fokus-Keywords (kommagetrennt)</label>
									<input type="text" name="otn_seo_keywords" id="otn_seo_keywords" value="<?php echo esc_attr( $keywords ); ?>" />
								</div>
							</div>
							<div class="otn-ed-field" style="margin-top:10px;">
								<label for="otn_seo_desc">Meta-Description (<span id="otn-desc-len"><?php echo intval( mb_strlen( $seo_desc, 'UTF-8' ) ); ?></span> / 160 Zeichen · ideal 130–160)</label>
								<textarea name="otn_seo_desc" id="otn_seo_desc" rows="3" maxlength="220"><?php echo esc_textarea( $seo_desc ); ?></textarea>
							</div>
							<div class="otn-ed-grid-2" style="margin-top:10px;">
								<div class="otn-ed-field">
									<label for="otn_seo_canonical">Canonical URL Override (optional, leer = Standard-Archiv-URL)</label>
									<input type="url" name="otn_seo_canonical" id="otn_seo_canonical" value="<?php echo esc_attr( $canonical ); ?>" placeholder="<?php echo esc_attr( $term_link ); ?>" />
								</div>
								<div class="otn-ed-field">
									<label for="otn_seo_robots">Robots-Direktive</label>
									<select name="otn_seo_robots" id="otn_seo_robots">
										<option value="index, follow" <?php selected( $robots, 'index, follow' ); ?>>index, follow (Empfohlen)</option>
										<option value="noindex, follow" <?php selected( $robots, 'noindex, follow' ); ?>>noindex, follow</option>
									</select>
								</div>
							</div>

							<div class="otn-serp-box">
								<div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748B;margin-bottom:6px;">Live Google SERP-Vorschau</div>
								<div class="otn-serp-url"><?php echo esc_html( $term_link ); ?></div>
								<div class="otn-serp-title" id="otn-serp-title"><?php echo esc_html( $seo_title ?: ( $term->name . ' | ' . get_bloginfo( 'name' ) ) ); ?></div>
								<div class="otn-serp-desc" id="otn-serp-desc"><?php echo esc_html( $seo_desc ?: ( $term->description ?: 'Kategorie-Archiv auf affronter-group.com' ) ); ?></div>
							</div>
						</div>

					</div>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * Persist all supercharged category metadata securely.
	 */
	public function save_fields( $term_id ) {
		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		if ( ! isset( $_POST['aff_otn_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aff_otn_term_nonce'] ) ), 'aff_otn_save_term' ) ) {
			return;
		}

		$seo_title = sanitize_text_field( wp_unslash( $_POST['otn_seo_title'] ?? '' ) );
		$seo_desc  = sanitize_textarea_field( wp_unslash( $_POST['otn_seo_desc'] ?? '' ) );
		$keywords  = sanitize_text_field( wp_unslash( $_POST['otn_seo_keywords'] ?? '' ) );
		$hero_url  = esc_url_raw( wp_unslash( $_POST['otn_hero_url'] ?? '' ) );

		update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SEO_TITLE, $seo_title );
		update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SEO_DESC, $seo_desc );
		update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SEO_KW, $keywords );

		if ( isset( $_POST['otn_seo_canonical'] ) ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SEO_CANONICAL, esc_url_raw( wp_unslash( $_POST['otn_seo_canonical'] ) ) );
		}
		if ( isset( $_POST['otn_seo_robots'] ) ) {
			$rob = sanitize_text_field( wp_unslash( $_POST['otn_seo_robots'] ) );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SEO_ROBOTS, in_array( $rob, array( 'index, follow', 'noindex, follow' ), true ) ? $rob : 'index, follow' );
		}
		if ( isset( $_POST['otn_cluster'] ) ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_CLUSTER, sanitize_text_field( wp_unslash( $_POST['otn_cluster'] ) ) );
		}
		if ( isset( $_POST['otn_icon'] ) ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_ICON, sanitize_text_field( wp_unslash( $_POST['otn_icon'] ) ) );
		}
		if ( isset( $_POST['otn_color'] ) ) {
			$col = sanitize_hex_color( wp_unslash( $_POST['otn_color'] ) );
			if ( $col ) {
				update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_COLOR, $col );
			}
		}

		// Hero fields (present on Edit screen)
		if ( isset( $_POST['otn_hero_url'] ) ) {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_URL, $hero_url );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_ALT, sanitize_text_field( wp_unslash( $_POST['otn_hero_alt'] ?? '' ) ) );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_KICKER, sanitize_text_field( wp_unslash( $_POST['otn_hero_kicker'] ?? '' ) ) );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_H1, sanitize_text_field( wp_unslash( $_POST['otn_hero_h1'] ?? '' ) ) );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_HEIGHT, max( 240, min( 650, intval( $_POST['otn_hero_height'] ?? 380 ) ) ) );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_OVERLAY, max( 10, min( 90, intval( $_POST['otn_hero_overlay'] ?? 55 ) ) ) );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_CTA_LABEL, sanitize_text_field( wp_unslash( $_POST['otn_hero_cta_label'] ?? '' ) ) );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_HERO_CTA_URL, sanitize_text_field( wp_unslash( $_POST['otn_hero_cta_url'] ?? '' ) ) );

			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_MARS_SOL, ! empty( $_POST['otn_show_mars_sol'] ) ? '1' : '0' );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_TOC, ! empty( $_POST['otn_show_toc'] ) ? '1' : '0' );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_RELATED, ! empty( $_POST['otn_show_related'] ) ? '1' : '0' );

			$pos = sanitize_key( $_POST['otn_long_position'] ?? 'below' );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_LONG_POSITION, in_array( $pos, array( 'below', 'above', 'shortcode' ), true ) ? $pos : 'below' );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_LONG_CONTENT, wp_kses_post( wp_unslash( $_POST['otn_long_content'] ?? '' ) ) );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_FAQS_RAW, sanitize_textarea_field( wp_unslash( $_POST['otn_faqs_raw'] ?? '' ) ) );
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_RESOURCES_RAW, sanitize_textarea_field( wp_unslash( $_POST['otn_resources_raw'] ?? '' ) ) );
		} else {
			update_term_meta( $term_id, Affronter_Orbital_Taxonomy_Nexus::META_SHOW_MARS_SOL, ! empty( $_POST['otn_show_mars_sol'] ) ? '1' : '0' );
		}

		Affronter_Orbital_Taxonomy_Nexus::sync_external_seo( $term_id, $seo_title, $seo_desc, $keywords, $hero_url );
	}

	/**
	 * Add Orbital SEO Score & Hero/Longtext status columns to WP Categories table.
	 */
	public function add_columns( $columns ) {
		$columns['otn_studio'] = '🪐 Orbital Nexus (SEO / Hero / Langtext)';
		return $columns;
	}

	/**
	 * Render rich status chips in the WP Categories list table.
	 */
	public function render_column( $content, $column_name, $term_id ) {
		if ( 'otn_studio' !== $column_name ) {
			return $content;
		}
		$m   = Affronter_Orbital_Taxonomy_Nexus::compute_seo_score( (int) $term_id );
		$bg  = $m['score'] >= 80 ? '#DCFCE7' : ( $m['score'] >= 50 ? '#FEF3C7' : '#FEE2E2' );
		$fg  = $m['score'] >= 80 ? '#166534' : ( $m['score'] >= 50 ? '#92400E' : '#991B1B' );
		$out = '<span style="display:inline-block;padding:2px 8px;border-radius:999px;background:' . $bg . ';color:' . $fg . ';font-weight:700;font-size:11px;margin-right:4px;">SEO ' . intval( $m['score'] ) . '/100</span>';
		$out .= $m['has_hero'] ? '<span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#DBEAFE;color:#1E40AF;font-size:11px;font-weight:600;margin-right:4px;">🎨 Hero</span>' : '';
		$out .= $m['has_mars'] ? '<span style="display:inline-block;padding:2px 7px;border-radius:999px;background:#FFEDD5;color:#9A3412;font-size:11px;font-weight:600;margin-right:4px;">🪐 Mars Sol</span>' : '';
		$out .= '<div style="font-size:11px;color:#64748B;margin-top:3px;">📝 ' . number_format_i18n( $m['long_chars'] ) . ' Z. · ❓ ' . intval( $m['faq_count'] ) . ' FAQs</div>';
		return $out;
	}
}
