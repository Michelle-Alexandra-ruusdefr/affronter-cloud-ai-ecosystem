<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Affronter_Fortress_I18n {

	/**
	 * Normalize language aliases to canonical 20-language slugs.
	 *
	 * @param string $lang Raw language code.
	 * @return string
	 */
	public static function normalize_lang( $lang ) {
		$lang = strtolower( trim( (string) $lang ) );
		$lang = str_replace( '_', '-', $lang );
		$aliases = [
			'zh'    => 'zh-tw',
			'zh-hk' => 'zh-tw',
			'ua'    => 'uk',
			'jp'    => 'ja',
			'dk'    => 'da',
			'ie'    => 'ga',
			'gr'    => 'el',
			'se'    => 'sv',
			'cz'    => 'cs',
			'nb'    => 'no',
			'nn'    => 'no',
		];
		if ( isset( $aliases[ $lang ] ) ) {
			$lang = $aliases[ $lang ];
		}
		$all = self::supported_languages();
		return isset( $all[ $lang ] ) ? $lang : 'de';
	}

	/**
	 * Global Affronter 20-Language Standard.
	 *
	 * @return array<string,string>
	 */
	public static function supported_languages() {
		return [
			'de'    => '🇩🇪 Deutsch (DE)',
			'en'    => '🇬🇧 English (EN)',
			'ru'    => '🇷🇺 Русский (RU)',
			'pt'    => '🇵🇹 Português (PT)',
			'uk'    => '🇺🇦 Українська (UA)',
			'id'    => '🇮🇩 Bahasa Indonesia (ID)',
			'da'    => '🇩🇰 Dansk (DK)',
			'fi'    => '🇫🇮 Suomi (FI)',
			'ga'    => '🇮🇪 Gaeilge (IE)',
			'es'    => '🇪🇸 Español (ES)',
			'it'    => '🇮🇹 Italiano (IT)',
			'ja'    => '🇯🇵 日本語 (JP)',
			'zh-tw' => '🇹🇼 繁體中文 (ZH-TW)',
			'lt'    => '🇱🇹 Lietuvių (LT)',
			'el'    => '🇬🇷 Ελληνικά (GR)',
			'no'    => '🇳🇴 Norsk (NO)',
			'sv'    => '🇸🇪 Svenska (SV)',
			'is'    => '🇮🇸 Íslenska (IS)',
			'cs'    => '🇨🇿 Čeština (CS)',
			'fr'    => '🇫🇷 Français (FR)',
		];
	}

	/**
	 * Current UI language for active admin user.
	 *
	 * @return string
	 */
	public static function current_lang() {
		$uid  = function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0;
		$lang = $uid ? get_user_meta( $uid, 'aff_fortress_lang', true ) : '';
		if ( ! $lang && function_exists( 'get_option' ) ) {
			$lang = get_option( 'aff_fortress_default_lang', 'de' );
		}
		return self::normalize_lang( $lang ?: 'de' );
	}

	/**
	 * Persist language switch for current admin user.
	 *
	 * @param string $raw Raw language code.
	 * @return string Normalized language code.
	 */
	public static function set_lang( $raw ) {
		$lang = self::normalize_lang( $raw );
		$uid  = function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0;
		if ( $uid ) {
			update_user_meta( $uid, 'aff_fortress_lang', $lang );
		}
		update_option( 'aff_fortress_default_lang', $lang );
		return $lang;
	}

	/**
	 * UI translation table across 20 languages.
	 *
	 * @param string|null $lang Optional language code.
	 * @return array<string,string>
	 */
	public static function strings( $lang = null ) {
		$lang = self::normalize_lang( $lang ?: self::current_lang() );
		$dict = [
			'de' => [
				'lang_label'      => 'Sprache',
				'tab_ai'          => 'AI-Team Chat & Studio',
				'tab_media'       => 'Media Studio (Bild · Video · Musik · Radio)',
				'chat_mode_chat'  => '💬 Text-Chat',
				'chat_mode_image' => '🖼️ Bild im Chat',
				'chat_mode_video' => '🎬 Video im Chat',
				'chat_mode_music' => '🎵 Musik im Chat',
				'chat_mode_radio' => '📻 Radio-Voice im Chat',
				'mic_record'      => '🎙️ Aufnahme',
				'mic_stop'        => '⏹ Stopp',
				'mic_to_text'     => '🎙️→📝 Diktat',
				'mic_to_image'    => '🎙️→🖼️ Bild',
				'mic_to_video'    => '🎙️→🎬 Video',
				'mic_to_radio'    => '🎙️→📻 Radio',
				'mic_to_music'    => '🎙️→🎵 Musik',
				'radio_preset'    => 'Radio-Stil',
			],
			'en' => [
				'lang_label'      => 'Language',
				'tab_ai'          => 'AI-Team Chat & Studio',
				'tab_media'       => 'Media Studio (Image · Video · Music · Radio)',
				'chat_mode_chat'  => '💬 Text Chat',
				'chat_mode_image' => '🖼️ Image in Chat',
				'chat_mode_video' => '🎬 Video in Chat',
				'chat_mode_music' => '🎵 Music in Chat',
				'chat_mode_radio' => '📻 Radio-Voice in Chat',
				'mic_record'      => '🎙️ Record',
				'mic_stop'        => '⏹ Stop',
				'mic_to_text'     => '🎙️→📝 Dictate',
				'mic_to_image'    => '🎙️→🖼️ Image',
				'mic_to_video'    => '🎙️→🎬 Video',
				'mic_to_radio'    => '🎙️→📻 Radio',
				'mic_to_music'    => '🎙️→🎵 Music',
				'radio_preset'    => 'Radio Style',
			],
			'ru' => [
				'lang_label'      => 'Язык',
				'tab_ai'          => 'AI-Команда Чат и Студия',
				'tab_media'       => 'Медиа-Студия (Фото · Видео · Музыка · Радио)',
				'chat_mode_chat'  => '💬 Текст-чат',
				'chat_mode_image' => '🖼️ Изображение',
				'chat_mode_video' => '🎬 Видео',
				'chat_mode_music' => '🎵 Музыка',
				'chat_mode_radio' => '📻 Радио-голос',
				'mic_record'      => '🎙️ Запись',
				'mic_stop'        => '⏹ Стоп',
				'mic_to_text'     => '🎙️→📝 Текст',
				'mic_to_image'    => '🎙️→🖼️ Фото',
				'mic_to_video'    => '🎙️→🎬 Видео',
				'mic_to_radio'    => '🎙️→📻 Радио',
				'mic_to_music'    => '🎙️→🎵 Музыка',
				'radio_preset'    => 'Стиль радио',
			],
			'pt' => [ 'lang_label' => 'Idioma', 'tab_ai' => 'Chat IA & Estúdio', 'tab_media' => 'Media Studio (Imagem · Vídeo · Música · Rádio)', 'chat_mode_chat' => '💬 Chat', 'chat_mode_image' => '🖼️ Imagem', 'chat_mode_video' => '🎬 Vídeo', 'chat_mode_music' => '🎵 Música', 'chat_mode_radio' => '📻 Rádio-Voz', 'mic_record' => '🎙️ Gravar', 'mic_stop' => '⏹ Parar', 'mic_to_text' => '🎙️→📝 Texto', 'mic_to_image' => '🎙️→🖼️ Imagem', 'mic_to_video' => '🎙️→🎬 Vídeo', 'mic_to_radio' => '🎙️→📻 Rádio', 'mic_to_music' => '🎙️→🎵 Música', 'radio_preset' => 'Estilo Rádio' ],
			'uk' => [ 'lang_label' => 'Мова', 'tab_ai' => 'AI-Команда Чат', 'tab_media' => 'Медіа-Студія (Фото · Відео · Музика · Радіо)', 'chat_mode_chat' => '💬 Чат', 'chat_mode_image' => '🖼️ Зображення', 'chat_mode_video' => '🎬 Відео', 'chat_mode_music' => '🎵 Музика', 'chat_mode_radio' => '📻 Радіо-голос', 'mic_record' => '🎙️ Запис', 'mic_stop' => '⏹ Стоп', 'mic_to_text' => '🎙️→📝 Текст', 'mic_to_image' => '🎙️→🖼️ Фото', 'mic_to_video' => '🎙️→🎬 Відео', 'mic_to_radio' => '🎙️→📻 Радіо', 'mic_to_music' => '🎙️→🎵 Музика', 'radio_preset' => 'Стиль радіо' ],
			'id' => [ 'lang_label' => 'Bahasa', 'tab_ai' => 'Obrolan AI', 'tab_media' => 'Studio Media (Gambar · Video · Musik · Radio)', 'chat_mode_chat' => '💬 Obrolan', 'chat_mode_image' => '🖼️ Gambar', 'chat_mode_video' => '🎬 Video', 'chat_mode_music' => '🎵 Musik', 'chat_mode_radio' => '📻 Suara Radio', 'mic_record' => '🎙️ Rekam', 'mic_stop' => '⏹ Stop', 'mic_to_text' => '🎙️→📝 Teks', 'mic_to_image' => '🎙️→🖼️ Gambar', 'mic_to_video' => '🎙️→🎬 Video', 'mic_to_radio' => '🎙️→📻 Radio', 'mic_to_music' => '🎙️→🎵 Musik', 'radio_preset' => 'Gaya Radio' ],
			'da' => [ 'lang_label' => 'Sprog', 'tab_ai' => 'AI-Team Chat', 'tab_media' => 'Mediestudie (Billede · Video · Musik · Radio)', 'chat_mode_chat' => '💬 Chat', 'chat_mode_image' => '🖼️ Billede', 'chat_mode_video' => '🎬 Video', 'chat_mode_music' => '🎵 Musik', 'chat_mode_radio' => '📻 Radiostemme', 'mic_record' => '🎙️ Optag', 'mic_stop' => '⏹ Stop', 'mic_to_text' => '🎙️→📝 Tekst', 'mic_to_image' => '🎙️→🖼️ Billede', 'mic_to_video' => '🎙️→🎬 Video', 'mic_to_radio' => '🎙️→📻 Radio', 'mic_to_music' => '🎙️→🎵 Musik', 'radio_preset' => 'Radiostil' ],
			'fi' => [ 'lang_label' => 'Kieli', 'tab_ai' => 'AI-Tiimi Chat', 'tab_media' => 'Mediastudio (Kuva · Video · Musiikki · Radio)', 'chat_mode_chat' => '💬 Chat', 'chat_mode_image' => '🖼️ Kuva', 'chat_mode_video' => '🎬 Video', 'chat_mode_music' => '🎵 Musiikki', 'chat_mode_radio' => '📻 Radioääni', 'mic_record' => '🎙️ Tallenna', 'mic_stop' => '⏹ Seis', 'mic_to_text' => '🎙️→📝 Teksti', 'mic_to_image' => '🎙️→🖼️ Kuva', 'mic_to_video' => '🎙️→🎬 Video', 'mic_to_radio' => '🎙️→📻 Radio', 'mic_to_music' => '🎙️→🎵 Musiikki', 'radio_preset' => 'Radiotyyli' ],
			'ga' => [ 'lang_label' => 'Teanga', 'tab_ai' => 'Comhrá AI', 'tab_media' => 'Stiúideo Meán (Íomhá · Físeán · Ceol · Raidió)', 'chat_mode_chat' => '💬 Comhrá', 'chat_mode_image' => '🖼️ Íomhá', 'chat_mode_video' => '🎬 Físeán', 'chat_mode_music' => '🎵 Ceol', 'chat_mode_radio' => '📻 Guth Raidió', 'mic_record' => '🎙️ Taifead', 'mic_stop' => '⏹ Stad', 'mic_to_text' => '🎙️→📝 Téacs', 'mic_to_image' => '🎙️→🖼️ Íomhá', 'mic_to_video' => '🎙️→🎬 Físeán', 'mic_to_radio' => '🎙️→📻 Raidió', 'mic_to_music' => '🎙️→🎵 Ceol', 'radio_preset' => 'Stíl Raidió' ],
			'es' => [ 'lang_label' => 'Idioma', 'tab_ai' => 'Chat Equipo IA', 'tab_media' => 'Estudio Media (Imagen · Vídeo · Música · Radio)', 'chat_mode_chat' => '💬 Chat', 'chat_mode_image' => '🖼️ Imagen', 'chat_mode_video' => '🎬 Vídeo', 'chat_mode_music' => '🎵 Música', 'chat_mode_radio' => '📻 Voz Radio', 'mic_record' => '🎙️ Grabar', 'mic_stop' => '⏹ Parar', 'mic_to_text' => '🎙️→📝 Texto', 'mic_to_image' => '🎙️→🖼️ Imagen', 'mic_to_video' => '🎙️→🎬 Vídeo', 'mic_to_radio' => '🎙️→📻 Radio', 'mic_to_music' => '🎙️→🎵 Música', 'radio_preset' => 'Estilo Radio' ],
			'it' => [ 'lang_label' => 'Lingua', 'tab_ai' => 'Chat Team AI', 'tab_media' => 'Media Studio (Immagine · Video · Musica · Radio)', 'chat_mode_chat' => '💬 Chat', 'chat_mode_image' => '🖼️ Immagine', 'chat_mode_video' => '🎬 Video', 'chat_mode_music' => '🎵 Musica', 'chat_mode_radio' => '📻 Voce Radio', 'mic_record' => '🎙️ Registra', 'mic_stop' => '⏹ Stop', 'mic_to_text' => '🎙️→📝 Testo', 'mic_to_image' => '🎙️→🖼️ Immagine', 'mic_to_video' => '🎙️→🎬 Video', 'mic_to_radio' => '🎙️→📻 Radio', 'mic_to_music' => '🎙️→🎵 Musica', 'radio_preset' => 'Stile Radio' ],
			'ja' => [ 'lang_label' => '言語', 'tab_ai' => 'AIチームチャット', 'tab_media' => 'メディアスタジオ（画像・動画・音楽・ラジオ）', 'chat_mode_chat' => '💬 チャット', 'chat_mode_image' => '🖼️ 画像生成', 'chat_mode_video' => '🎬 動画生成', 'chat_mode_music' => '🎵 音楽生成', 'chat_mode_radio' => '📻 ラジオ音声', 'mic_record' => '🎙️ 録音', 'mic_stop' => '⏹ 停止', 'mic_to_text' => '🎙️→📝 文字起こし', 'mic_to_image' => '🎙️→🖼️ 画像', 'mic_to_video' => '🎙️→🎬 動画', 'mic_to_radio' => '🎙️→📻 ラジオ', 'mic_to_music' => '🎙️→🎵 音楽', 'radio_preset' => 'ラジオスタイル' ],
			'zh-tw' => [ 'lang_label' => '語言', 'tab_ai' => 'AI 團隊聊天', 'tab_media' => '媒體工作室（圖像·影片·音樂·廣播）', 'chat_mode_chat' => '💬 文字聊天', 'chat_mode_image' => '🖼️ 聊天生圖', 'chat_mode_video' => '🎬 聊天生影', 'chat_mode_music' => '🎵 聊天生樂', 'chat_mode_radio' => '📻 廣播語音', 'mic_record' => '🎙️ 錄音', 'mic_stop' => '⏹ 停止', 'mic_to_text' => '🎙️→📝 聽寫', 'mic_to_image' => '🎙️→🖼️ 圖像', 'mic_to_video' => '🎙️→🎬 影片', 'mic_to_radio' => '🎙️→📻 廣播', 'mic_to_music' => '🎙️→🎵 音樂', 'radio_preset' => '廣播風格' ],
			'lt' => [ 'lang_label' => 'Kalba', 'tab_ai' => 'AI Komandos Pokalbis', 'tab_media' => 'Medijos Studija (Vaizdas · Video · Muzika · Radijas)', 'chat_mode_chat' => '💬 Pokalbis', 'chat_mode_image' => '🖼️ Vaizdas', 'chat_mode_video' => '🎬 Video', 'chat_mode_music' => '🎵 Muzika', 'chat_mode_radio' => '📻 Radijo balsas', 'mic_record' => '🎙️ Įrašyti', 'mic_stop' => '⏹ Stabdyti', 'mic_to_text' => '🎙️→📝 Tekstas', 'mic_to_image' => '🎙️→🖼️ Vaizdas', 'mic_to_video' => '🎙️→🎬 Video', 'mic_to_radio' => '🎙️→📻 Radijas', 'mic_to_music' => '🎙️→🎵 Muzika', 'radio_preset' => 'Radijo stilius' ],
			'el' => [ 'lang_label' => 'Γλώσσα', 'tab_ai' => 'Συνομιλία AI', 'tab_media' => 'Στούντιο Πολυμέσων (Εικόνα · Βίντεο · Μουσική · Ραδιόφωνο)', 'chat_mode_chat' => '💬 Κείμενο', 'chat_mode_image' => '🖼️ Εικόνα', 'chat_mode_video' => '🎬 Βίντεο', 'chat_mode_music' => '🎵 Μουσική', 'chat_mode_radio' => '📻 Ραδιοφωνική φωνή', 'mic_record' => '🎙️ Εγγραφή', 'mic_stop' => '⏹ Στοπ', 'mic_to_text' => '🎙️→📝 Κείμενο', 'mic_to_image' => '🎙️→🖼️ Εικόνα', 'mic_to_video' => '🎙️→🎬 Βίντεο', 'mic_to_radio' => '🎙️→📻 Ραδιόφωνο', 'mic_to_music' => '🎙️→🎵 Μουσική', 'radio_preset' => 'Στυλ Ραδιοφώνου' ],
			'no' => [ 'lang_label' => 'Språk', 'tab_ai' => 'AI-Team Chat', 'tab_media' => 'Mediestudio (Bilde · Video · Musikk · Radio)', 'chat_mode_chat' => '💬 Chat', 'chat_mode_image' => '🖼️ Bilde', 'chat_mode_video' => '🎬 Video', 'chat_mode_music' => '🎵 Musikk', 'chat_mode_radio' => '📻 Radiostemme', 'mic_record' => '🎙️ Ta opp', 'mic_stop' => '⏹ Stopp', 'mic_to_text' => '🎙️→📝 Tekst', 'mic_to_image' => '🎙️→🖼️ Bilde', 'mic_to_video' => '🎙️→🎬 Video', 'mic_to_radio' => '🎙️→📻 Radio', 'mic_to_music' => '🎙️→🎵 Musikk', 'radio_preset' => 'Radiostil' ],
			'sv' => [ 'lang_label' => 'Språk', 'tab_ai' => 'AI-Team Chatt', 'tab_media' => 'Mediastudio (Bild · Video · Musik · Radio)', 'chat_mode_chat' => '💬 Chatt', 'chat_mode_image' => '🖼️ Bild', 'chat_mode_video' => '🎬 Video', 'chat_mode_music' => '🎵 Musik', 'chat_mode_radio' => '📻 Radioröst', 'mic_record' => '🎙️ Spela in', 'mic_stop' => '⏹ Stopp', 'mic_to_text' => '🎙️→📝 Text', 'mic_to_image' => '🎙️→🖼️ Bild', 'mic_to_video' => '🎙️→🎬 Video', 'mic_to_radio' => '🎙️→📻 Radio', 'mic_to_music' => '🎙️→🎵 Musik', 'radio_preset' => 'Radiostil' ],
			'is' => [ 'lang_label' => 'Tungumál', 'tab_ai' => 'AI Spjall', 'tab_media' => 'Margmiðlunarstúdíó (Mynd · Myndband · Tónlist · Útvarp)', 'chat_mode_chat' => '💬 Spjall', 'chat_mode_image' => '🖼️ Mynd', 'chat_mode_video' => '🎬 Myndband', 'chat_mode_music' => '🎵 Tónlist', 'chat_mode_radio' => '📻 Útvarpsrödd', 'mic_record' => '🎙️ Taka upp', 'mic_stop' => '⏹ Stöðva', 'mic_to_text' => '🎙️→📝 Texti', 'mic_to_image' => '🎙️→🖼️ Mynd', 'mic_to_video' => '🎙️→🎬 Myndband', 'mic_to_radio' => '🎙️→📻 Útvarp', 'mic_to_music' => '🎙️→🎵 Tónlist', 'radio_preset' => 'Útvarpsstíll' ],
			'cs' => [ 'lang_label' => 'Jazyk', 'tab_ai' => 'AI Tým Chat', 'tab_media' => 'Mediální Studio (Obrázek · Video · Hudba · Rádio)', 'chat_mode_chat' => '💬 Chat', 'chat_mode_image' => '🖼️ Obrázek', 'chat_mode_video' => '🎬 Video', 'chat_mode_music' => '🎵 Hudba', 'chat_mode_radio' => '📻 Rádiový hlas', 'mic_record' => '🎙️ Nahrát', 'mic_stop' => '⏹ Stop', 'mic_to_text' => '🎙️→📝 Přepis', 'mic_to_image' => '🎙️→🖼️ Obrázek', 'mic_to_video' => '🎙️→🎬 Video', 'mic_to_radio' => '🎙️→📻 Rádio', 'mic_to_music' => '🎙️→🎵 Hudba', 'radio_preset' => 'Styl rádia' ],
			'fr' => [ 'lang_label' => 'Langue', 'tab_ai' => 'Chat Équipe IA', 'tab_media' => 'Studio Média (Image · Vidéo · Musique · Radio)', 'chat_mode_chat' => '💬 Chat', 'chat_mode_image' => '🖼️ Image', 'chat_mode_video' => '🎬 Vidéo', 'chat_mode_music' => '🎵 Musique', 'chat_mode_radio' => '📻 Voix Radio', 'mic_record' => '🎙️ Enregistrer', 'mic_stop' => '⏹ Stop', 'mic_to_text' => '🎙️→📝 Dictée', 'mic_to_image' => '🎙️→🖼️ Image', 'mic_to_video' => '🎙️→🎬 Vidéo', 'mic_to_radio' => '🎙️→📻 Radio', 'mic_to_music' => '🎙️→🎵 Musique', 'radio_preset' => 'Style Radio' ],
		];
		return isset( $dict[ $lang ] ) ? $dict[ $lang ] : $dict['de'];
	}

	/**
	 * Translate single UI key.
	 *
	 * @param string      $key  Key name.
	 * @param string|null $lang Optional language code.
	 * @return string
	 */
	public static function t( $key, $lang = null ) {
		$all = self::strings( $lang );
		if ( isset( $all[ $key ] ) ) {
			return $all[ $key ];
		}
		$de = self::strings( 'de' );
		return isset( $de[ $key ] ) ? $de[ $key ] : $key;
	}

	/**
	 * Render 20-language Dropdown-Menu-Pill-Button on WordPress Plugins card (plugin_row_meta).
	 *
	 * @param array  $links Existing plugin meta links.
	 * @param string $file  Plugin basename file.
	 * @return array
	 */
	public static function render_plugins_card_readme_pill( $links, $file ) {
		if ( ! defined( 'AFFRONTER_FORTRESS_FILE' ) || plugin_basename( AFFRONTER_FORTRESS_FILE ) !== $file ) {
			return $links;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return $links;
		}

		$nonce = wp_create_nonce( 'aff_fortress_readme_view' );
		$langs = self::supported_languages();

		$menu_items = '';
		foreach ( $langs as $code => $label ) {
			$url_md  = add_query_arg(
				[
					'action'   => 'aff_fortress_readme_view',
					'lang'     => $code,
					'fmt'      => 'md',
					'_wpnonce' => $nonce,
				],
				admin_url( 'admin-ajax.php' )
			);
			$url_txt = add_query_arg(
				[
					'action'   => 'aff_fortress_readme_view',
					'lang'     => $code,
					'fmt'      => 'txt',
					'_wpnonce' => $nonce,
				],
				admin_url( 'admin-ajax.php' )
			);
			$menu_items .= '<div class="aff-readme-row">'
				. '<span class="aff-readme-lang">' . esc_html( $label ) . '</span>'
				. '<span class="aff-readme-fmts">'
				. '<a class="aff-readme-chip" href="' . esc_url( $url_md ) . '" target="_blank" rel="noopener noreferrer">MD</a>'
				. '<a class="aff-readme-chip aff-chip-txt" href="' . esc_url( $url_txt ) . '" target="_blank" rel="noopener noreferrer">TXT</a>'
				. '</span>'
				. '</div>';
		}

		static $assets_printed = false;
		$assets = '';
		if ( ! $assets_printed ) {
			$assets_printed = true;
			$assets = '<style>'
				. '.aff-readme-dd{position:relative;display:inline-block;margin-left:4px;vertical-align:middle;}'
				. '.aff-readme-pill-btn{background:linear-gradient(135deg,#c1440e,#9a3412);color:#fff;border:0;border-radius:999px;padding:2px 11px;font-size:11px;font-weight:700;cursor:pointer;line-height:1.6;box-shadow:0 1px 3px rgba(154,52,18,.35);}'
				. '.aff-readme-pill-btn:hover{filter:brightness(1.1);}'
				. '.aff-readme-menu{display:none;position:absolute;left:0;top:100%;margin-top:4px;min-width:290px;max-height:360px;overflow-y:auto;background:#0f172a;color:#f8fafc;border:1px solid #c1440e;border-radius:10px;padding:6px;z-index:99999;box-shadow:0 12px 28px rgba(0,0,0,.4);}'
				. '.aff-readme-dd.is-open .aff-readme-menu{display:block;}'
				. '.aff-readme-row{display:flex;justify-content:space-between;align-items:center;padding:4px 8px;border-radius:6px;font-size:12px;gap:8px;}'
				. '.aff-readme-row:hover{background:rgba(193,68,14,.22);}'
				. '.aff-readme-lang{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}'
				. '.aff-readme-fmts{display:inline-flex;gap:4px;flex-shrink:0;}'
				. '.aff-readme-chip{display:inline-block;padding:1px 7px;border-radius:999px;background:#c1440e;color:#fff !important;text-decoration:none !important;font-size:10px;font-weight:700;}'
				. '.aff-readme-chip.aff-chip-txt{background:#1e40af;}'
				. '.aff-readme-chip:hover{opacity:.88;}'
				. '</style>'
				. '<script>(function(){if(window.__affReadmeBound)return;window.__affReadmeBound=true;document.addEventListener("click",function(e){var btn=e.target.closest&&e.target.closest(".aff-readme-pill-btn");if(btn){e.preventDefault();e.stopPropagation();var dd=btn.closest(".aff-readme-dd");var open=!dd.classList.contains("is-open");document.querySelectorAll(".aff-readme-dd.is-open").forEach(function(el){el.classList.remove("is-open");});if(open){dd.classList.add("is-open");btn.setAttribute("aria-expanded","true");}else{btn.setAttribute("aria-expanded","false");}return;}if(!e.target.closest||!e.target.closest(".aff-readme-dd")){document.querySelectorAll(".aff-readme-dd.is-open").forEach(function(el){el.classList.remove("is-open");var b=el.querySelector(".aff-readme-pill-btn");if(b)b.setAttribute("aria-expanded","false");});}});})();</script>';
		}

		$links[] = $assets
			. '<span class="aff-readme-dd">'
			. '<button type="button" class="aff-readme-pill-btn" aria-expanded="false">📖 README (20 Sprachen) ▾</button>'
			. '<div class="aff-readme-menu" role="menu">' . $menu_items . '</div>'
			. '</span>';

		return $links;
	}

	/**
	 * AJAX viewer for localized readme-<lang>.md / readme-<lang>.txt files.
	 */
	public static function ajax_readme_view() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		check_ajax_referer( 'aff_fortress_readme_view' );

		$raw_lang = isset( $_GET['lang'] ) ? sanitize_text_field( wp_unslash( $_GET['lang'] ) ) : 'de';
		$lang     = self::normalize_lang( $raw_lang );
		$langs    = self::supported_languages();
		if ( ! isset( $langs[ $lang ] ) ) {
			$lang = 'de';
		}

		$fmt      = ( isset( $_GET['fmt'] ) && 'txt' === $_GET['fmt'] ) ? 'txt' : 'md';
		$root_dir = realpath( dirname( __DIR__ ) );
		$target   = $root_dir . DIRECTORY_SEPARATOR . 'readme-' . $lang . '.' . $fmt;
		$real     = realpath( $target );

		if ( ! $real || 0 !== strpos( $real, $root_dir . DIRECTORY_SEPARATOR ) || ! is_readable( $real ) ) {
			wp_die( esc_html( 'README file not found: readme-' . $lang . '.' . $fmt ), 404 );
		}

		$content = (string) file_get_contents( $real );
		$nonce   = wp_create_nonce( 'aff_fortress_readme_view' );
		$other   = ( 'md' === $fmt ) ? 'txt' : 'md';
		$toggle  = add_query_arg(
			[
				'action'   => 'aff_fortress_readme_view',
				'lang'     => $lang,
				'fmt'      => $other,
				'_wpnonce' => $nonce,
			],
			admin_url( 'admin-ajax.php' )
		);

		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!doctype html><html lang="' . esc_attr( $lang ) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
			. '<title>Affronter Fortress Ops &amp; AI Console — readme-' . esc_html( $lang . '.' . $fmt ) . '</title>'
			. '<style>body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#0b1120;color:#e2e8f0;padding:24px;}'
			. '.hdr{max-width:1100px;margin:0 auto 16px;padding:18px 22px;border-radius:14px;background:linear-gradient(135deg,#c1440e,#7c2d12,#1e3a8a);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;}'
			. '.pills{max-width:1100px;margin:0 auto 16px;display:flex;flex-wrap:wrap;gap:6px;}'
			. '.pill{padding:4px 10px;border-radius:999px;background:#1e293b;color:#cbd5e1;text-decoration:none;font-size:12px;border:1px solid #334155;}'
			. '.pill.active{background:#c1440e;color:#fff;border-color:#fb923c;font-weight:700;}'
			. '.box{max-width:1100px;margin:0 auto;background:#111827;border:1px solid #334155;border-radius:14px;padding:20px;}'
			. 'pre{white-space:pre-wrap;word-break:break-word;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px;line-height:1.6;margin:0;color:#f1f5f9;}'
			. '.btn{background:#fff;color:#0f172a;border:0;border-radius:999px;padding:6px 14px;font-weight:700;cursor:pointer;text-decoration:none;font-size:12px;}</style></head><body>'
			. '<div class="hdr"><div><strong style="font-size:18px;">Affronter Fortress Ops &amp; AI Console — ' . esc_html( 'readme-' . $lang . '.' . $fmt ) . '</strong>'
			. '<div style="font-size:12px;opacity:.9;">Affronter II | AI-Development and Digital Services GmbH · Leopoldstraße 2–8, 32051 Herford, Deutschland</div></div>'
			. '<div style="display:flex;gap:8px;align-items:center;">'
			. '<a class="btn" href="' . esc_url( $toggle ) . '">Wechseln zu .' . esc_html( strtoupper( $other ) ) . '</a>'
			. '<button class="btn" type="button" id="aff-copy-readme">Kopieren</button>'
			. '</div></div>'
			. '<div class="pills">';

		foreach ( $langs as $code => $label ) {
			$u = add_query_arg(
				[
					'action'   => 'aff_fortress_readme_view',
					'lang'     => $code,
					'fmt'      => $fmt,
					'_wpnonce' => $nonce,
				],
				admin_url( 'admin-ajax.php' )
			);
			$cls = ( $code === $lang ) ? 'pill active' : 'pill';
			echo '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $u ) . '">' . esc_html( $label ) . '</a>';
		}

		echo '</div><div class="box"><pre id="aff-readme-pre">' . esc_html( $content ) . '</pre></div>'
			. '<script>document.getElementById("aff-copy-readme").addEventListener("click",function(){var t=document.getElementById("aff-readme-pre").textContent;if(navigator.clipboard){navigator.clipboard.writeText(t);}this.textContent="Kopiert ✓";});</script>'
			. '</body></html>';
		exit;
	}
}
