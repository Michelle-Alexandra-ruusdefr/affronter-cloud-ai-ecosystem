/* Affronter Orbital Taxonomy Nexus v2.0.0 — Admin Media Picker, Live 20k-Char Counter & Google SERP Preview */
(function ($) {
	'use strict';

	$(function () {
		// 1. WordPress Media Library Picker for Canva Business+ Hero-Banner
		var frame = null;
		$('#otn-pick-hero-btn').on('click', function (e) {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) {
				return;
			}
			if (frame) {
				frame.open();
				return;
			}
			frame = wp.media({
				title: 'Canva Business+ Hero-Banner wählen (1400×650 px empfohlen)',
				button: { text: 'Als Kategorie Hero-Banner verwenden' },
				multiple: false
			});
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				if (att && att.url) {
					$('#otn_hero_url').val(att.url).trigger('input');
					if (att.alt && !$('#otn_hero_alt').val()) {
						$('#otn_hero_alt').val(att.alt);
					}
					$('#otn-hero-preview').html('<img src="' + att.url + '" alt="" />');
				}
			});
			frame.open();
		});

		$('#otn-clear-hero-btn').on('click', function (e) {
			e.preventDefault();
			$('#otn_hero_url').val('');
			$('#otn-hero-preview').html('<span>Hero-Banner entfernt — wähle ein Canva-Business+ Bild aus der Mediathek.</span>');
		});

		$('#otn_hero_url').on('input change', function () {
			var u = $(this).val().trim();
			if (u) {
				$('#otn-hero-preview').html('<img src="' + u + '" alt="" />');
			}
		});

		// 2. Copy Canva-KI / Gemini Prompt button
		$('#otn-copy-canva-prompt').on('click', function () {
			var txt = $('#otn-canva-prompt-text').text();
			if (navigator.clipboard && txt) {
				navigator.clipboard.writeText(txt);
				var btn = $(this);
				btn.text('✅ Kopiert!');
				setTimeout(function () { btn.text('📋 Kopieren'); }, 1800);
			}
		});

		// 3. Live Google SERP Preview + SEO Title / Meta-Description counters
		$('#otn_seo_title').on('input', function () {
			var v = $(this).val();
			$('#otn-title-len').text(v.length);
			if (v.trim()) {
				$('#otn-serp-title').text(v);
			}
		});
		$('#otn_seo_desc').on('input', function () {
			var v = $(this).val();
			$('#otn-desc-len').text(v.length);
			if (v.trim()) {
				$('#otn-serp-desc').text(v);
			}
		});

		// 4. Live 20,000+ Character & Word Counter for wp_editor('otn_long_content')
		function updateLongCounter(rawHtml) {
			var div = document.createElement('div');
			div.innerHTML = rawHtml || '';
			var plain = (div.textContent || div.innerText || '').trim();
			var chars = plain.length;
			var words = plain ? plain.split(/\s+/).length : 0;
			$('#otn-long-chars').text(chars.toLocaleString('de-DE'));
			$('#otn-long-words').text(words.toLocaleString('de-DE'));
			var pct = Math.min(100, Math.round((chars / 20000) * 100));
			$('#otn-long-meter').css('width', pct + '%');
		}

		$('#otn_long_content').on('input keyup', function () {
			updateLongCounter($(this).val());
		});

		// Sync with TinyMCE when Visual mode is active
		setInterval(function () {
			if (typeof tinymce !== 'undefined') {
				var ed = tinymce.get('otn_long_content');
				if (ed && !ed.isHidden()) {
					updateLongCounter(ed.getContent());
				}
			}
		}, 1200);
	});
})(jQuery);
