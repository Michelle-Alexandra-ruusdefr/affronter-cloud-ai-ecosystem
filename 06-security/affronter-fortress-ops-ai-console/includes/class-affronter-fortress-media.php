<?php
/** Bounded media studio: Gemini Interactions (Nano Banana 3/2.1, TTS 3.8, Lyria 4, Omni 1.2 Flash, Deep Research, Decision 2, Embedding 2), OpenAI & xAI, plus WP Media Library save. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Affronter_Fortress_Media {
	private static function file_result( $filename, $mime, $bytes, $note = '', $extra = array() ) {
		$res = array(
			'filename' => sanitize_file_name( $filename ),
			'mime'     => $mime,
			'base64'   => base64_encode( $bytes ),
			'note'     => $note,
		);
		return array_merge( $res, $extra );
	}

	private static function safe_asset_url( $url ) {
		$url = esc_url_raw( trim( (string) $url ) );
		if ( ! $url || 'https' !== strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) || ! wp_http_validate_url( $url ) ) {
			return new WP_Error( 'asset_url', 'Ungültige Medien-URL.' );
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( ! preg_match( '/(^|\.)x\.ai$/', $host ) ) {
			return new WP_Error( 'asset_host', 'Medien-URL liegt nicht auf einer zugelassenen xAI-Domain.' );
		}
		$ips = gethostbynamel( $host );
		if ( false === $ips || empty( $ips ) ) {
			return new WP_Error( 'asset_dns', 'Medien-Host konnte nicht aufgelöst werden.' );
		}
		foreach ( $ips as $ip ) {
			if ( false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return new WP_Error( 'asset_ssrf', 'Private oder reservierte Medienadresse blockiert.' );
			}
		}
		return $url;
	}

	private static function gemini_v1beta_base( $endpoint ) {
		$endpoint = untrailingslashit( (string) $endpoint );
		if ( preg_match( '#/v1(?:beta|alpha)?$#i', $endpoint ) ) {
			$endpoint = preg_replace( '#/v1(?:beta|alpha)?$#i', '/v1beta', $endpoint );
		} else {
			$endpoint .= '/v1beta';
		}
		return $endpoint;
	}

	private static function post_gemini( $url, $api_key, $body, $timeout = 150, $limit = 33554432 ) {
		$checked = Affronter_Fortress_Security::safe_endpoint( $url, 'gemini' );
		if ( is_wp_error( $checked ) ) { return $checked; }
		$r = wp_safe_remote_post(
			$checked,
			array(
				'timeout'             => $timeout,
				'redirection'         => 0,
				'headers'             => array(
					'Content-Type'   => 'application/json',
					'x-goog-api-key' => $api_key,
					'Api-Revision'   => '2026-05-20',
				),
				'body'                => wp_json_encode( $body ),
				'data_format'         => 'body',
				'limit_response_size' => $limit,
			)
		);
		if ( is_wp_error( $r ) ) { return $r; }
		$code = wp_remote_retrieve_response_code( $r );
		$raw  = wp_remote_retrieve_body( $r );
		$data = json_decode( $raw, true );
		if ( $code < 200 || $code >= 300 ) {
			$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : ( isset( $data['message'] ) ? $data['message'] : 'HTTP ' . $code );
			return new WP_Error( 'media_http', substr( Affronter_Fortress_Security::redact( (string) $msg ), 0, 500 ) );
		}
		return is_array( $data ) ? $data : array();
	}

	private static function extract_gemini_outputs( $data ) {
		$texts  = array();
		$images = array();
		$audios = array();
		$videos = array();

		$collect_item = function( $item ) use ( &$texts, &$images, &$audios, &$videos ) {
			if ( ! is_array( $item ) ) {
				return;
			}
			$itype = isset( $item['type'] ) ? (string) $item['type'] : '';
			if ( ( 'text' === $itype || '' === $itype ) && ! empty( $item['text'] ) ) {
				$texts[] = (string) $item['text'];
			} elseif ( 'image' === $itype && ! empty( $item['data'] ) ) {
				$images[] = array(
					'mime' => isset( $item['mime_type'] ) ? (string) $item['mime_type'] : 'image/png',
					'data' => (string) $item['data'],
				);
			} elseif ( 'audio' === $itype && ! empty( $item['data'] ) ) {
				$audios[] = array(
					'mime' => isset( $item['mime_type'] ) ? (string) $item['mime_type'] : 'audio/wav',
					'data' => (string) $item['data'],
				);
			} elseif ( 'video' === $itype && ! empty( $item['data'] ) ) {
				$videos[] = array(
					'mime' => isset( $item['mime_type'] ) ? (string) $item['mime_type'] : 'video/mp4',
					'data' => (string) $item['data'],
				);
			}
			$inline = isset( $item['inlineData'] ) ? $item['inlineData'] : ( isset( $item['inline_data'] ) ? $item['inline_data'] : null );
			if ( is_array( $inline ) && ! empty( $inline['data'] ) ) {
				$mime = isset( $inline['mimeType'] ) ? (string) $inline['mimeType'] : ( isset( $inline['mime_type'] ) ? (string) $inline['mime_type'] : 'image/png' );
				if ( 0 === strpos( $mime, 'audio/' ) ) {
					$audios[] = array( 'mime' => $mime, 'data' => (string) $inline['data'] );
				} elseif ( 0 === strpos( $mime, 'video/' ) ) {
					$videos[] = array( 'mime' => $mime, 'data' => (string) $inline['data'] );
				} else {
					$images[] = array( 'mime' => $mime, 'data' => (string) $inline['data'] );
				}
			}
		};

		$steps = isset( $data['steps'] ) && is_array( $data['steps'] ) ? $data['steps'] : array();
		foreach ( $steps as $step ) {
			if ( ! is_array( $step ) || ( isset( $step['type'] ) && 'model_output' !== $step['type'] ) ) {
				continue;
			}
			$items = isset( $step['content'] ) && is_array( $step['content'] ) ? $step['content'] : array();
			foreach ( $items as $item ) {
				$collect_item( $item );
			}
		}

		if ( ! empty( $data['outputs'] ) && is_array( $data['outputs'] ) ) {
			foreach ( $data['outputs'] as $item ) {
				$collect_item( $item );
			}
		}
		if ( ! empty( $data['output_image']['data'] ) ) {
			$images[] = array(
				'mime' => isset( $data['output_image']['mime_type'] ) ? (string) $data['output_image']['mime_type'] : 'image/png',
				'data' => (string) $data['output_image']['data'],
			);
		}
		if ( ! empty( $data['output_audio']['data'] ) ) {
			$audios[] = array(
				'mime' => isset( $data['output_audio']['mime_type'] ) ? (string) $data['output_audio']['mime_type'] : 'audio/wav',
				'data' => (string) $data['output_audio']['data'],
			);
		}
		if ( ! empty( $data['candidates'] ) && is_array( $data['candidates'] ) ) {
			foreach ( $data['candidates'] as $cand ) {
				$parts = isset( $cand['content']['parts'] ) && is_array( $cand['content']['parts'] ) ? $cand['content']['parts'] : array();
				foreach ( $parts as $part ) {
					$collect_item( $part );
				}
			}
		}

		return array(
			'text'   => trim( implode( "\n\n", $texts ) ),
			'images' => $images,
			'audios' => $audios,
			'videos' => $videos,
		);
	}

	private static function sanitize_opts( $opts ) {
		$opts = is_array( $opts ) ? $opts : array();
		$aspect = isset( $opts['aspect_ratio'] ) ? (string) $opts['aspect_ratio'] : '16:9';
		if ( ! in_array( $aspect, array( '1:1', '16:9', '21:9', '3:2', '2:3', '4:3', '3:4', '4:5', '5:4', '9:16', '1:4', '4:1', '1:8', '8:1' ), true ) ) {
			$aspect = '16:9';
		}
		$size = isset( $opts['image_size'] ) ? strtoupper( sanitize_text_field( (string) $opts['image_size'] ) ) : '2K';
		if ( ! in_array( $size, array( '1K', '2K', '4K', '8K', '360P', '720P', '1080P' ), true ) ) {
			$size = '2K';
		}
		$bg = isset( $opts['background'] ) ? sanitize_key( (string) $opts['background'] ) : 'auto';
		if ( ! in_array( $bg, array( 'auto', 'opaque', 'transparent' ), true ) ) {
			$bg = 'auto';
		}
		$mime = isset( $opts['mime_type'] ) ? strtolower( sanitize_text_field( (string) $opts['mime_type'] ) ) : 'image/png';
		if ( ! in_array( $mime, array( 'image/png', 'image/jpeg' ), true ) ) {
			$mime = 'image/png';
		}
		if ( 'transparent' === $bg ) {
			$mime = 'image/png';
		}
		$voice = isset( $opts['voice'] ) ? sanitize_text_field( (string) $opts['voice'] ) : 'Kore';
		if ( ! preg_match( '/^[A-Za-z0-9_\-]{2,40}$/', $voice ) ) {
			$voice = 'Kore';
		}
		$style = isset( $opts['style'] ) ? substr( sanitize_text_field( (string) $opts['style'] ), 0, 120 ) : 'warm and authoritative';
		$radio_preset = isset( $opts['radio_preset'] ) ? sanitize_key( (string) $opts['radio_preset'] ) : 'radio-fm';
		$model_override = isset( $opts['model_override'] ) ? trim( sanitize_text_field( (string) $opts['model_override'] ) ) : '';
		if ( $model_override && ! preg_match( '/^[A-Za-z0-9.\-_\/]{3,80}$/', $model_override ) ) {
			$model_override = '';
		}
		return array(
			'aspect_ratio'   => $aspect,
			'image_size'     => $size,
			'background'     => $bg,
			'mime_type'      => $mime,
			'voice'          => $voice,
			'style'          => $style ? $style : 'warm and authoritative',
			'radio_preset'   => $radio_preset ? $radio_preset : 'radio-fm',
			'model_override' => $model_override,
		);
	}

	public static function generate( $profile_id, $type, $prompt, $opts = array() ) {
		if ( ! Affronter_Fortress_Modules::extension_enabled( 'media-studio' ) ) {
			return new WP_Error( 'extension_disabled', 'Extension Media Studio ist deaktiviert.' );
		}
		$type   = sanitize_key( $type );
		$prompt = trim( wp_strip_all_tags( (string) $prompt ) );
		if ( '' === $prompt || strlen( $prompt ) > 12000 ) {
			return new WP_Error( 'media_prompt', 'Prompt fehlt oder überschreitet 12.000 Zeichen.' );
		}
		$opts = self::sanitize_opts( $opts );

		$external = apply_filters( 'affronter_fortress_media_generate', null, $profile_id, $type, $prompt, $opts );
		if ( is_wp_error( $external ) || is_array( $external ) ) { return $external; }

		if ( in_array( $type, array( 'text', 'summary' ), true ) ) {
			$instruction = 'summary' === $type
				? 'Create a faithful, structured summary. Do not invent facts.'
				: 'Create the requested text in rich GitHub-Flavored Markdown. Mark uncertainty and do not invent sources.';
			$r = Affronter_Fortress_AI::generate_with_profile(
				$profile_id,
				array(
					array( 'role' => 'system', 'content' => $instruction ),
					array( 'role' => 'user', 'content' => $prompt ),
				),
				array()
			);
			if ( is_wp_error( $r ) ) { return $r; }
			Affronter_Fortress_Security::audit( 'media', 'generate', 'ok', $type );
			return self::file_result( 'affronter-' . $type . '-' . gmdate( 'Ymd-His' ) . '.md', 'text/markdown', $r['content'], 'Text-Ausgabe (' . $r['model'] . ') bereit.' );
		}

		if ( in_array( $type, array( 'music-brief', 'video-brief' ), true ) ) {
			$label = 'music-brief' === $type ? 'Music generation brief' : 'Video generation brief';
			$body  = "# " . $label . "\n\nGenerated: " . gmdate( 'c' ) . "\n\n## Source prompt\n\n" . $prompt . "\n\n## Parameters\n\n- Aspect ratio: " . $opts['aspect_ratio'] . "\n- Resolution: " . $opts['image_size'] . "\n";
			return self::file_result( 'affronter-' . $type . '-' . gmdate( 'Ymd-His' ) . '.md', 'text/markdown', $body, 'Portables Briefing erzeugt.' );
		}

		$p = Affronter_Fortress_AI::connection_profile( $profile_id );
		if ( is_wp_error( $p ) ) { return $p; }

		if ( 'gemini' === $p['provider'] ) {
			return self::generate_gemini( $p, $type, $prompt, $opts );
		}

		$endpoint = untrailingslashit( $p['endpoint'] );
		$headers  = array( 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $p['api_key'] );

		if ( 'image' === $type ) {
			if ( ! in_array( $p['provider'], array( 'openai', 'chatgpt', 'grok' ), true ) ) {
				return new WP_Error( 'media_provider', 'Bildausgabe unterstützt Google Gemini, OpenAI und xAI-Profile.' );
			}
			$url   = $endpoint . '/images/generations';
			$model = $opts['model_override'] ? $opts['model_override'] : ( ! empty( $p['image_model'] ) ? $p['image_model'] : ( 'grok' === $p['provider'] ? 'grok-imagine-image-2.0' : 'gpt-image-2.5' ) );
			$body  = array( 'model' => $model, 'prompt' => $prompt, 'size' => '1024x1024', 'response_format' => 'grok' === $p['provider'] ? 'url' : 'b64_json' );
			$limit = 12582912; $mime = 'image/png'; $ext = 'png';
		} elseif ( 'speech' === $type || 'radio' === $type ) {
			if ( ! in_array( $p['provider'], array( 'openai', 'chatgpt' ), true ) ) {
				return new WP_Error( 'media_provider', 'Sprachausgabe unterstützt Google Gemini (gemini-3.8-flash-tts) und OpenAI-Profile.' );
			}
			$url   = $endpoint . '/audio/speech';
			$model = $opts['model_override'] ? $opts['model_override'] : ( ! empty( $p['audio_model'] ) ? $p['audio_model'] : 'gpt-4o-mini-tts' );
			$body  = array( 'model' => $model, 'voice' => 'alloy', 'input' => $prompt, 'format' => 'mp3' );
			$limit = 12582912; $mime = 'audio/mpeg'; $ext = 'mp3';
		} elseif ( 'video' === $type ) {
			if ( 'grok' !== $p['provider'] ) {
				return new WP_Error( 'media_provider', 'Text-zu-Video unterstützt Google Gemini (gemini-omni-1.2-flash) und xAI-Grok-Profile.' );
			}
			$url   = $endpoint . '/videos/generations';
			$model = $opts['model_override'] ? $opts['model_override'] : ( ! empty( $p['video_model'] ) ? $p['video_model'] : 'grok-imagine-video-1.5-lite' );
			$body  = array( 'model' => $model, 'prompt' => $prompt, 'duration' => 6, 'aspect_ratio' => $opts['aspect_ratio'], 'resolution' => '720p' );
			$limit = 1048576; $mime = 'application/json'; $ext = 'json';
		} else {
			return new WP_Error( 'media_type', 'Dieser Medientyp (' . $type . ') benötigt ein Google Gemini API-Profil.' );
		}

		$checked = Affronter_Fortress_Security::safe_endpoint( $url, $p['provider'] );
		if ( is_wp_error( $checked ) ) { return $checked; }
		$r = wp_safe_remote_post( $checked, array( 'timeout' => 90, 'redirection' => 0, 'headers' => $headers, 'body' => wp_json_encode( $body ), 'data_format' => 'body', 'limit_response_size' => $limit ) );
		if ( is_wp_error( $r ) ) { return $r; }
		$code  = wp_remote_retrieve_response_code( $r );
		$bytes = wp_remote_retrieve_body( $r );
		if ( $code < 200 || $code >= 300 ) {
			$data = json_decode( $bytes, true );
			$msg  = isset( $data['error']['message'] ) ? $data['error']['message'] : 'HTTP ' . $code;
			return new WP_Error( 'media_http', substr( Affronter_Fortress_Security::redact( $msg ), 0, 500 ) );
		}
		if ( 'video' === $type ) {
			$data = json_decode( $bytes, true );
			$job  = isset( $data['request_id'] ) ? sanitize_text_field( $data['request_id'] ) : '';
			if ( ! $job ) { return new WP_Error( 'media_video', 'Provider lieferte keine Video-Job-ID.' ); }
			Affronter_Fortress_Security::audit( 'media', 'video_start', 'ok', $p['provider'] );
			return array( 'job' => true, 'job_id' => $job, 'status' => 'queued', 'note' => 'Asynchroner xAI-Video-Job gestartet. Providerkosten können entstehen.' );
		}
		if ( 'image' === $type ) {
			$data = json_decode( $bytes, true );
			if ( 'grok' === $p['provider'] ) {
				$asset = isset( $data['data'][0]['url'] ) ? self::safe_asset_url( $data['data'][0]['url'] ) : new WP_Error( 'media_image', 'Provider lieferte keine Bild-URL.' );
				if ( is_wp_error( $asset ) ) { return $asset; }
				Affronter_Fortress_Security::audit( 'media', 'generate', 'ok', $type . ':' . $p['provider'] );
				return array( 'filename' => 'affronter-image-' . gmdate( 'Ymd-His' ) . '.jpg', 'mime' => 'image/jpeg', 'url' => $asset, 'note' => 'xAI-Bild bereit.' );
			}
			$bytes = isset( $data['data'][0]['b64_json'] ) ? base64_decode( $data['data'][0]['b64_json'], true ) : false;
			if ( false === $bytes || '' === $bytes ) { return new WP_Error( 'media_image', 'Provider lieferte keine eingebetteten Bilddaten.' ); }
		}
		Affronter_Fortress_Security::audit( 'media', 'generate', 'ok', $type . ':' . $p['provider'] );
		return self::file_result( 'affronter-' . $type . '-' . gmdate( 'Ymd-His' ) . '.' . $ext, $mime, $bytes );
	}

	private static function generate_gemini( $p, $type, $prompt, $opts ) {
		$base = self::gemini_v1beta_base( $p['endpoint'] );
		$api_key = $p['api_key'];

		if ( 'image' === $type || 'svg' === $type ) {
			$default_img = ( 'svg' === $type || '8K' === $opts['image_size'] || 'transparent' === $opts['background'] ) ? 'gemini-nano-banana-3' : 'gemini-nano-banana-2.1';
			$model = $opts['model_override'] ? $opts['model_override'] : ( ! empty( $p['image_model'] ) ? $p['image_model'] : $default_img );
			if ( 'svg' === $type ) {
				$model = 'gemini-nano-banana-3';
			}
			$img_size = in_array( $opts['image_size'], array( '1K', '2K', '4K', '8K' ), true ) ? $opts['image_size'] : '2K';
			if ( '8K' === $img_size && 'gemini-nano-banana-3' !== $model ) {
				$img_size = '4K';
			}
			$resp_fmt = array(
				'type'         => 'image',
				'aspect_ratio' => $opts['aspect_ratio'],
				'image_size'   => $img_size,
			);
			$gen_cfg = array( 'thinking_level' => 'medium' );
			if ( 'svg' === $type ) {
				$gen_cfg['image_config'] = array( 'task' => 'svg_layering' );
			} elseif ( false !== strpos( $model, 'nano-banana-3' ) ) {
				$resp_fmt['mime_type']  = $opts['mime_type'];
				$resp_fmt['background'] = $opts['background'];
			}

			$body = array(
				'model'             => $model,
				'input'             => array( array( 'type' => 'text', 'text' => $prompt ) ),
				'response_format'   => $resp_fmt,
				'generation_config' => $gen_cfg,
			);
			$data = self::post_gemini( $base . '/interactions', $api_key, $body, 180, 33554432 );
			$out  = ! is_wp_error( $data ) ? self::extract_gemini_outputs( $data ) : array( 'images' => array(), 'text' => '' );

			// Fallback 2: Minimal Interactions API payload with gemini-nano-banana-2.1
			if ( ( is_wp_error( $data ) || empty( $out['images'] ) ) && 'svg' !== $type ) {
				$min_body = array(
					'model'           => 'gemini-nano-banana-2.1',
					'input'           => array( array( 'type' => 'text', 'text' => $prompt ) ),
					'response_format' => array( array( 'type' => 'image' ) ),
				);
				$d2 = self::post_gemini( $base . '/interactions', $api_key, $min_body, 180, 33554432 );
				if ( ! is_wp_error( $d2 ) ) {
					$o2 = self::extract_gemini_outputs( $d2 );
					if ( ! empty( $o2['images'] ) ) {
						$data  = $d2;
						$out   = $o2;
						$model = 'gemini-nano-banana-2.1';
					}
				}
			}

			// Fallback 3: Standard :generateContent endpoint with IMAGE modality (for AI Studio & standard keys)
			if ( ( is_wp_error( $data ) || empty( $out['images'] ) ) && 'svg' !== $type ) {
				$gc_candidates = array_values( array_unique( array_filter( array(
					( false !== strpos( $model, 'image' ) ) ? $model : '',
					'gemini-3.1-flash-image',
					'gemini-2.5-flash-image',
					'gemini-2.0-flash-exp-image-generation',
				) ) ) );
				foreach ( $gc_candidates as $gc_mod ) {
					$gc_body = array(
						'contents'         => array(
							array( 'parts' => array( array( 'text' => $prompt ) ) ),
						),
						'generationConfig' => array(
							'responseModalities' => array( 'IMAGE', 'TEXT' ),
						),
					);
					$d3 = self::post_gemini( $base . '/models/' . rawurlencode( $gc_mod ) . ':generateContent', $api_key, $gc_body, 180, 33554432 );
					if ( ! is_wp_error( $d3 ) ) {
						$o3 = self::extract_gemini_outputs( $d3 );
						if ( ! empty( $o3['images'] ) ) {
							$data  = $d3;
							$out   = $o3;
							$model = $gc_mod;
							break;
						}
					}
				}
			}

			if ( is_wp_error( $data ) && empty( $out['images'] ) ) {
				return $data;
			}
			if ( empty( $out['images'] ) ) {
				return new WP_Error( 'media_image', 'Gemini lieferte keine Bilddaten im Response (prüfe Bildmodell / AI Studio API-Key Berechtigung).' );
			}
			$chosen = $out['images'][0];
			if ( 'svg' === $type ) {
				foreach ( $out['images'] as $img ) {
					if ( false !== strpos( $img['mime'], 'svg' ) ) { $chosen = $img; break; }
				}
			}
			$bytes = base64_decode( $chosen['data'], true );
			if ( false === $bytes || '' === $bytes ) {
				return new WP_Error( 'media_image', 'Base64-Dekodierung des Gemini-Bildes fehlgeschlagen.' );
			}
			$mime = $chosen['mime'];
			$ext  = false !== strpos( $mime, 'svg' ) ? 'svg' : ( false !== strpos( $mime, 'jpeg' ) ? 'jpg' : 'png' );
			Affronter_Fortress_Security::audit( 'media', 'generate', 'ok', 'gemini:' . $type . ':' . $model );
			return self::file_result(
				'affronter-' . $type . '-' . gmdate( 'Ymd-His' ) . '.' . $ext,
				$mime,
				$bytes,
				'Gemini ' . $model . ' (' . $opts['aspect_ratio'] . ', ' . $img_size . ') erfolgreich erzeugt.' . ( $out['text'] ? "\n\n" . $out['text'] : '' )
			);
		}

		if ( 'speech' === $type || 'radio' === $type ) {
			if ( 'radio' === $type ) {
				$rmap = self::radio_style_map();
				$rkey = ! empty( $opts['radio_preset'] ) ? $opts['radio_preset'] : 'radio-fm';
				if ( isset( $rmap[ $rkey ] ) ) {
					$opts['style'] = $rmap[ $rkey ];
				}
			}
			$model = $opts['model_override'] ? $opts['model_override'] : ( ! empty( $p['audio_model'] ) ? $p['audio_model'] : 'gemini-3.8-flash-tts' );
			$lines = preg_split( '/\R/', $prompt );
			$speaker_turns = array();
			$speakers_map  = array();
			foreach ( $lines as $line ) {
				if ( preg_match( '/^([A-Za-z0-9ÄÖÜäöüß ._-]{2,28}):\s+(.+)$/', trim( $line ), $m ) ) {
					$spk = trim( $m[1] );
					$txt = trim( $m[2] );
					if ( ! isset( $speakers_map[ $spk ] ) ) {
						$palette = array( 'Kore', 'Puck', 'Fola', 'Aoede', 'Charon', 'Fenrir' );
						$speakers_map[ $spk ] = $palette[ count( $speakers_map ) % count( $palette ) ];
					}
					$speaker_turns[] = array(
						'type'        => 'text',
						'text'        => $txt,
						'annotations' => array(
							array(
								'type'    => 'speech_metadata',
								'speaker' => $spk,
								'style'   => $opts['style'],
							),
						),
					);
				}
			}
			if ( count( $speaker_turns ) >= 2 && count( $speakers_map ) >= 2 && count( $speakers_map ) <= 6 ) {
				$spk_cfg = array();
				foreach ( $speakers_map as $s_name => $s_voice ) {
					$spk_cfg[] = array( 'speaker' => $s_name, 'voice' => $s_voice );
				}
				$body = array(
					'model'             => $model,
					'input'             => array( array( 'type' => 'user_input', 'content' => $speaker_turns ) ),
					'response_format'   => array( 'type' => 'audio' ),
					'generation_config' => array( 'speech_config' => array( 'speakers' => $spk_cfg ) ),
				);
			} else {
				$body = array(
					'model'             => $model,
					'input'             => array(
						array(
							'type'    => 'user_input',
							'content' => array(
								array(
									'type'        => 'text',
									'text'        => $prompt,
									'annotations' => array(
										array( 'type' => 'speech_metadata', 'style' => $opts['style'] ),
									),
								),
							),
						),
					),
					'response_format'   => array( 'type' => 'audio' ),
					'generation_config' => array(
						'speech_config' => array( array( 'voice' => $opts['voice'] ) ),
					),
				);
			}
			$data = self::post_gemini( $base . '/interactions', $api_key, $body, 120, 25165824 );
			if ( is_wp_error( $data ) ) { return $data; }
			$out = self::extract_gemini_outputs( $data );
			if ( empty( $out['audios'] ) ) {
				return new WP_Error( 'media_speech', 'Gemini TTS lieferte keine Audiodaten.' );
			}
			$bytes = base64_decode( $out['audios'][0]['data'], true );
			if ( false === $bytes || '' === $bytes ) { return new WP_Error( 'media_speech', 'Audio-Dekodierung fehlgeschlagen.' ); }
			$mime = $out['audios'][0]['mime'];
			$ext  = false !== strpos( $mime, 'mpeg' ) ? 'mp3' : 'wav';
			Affronter_Fortress_Security::audit( 'media', 'generate', 'ok', 'gemini:speech:' . $model );
			return self::file_result( 'affronter-tts-' . gmdate( 'Ymd-His' ) . '.' . $ext, $mime, $bytes, 'Gemini TTS (' . $model . ', Voice ' . $opts['voice'] . ') bereit.' );
		}

		if ( 'music' === $type ) {
			$model = $opts['model_override'] ? $opts['model_override'] : 'lyria-4';
			if ( ! in_array( $model, array( 'lyria-4', 'lyria-3.5', 'lyria-3-clip-preview' ), true ) ) {
				$model = 'lyria-4';
			}
			$body = array(
				'model' => $model,
				'input' => $prompt,
			);
			$data = self::post_gemini( $base . '/interactions', $api_key, $body, 180, 41943040 );
			if ( is_wp_error( $data ) ) { return $data; }
			$out = self::extract_gemini_outputs( $data );
			if ( empty( $out['audios'] ) ) {
				return new WP_Error( 'media_music', 'Lyria lieferte keine Audiodaten.' );
			}
			$bytes = base64_decode( $out['audios'][0]['data'], true );
			if ( false === $bytes || '' === $bytes ) { return new WP_Error( 'media_music', 'Musik-Dekodierung fehlgeschlagen.' ); }
			$mime = $out['audios'][0]['mime'];
			$ext  = false !== strpos( $mime, 'wav' ) ? 'wav' : 'mp3';
			Affronter_Fortress_Security::audit( 'media', 'generate', 'ok', 'gemini:music:' . $model );
			return self::file_result(
				'affronter-music-' . gmdate( 'Ymd-His' ) . '.' . $ext,
				$mime,
				$bytes,
				'Gemini ' . $model . ' Song bereit!' . ( $out['text'] ? "\n\n### Song-Plan & Lyrics\n" . $out['text'] : '' )
			);
		}

		if ( 'video' === $type ) {
			$model = $opts['model_override'] ? $opts['model_override'] : ( ! empty( $p['video_model'] ) ? $p['video_model'] : 'gemini-omni-1.2-flash' );
			$ar    = in_array( $opts['aspect_ratio'], array( '16:9', '9:16' ), true ) ? $opts['aspect_ratio'] : '16:9';
			$res   = strtolower( $opts['image_size'] );
			if ( ! in_array( $res, array( '360p', '720p', '1080p', '4k' ), true ) ) { $res = '720p'; }
			$body  = array(
				'model'           => $model,
				'input'           => $prompt,
				'response_format' => array(
					'type'         => 'video',
					'aspect_ratio' => $ar,
					'resolution'   => $res,
				),
			);
			$data = self::post_gemini( $base . '/interactions', $api_key, $body, 180, 52428800 );
			if ( is_wp_error( $data ) ) { return $data; }
			$status = isset( $data['status'] ) ? sanitize_key( (string) $data['status'] ) : '';
			$out    = self::extract_gemini_outputs( $data );
			if ( ! empty( $out['videos'] ) ) {
				$bytes = base64_decode( $out['videos'][0]['data'], true );
				if ( false !== $bytes && '' !== $bytes ) {
					Affronter_Fortress_Security::audit( 'media', 'video_done', 'ok', 'gemini:' . $model );
					return self::file_result( 'affronter-video-' . gmdate( 'Ymd-His' ) . '.mp4', $out['videos'][0]['mime'], $bytes, 'Gemini ' . $model . ' Video (' . $ar . ', ' . $res . ') bereit.' );
				}
			}
			if ( ! empty( $data['id'] ) && in_array( $status, array( 'in_progress', 'queued' ), true ) ) {
				Affronter_Fortress_Security::audit( 'media', 'video_start', 'ok', 'gemini:' . $model );
				return array( 'job' => true, 'job_id' => sanitize_text_field( (string) $data['id'] ), 'status' => $status, 'note' => 'Gemini Video-Job läuft im Hintergrund …' );
			}
			return new WP_Error( 'media_video', 'Gemini lieferte weder Video noch Job-ID.' );
		}

		if ( 'deep-research' === $type ) {
			$agent = in_array( $opts['model_override'], array( 'deep-research-preview-04-2026', 'deep-research-max-preview-04-2026' ), true )
				? $opts['model_override']
				: 'deep-research-preview-04-2026';
			$body = array(
				'agent'      => $agent,
				'input'      => $prompt,
				'background' => true,
			);
			$data = self::post_gemini( $base . '/interactions', $api_key, $body, 60, 4194304 );
			if ( is_wp_error( $data ) ) { return $data; }
			$id = isset( $data['id'] ) ? sanitize_text_field( (string) $data['id'] ) : '';
			if ( ! $id ) { return new WP_Error( 'research_job', 'Deep Research lieferte keine Interaction-ID.' ); }
			Affronter_Fortress_Security::audit( 'media', 'research_start', 'ok', $agent );
			return array( 'job' => true, 'job_id' => $id, 'status' => isset( $data['status'] ) ? sanitize_key( $data['status'] ) : 'in_progress', 'note' => 'Deep Research Agent (' . $agent . ') gestartet — Ergebnis wird automatisch gepollt.' );
		}

		if ( 'decision' === $type ) {
			$model = in_array( $opts['model_override'], array( 'gemini-decision-2', 'gemini-decision-1' ), true )
				? $opts['model_override']
				: 'gemini-decision-2';
			$lines = array_values( array_filter( array_map( 'trim', preg_split( '/\R/', $prompt ) ) ) );
			$text_in = $prompt;
			$questions = array(
				'policy_compliant' => array( 'type' => 'noul', 'instructions' => 'Ist der Text sachlich, professionell und frei von offensichtlichen Sicherheits- oder Policy-Verstößen?' ),
				'ready_to_publish' => array( 'type' => 'noul', 'instructions' => 'Ist der Inhalt strukturell vollständig für eine Web-Veröffentlichung?' ),
			);
			if ( count( $lines ) >= 2 && 0 === stripos( $lines[0], 'Frage:' ) ) {
				$q_txt   = trim( substr( $lines[0], 6 ) );
				$text_in = implode( "\n", array_slice( $lines, 1 ) );
				$questions = array(
					'custom_check' => array( 'type' => 'noul', 'instructions' => $q_txt ),
				);
			}
			$body = array(
				'model'     => $model,
				'input'     => $text_in,
				'questions' => $questions,
			);
			$data = self::post_gemini( $base . '/decisions', $api_key, $body, 45, 1048576 );
			if ( is_wp_error( $data ) ) { return $data; }
			Affronter_Fortress_Security::audit( 'media', 'decision', 'ok', $model );
			$pretty = wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
			return self::file_result( 'affronter-decision-' . gmdate( 'Ymd-His' ) . '.json', 'application/json', $pretty, 'Gemini Decisions API (' . $model . ') ausgewertet (0 Output-Tokens):\n' . $pretty );
		}

		if ( 'embedding' === $type ) {
			$model = in_array( $opts['model_override'], array( 'gemini-embedding-2', 'gemini-embedding-001' ), true )
				? $opts['model_override']
				: 'gemini-embedding-2';
			$body = array(
				'model'   => 'models/' . $model,
				'content' => array( 'parts' => array( array( 'text' => $prompt ) ) ),
			);
			$data = self::post_gemini( $base . '/models/' . rawurlencode( $model ) . ':embedContent', $api_key, $body, 45, 4194304 );
			if ( is_wp_error( $data ) ) { return $data; }
			$vals = isset( $data['embedding']['values'] ) && is_array( $data['embedding']['values'] ) ? $data['embedding']['values'] : array();
			$dims = count( $vals );
			Affronter_Fortress_Security::audit( 'media', 'embedding', 'ok', $model . ':' . $dims );
			$pretty = wp_json_encode( array( 'model' => $model, 'dimensions' => $dims, 'sample' => array_slice( $vals, 0, 12 ), 'embedding' => $vals ), JSON_PRETTY_PRINT );
			return self::file_result( 'affronter-embedding-' . gmdate( 'Ymd-His' ) . '.json', 'application/json', $pretty, 'Embedding (' . $model . ') mit ' . $dims . ' Dimensionen erzeugt.' );
		}

		return new WP_Error( 'media_type', 'Unbekannter Gemini-Medientyp: ' . $type );
	}

	public static function poll_video( $profile_id, $job_id ) {
		if ( ! Affronter_Fortress_Modules::extension_enabled( 'media-studio' ) ) {
			return new WP_Error( 'extension_disabled', 'Extension Media Studio ist deaktiviert.' );
		}
		$job_id = sanitize_text_field( $job_id );
		if ( ! preg_match( '/^[A-Za-z0-9_.\-]{8,160}$/', $job_id ) ) {
			return new WP_Error( 'video_job', 'Ungültige Job-ID.' );
		}
		$p = Affronter_Fortress_AI::connection_profile( $profile_id );
		if ( is_wp_error( $p ) ) { return $p; }

		if ( 'gemini' === $p['provider'] ) {
			$url = self::gemini_v1beta_base( $p['endpoint'] ) . '/interactions/' . rawurlencode( $job_id );
			$checked = Affronter_Fortress_Security::safe_endpoint( $url, 'gemini' );
			if ( is_wp_error( $checked ) ) { return $checked; }
			$r = wp_safe_remote_get( $checked, array( 'timeout' => 30, 'redirection' => 0, 'headers' => array( 'x-goog-api-key' => $p['api_key'] ), 'limit_response_size' => 52428800 ) );
			if ( is_wp_error( $r ) ) { return $r; }
			$code = wp_remote_retrieve_response_code( $r );
			$data = json_decode( wp_remote_retrieve_body( $r ), true );
			if ( $code < 200 || $code >= 300 ) {
				$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : 'HTTP ' . $code;
				return new WP_Error( 'job_http', substr( Affronter_Fortress_Security::redact( $msg ), 0, 500 ) );
			}
			$status = isset( $data['status'] ) ? sanitize_key( (string) $data['status'] ) : 'unknown';
			if ( 'completed' === $status ) {
				$out = self::extract_gemini_outputs( $data );
				if ( ! empty( $out['videos'] ) ) {
					$bytes = base64_decode( $out['videos'][0]['data'], true );
					Affronter_Fortress_Security::audit( 'media', 'video_done', 'ok', $job_id );
					return array_merge( array( 'status' => 'done' ), self::file_result( 'affronter-gemini-video-' . gmdate( 'Ymd-His' ) . '.mp4', $out['videos'][0]['mime'], $bytes, 'Gemini Video bereit.' ) );
				}
				if ( '' !== $out['text'] ) {
					Affronter_Fortress_Security::audit( 'media', 'research_done', 'ok', $job_id );
					return array_merge( array( 'status' => 'done' ), self::file_result( 'affronter-deep-research-' . gmdate( 'Ymd-His' ) . '.md', 'text/markdown', $out['text'], 'Gemini Deep Research Bericht abgeschlossen.' ) );
				}
				return array( 'status' => 'failed', 'message' => 'Abgeschlossen ohne Medienausgabe.' );
			}
			if ( in_array( $status, array( 'failed', 'cancelled' ), true ) ) {
				$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : 'Job fehlgeschlagen (' . $status . ').';
				return array( 'status' => 'failed', 'message' => substr( Affronter_Fortress_Security::redact( $msg ), 0, 500 ) );
			}
			return array( 'status' => $status, 'job_id' => $job_id );
		}

		if ( 'grok' !== $p['provider'] ) {
			return new WP_Error( 'media_provider', 'Job-Status benötigt das ursprüngliche Gemini- oder xAI-Profil.' );
		}
		$url     = untrailingslashit( $p['endpoint'] ) . '/videos/' . rawurlencode( $job_id );
		$checked = Affronter_Fortress_Security::safe_endpoint( $url, 'grok' );
		if ( is_wp_error( $checked ) ) { return $checked; }
		$r = wp_safe_remote_get( $checked, array( 'timeout' => 20, 'redirection' => 0, 'headers' => array( 'Authorization' => 'Bearer ' . $p['api_key'] ), 'limit_response_size' => 1048576 ) );
		if ( is_wp_error( $r ) ) { return $r; }
		$code   = wp_remote_retrieve_response_code( $r );
		$data   = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( $code < 200 || $code >= 300 ) {
			$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : 'HTTP ' . $code;
			return new WP_Error( 'video_http', substr( Affronter_Fortress_Security::redact( $msg ), 0, 500 ) );
		}
		$status = isset( $data['status'] ) ? sanitize_key( $data['status'] ) : 'unknown';
		if ( 'done' === $status ) {
			$asset = isset( $data['video']['url'] ) ? self::safe_asset_url( $data['video']['url'] ) : new WP_Error( 'video_url', 'Provider lieferte keine Video-URL.' );
			if ( is_wp_error( $asset ) ) { return $asset; }
			Affronter_Fortress_Security::audit( 'media', 'video_done', 'ok', $job_id );
			return array( 'status' => 'done', 'filename' => 'affronter-video-' . gmdate( 'Ymd-His' ) . '.mp4', 'mime' => 'video/mp4', 'url' => $asset, 'note' => 'xAI-Video bereit.' );
		}
		if ( 'failed' === $status ) {
			$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : 'Video-Erzeugung fehlgeschlagen.';
			return array( 'status' => 'failed', 'message' => substr( Affronter_Fortress_Security::redact( $msg ), 0, 500 ) );
		}
		return array( 'status' => $status, 'job_id' => $job_id );
	}

	public static function save_to_wp_media( $filename, $mime, $base64 ) {
		$mime = strtolower( sanitize_text_field( (string) $mime ) );
		$allowed = array(
			'image/png'  => 'png',
			'image/jpeg' => 'jpg',
			'image/webp' => 'webp',
			'audio/wav'  => 'wav',
			'audio/mpeg' => 'mp3',
			'video/mp4'  => 'mp4',
		);
		if ( ! isset( $allowed[ $mime ] ) ) {
			return new WP_Error( 'media_wp_mime', 'Dieser Dateityp (' . $mime . ') kann aus Sicherheitsgründen nicht in die WordPress-Mediathek importiert werden (Download lokal nutzen).' );
		}
		$bytes = base64_decode( (string) $base64, true );
		if ( false === $bytes || '' === $bytes || strlen( $bytes ) > 16777216 ) {
			return new WP_Error( 'media_wp_bytes', 'Mediendaten ungültig oder größer als 16 MB.' );
		}
		$clean_name = sanitize_file_name( (string) $filename );
		if ( '' === $clean_name ) { $clean_name = 'affronter-media-' . gmdate( 'Ymd-His' ) . '.' . $allowed[ $mime ]; }
		if ( ! preg_match( '/\.(png|jpe?g|webp|wav|mp3|mp4)$/i', $clean_name ) ) {
			$clean_name .= '.' . $allowed[ $mime ];
		}
		$upload = wp_upload_bits( $clean_name, null, $bytes );
		if ( ! empty( $upload['error'] ) ) {
			return new WP_Error( 'media_wp_upload', sanitize_text_field( $upload['error'] ) );
		}
		$attachment = array(
			'post_mime_type' => $mime,
			'post_title'     => preg_replace( '/\.[^.]+$/', '', basename( $upload['file'] ) ),
			'post_content'   => 'Generated via Affronter Fortress Media Studio',
			'post_status'    => 'inherit',
		);
		$att_id = wp_insert_attachment( $attachment, $upload['file'] );
		if ( is_wp_error( $att_id ) || ! $att_id ) {
			return new WP_Error( 'media_wp_insert', 'Mediathek-Eintrag konnte nicht angelegt werden.' );
		}
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		$meta = @wp_generate_attachment_metadata( $att_id, $upload['file'] );
		if ( is_array( $meta ) ) { wp_update_attachment_metadata( $att_id, $meta ); }
		Affronter_Fortress_Security::audit( 'media', 'wp_save', 'ok', 'att=' . $att_id . ':' . $mime );
		return array( 'id' => (int) $att_id, 'url' => wp_get_attachment_url( $att_id ) );
	}

	public static function radio_style_map() {
		return array(
			'radio-fm'     => 'charismatic warm FM morning radio host voice, lively broadcast presence, crisp studio EQ pacing',
			'radio-news'   => 'authoritative breaking news radio anchor voice, clear precise articulation, measured broadcast cadence',
			'radio-mars'   => 'atmospheric late-night Mars Sol 104.8 Orbital Radio DJ voice, deep warm futuristic analog broadcast',
			'radio-jingle' => 'energetic high-impact radio commercial spot voiceover, upbeat and memorable',
		);
	}

	public static function build_transcribe_payload( $clean_mime, $audio_base64 ) {
		return array(
			'model'             => 'gemini-transcribe-1',
			'input'             => array(
				array(
					'type'      => 'audio',
					'mime_type' => $clean_mime,
					'data'      => $audio_base64,
				),
			),
			'generation_config' => array(
				'transcription_config' => array(
					'mode' => 'smart',
				),
			),
		);
	}

	public static function transcribe_audio( $profile_id, $audio_base64, $mime_type = 'audio/webm', $file_path = '' ) {
		if ( ! Affronter_Fortress_Modules::extension_enabled( 'media-studio' ) ) {
			return new WP_Error( 'extension_disabled', 'Extension Media Studio ist deaktiviert.' );
		}

		$raw_mime   = strtolower( trim( (string) $mime_type ) );
		$clean_mime = trim( explode( ';', $raw_mime )[0] );
		$allowed    = array( 'audio/webm', 'audio/ogg', 'audio/wav', 'audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/aac', 'audio/flac', 'audio/x-m4a' );
		if ( ! in_array( $clean_mime, $allowed, true ) ) {
			return new WP_Error( 'audio_mime', 'Nicht unterstütztes Mikrofon-Audioformat: ' . $clean_mime );
		}
		if ( 'audio/x-m4a' === $clean_mime ) {
			$clean_mime = 'audio/mp4';
		}

		$bytes = '';
		if ( $file_path && is_file( $file_path ) && is_readable( $file_path ) ) {
			$sz = filesize( $file_path );
			if ( false === $sz || $sz <= 0 || $sz > 18874368 ) {
				return new WP_Error( 'audio_size', 'Audiodatei leer oder größer als 18 MB.' );
			}
			$bytes = file_get_contents( $file_path );
		} else {
			$b64   = preg_replace( '#^data:[^;]+;base64,#i', '', (string) $audio_base64 );
			$bytes = base64_decode( $b64, true );
			if ( false === $bytes || '' === $bytes || strlen( $bytes ) > 18874368 ) {
				return new WP_Error( 'audio_bytes', 'Audiomitschnitt ungültig oder größer als 18 MB.' );
			}
		}

		$p = Affronter_Fortress_AI::connection_profile( $profile_id );
		if ( is_wp_error( $p ) ) {
			return $p;
		}
		if ( 'gemini' !== $p['provider'] ) {
			return new WP_Error( 'transcribe_provider', 'Mikrofon-Transkription (gemini-transcribe-1) benötigt ein aktives Google Gemini Profil.' );
		}

		$base    = self::gemini_v1beta_base( $p['endpoint'] );
		$payload = self::build_transcribe_payload( $clean_mime, base64_encode( $bytes ) );
		$data    = self::post_gemini( $base . '/interactions', $p['api_key'], $payload, 120, 12582912 );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$out  = self::extract_gemini_outputs( $data );
		$text = trim( (string) $out['text'] );
		if ( '' === $text ) {
			return new WP_Error( 'transcribe_empty', 'Keine Sprache erkannt — bitte deutlicher oder länger sprechen.' );
		}
		Affronter_Fortress_Security::audit( 'media', 'transcribe', 'ok', $clean_mime . ':' . strlen( $bytes ) . 'B' );
		return array(
			'text'  => $text,
			'model' => 'gemini-transcribe-1',
			'mime'  => $clean_mime,
			'bytes' => strlen( $bytes ),
		);
	}

	public static function generate_radio_spot( $profile_id, $topic, $opts = array() ) {
		$topic = trim( wp_strip_all_tags( (string) $topic ) );
		if ( '' === $topic ) {
			return new WP_Error( 'radio_topic', 'Radio-Thema fehlt.' );
		}
		$script_res = Affronter_Fortress_AI::generate_with_profile(
			$profile_id,
			array(
				array(
					'role'    => 'system',
					'content' => 'Schreibe ein prägnantes, sendefertiges Radio-Voice-Skript (25-40 Sekunden Sprechzeit, ca. 60-90 Wörter) passend zum Thema. Gib NUR den reinen Sprechtext ohne Regieanweisungen oder Sternchen aus.',
				),
				array(
					'role'    => 'user',
					'content' => $topic,
				),
			),
			array()
		);
		$spoken = is_wp_error( $script_res ) ? $topic : trim( wp_strip_all_tags( (string) $script_res['content'] ) );
		if ( '' === $spoken ) {
			$spoken = $topic;
		}
		$media = self::generate( $profile_id, 'radio', $spoken, $opts );
		if ( is_wp_error( $media ) ) {
			return $media;
		}
		$media['script'] = $spoken;
		return $media;
	}
}
