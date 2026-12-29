<?php
/** AI provider profiles, encrypted chat persistence and provider calls. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Affronter_Fortress_AI {
	const PROFILES = 'affronter_fortress_ai_profiles_v2';
	const DEFAULT_PROJECT = 'Affronter Cloud AI-Ecosystem - cms-blogger.eu';

	const USAGE_OPTION = 'affronter_fortress_ai_usage_v1';

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$projects = $wpdb->prefix . 'aff_fortress_projects';
		$chats = $wpdb->prefix . 'aff_fortress_chats';
		$messages = $wpdb->prefix . 'aff_fortress_messages';
		dbDelta( "CREATE TABLE $projects (id bigint(20) unsigned NOT NULL AUTO_INCREMENT,user_id bigint(20) unsigned NOT NULL,name varchar(190) NOT NULL,created_at datetime NOT NULL,updated_at datetime NOT NULL,PRIMARY KEY (id),KEY user_id (user_id)) $charset;" );
		dbDelta( "CREATE TABLE $chats (id bigint(20) unsigned NOT NULL AUTO_INCREMENT,user_id bigint(20) unsigned NOT NULL,project_id bigint(20) unsigned NOT NULL,title varchar(190) NOT NULL,profile_id varchar(64) NOT NULL,created_at datetime NOT NULL,updated_at datetime NOT NULL,PRIMARY KEY (id),KEY owner_project (user_id,project_id)) $charset;" );
		dbDelta( "CREATE TABLE $messages (id bigint(20) unsigned NOT NULL AUTO_INCREMENT,chat_id bigint(20) unsigned NOT NULL,user_id bigint(20) unsigned NOT NULL,role varchar(16) NOT NULL,content longtext NOT NULL,created_at datetime NOT NULL,PRIMARY KEY (id),KEY chat_owner (chat_id,user_id)) $charset;" );
		update_option( 'affronter_fortress_db_version', '3.2.0', false );
	}

	public static function models() {
		return array(
			'gemini'  => array(
				'gemini-helium',
				'gemini-4-neon',
				'gemini-4-carbon',
				'gemini-4-hydrogen',
				'gemini-3.5-flash-lite',
				'gemini-3.1-flash-lite',
				'gemini-nano-banana-3',
				'gemini-nano-banana-2.1',
				'gemini-3-pro-image',
				'gemini-3.1-flash-lite-image',
				'gemini-3.8-flash-tts',
				'gemini-3.8-flash-lite-tts',
				'lyria-4',
				'lyria-3.5',
				'lyria-3-clip-preview',
				'gemini-omni-1.2-flash',
				'deep-research-preview-04-2026',
				'deep-research-max-preview-04-2026',
				'gemini-decision-2',
				'gemini-embedding-2',
				'gemma-4-31b-it',
			),
			'openai'  => array( 'gpt-5.6', 'gpt-6-luna', 'gpt-6.2-sol', 'gpt-6.2-astra', 'gpt-6.1-terra', 'gpt-4.1', 'o4-mini' ),
			'chatgpt' => array( 'gpt-5.6', 'gpt-6-luna', 'gpt-6.2-sol', 'gpt-6.2-astra', 'gpt-6.1-terra' ),
			'claude'  => array( 'claude-sonnet-4-5', 'claude-opus-4-1', 'claude-haiku-4-5' ),
			'grok'    => array( 'grok-4.7' ),
			'azure'   => array( 'deployment-name' ),
			'foundry' => array( 'deployment-name' ),
			'copilot' => array( 'copilot-studio-agent' ),
		);
	}

	public static function default_endpoints() {
		return array(
			'gemini'  => 'https://generativelanguage.googleapis.com/v1beta',
			'openai'  => 'https://api.openai.com/v1',
			'chatgpt' => 'https://api.openai.com/v1',
			'claude'  => 'https://api.anthropic.com/v1',
			'grok'    => 'https://api.x.ai/v1',
			'azure'   => '',
			'foundry' => '',
			'copilot' => '',
		);
	}

	public static function public_profiles() {
		$profiles = get_option( self::PROFILES, array() );
		$out = array();
		foreach ( is_array( $profiles ) ? $profiles : array() as $id => $p ) {
			$out[] = array(
				'id' => $id,
				'label' => isset( $p['label'] ) ? $p['label'] : $id,
				'provider' => isset( $p['provider'] ) ? $p['provider'] : '',
				'endpoint' => isset( $p['endpoint'] ) ? $p['endpoint'] : '',
				'model' => isset( $p['model'] ) ? $p['model'] : '',
				'api_version' => isset( $p['api_version'] ) ? $p['api_version'] : '',
				'image_model' => isset( $p['image_model'] ) ? $p['image_model'] : '',
				'audio_model' => isset( $p['audio_model'] ) ? $p['audio_model'] : '',
				'video_model' => isset( $p['video_model'] ) ? $p['video_model'] : '',
				'has_key' => ! empty( $p['api_key'] ),
			);
		}
		return $out;
	}

	public static function save_profile( $data ) {
		$provider = sanitize_key( isset( $data['provider'] ) ? $data['provider'] : '' );
		if ( ! in_array( $provider, array_keys( self::models() ), true ) ) { return new WP_Error( 'provider', 'Unbekannter Provider.' ); }
		$defaults = self::default_endpoints();
		$endpoint = isset( $data['endpoint'] ) && $data['endpoint'] ? (string) $data['endpoint'] : $defaults[ $provider ];
		$endpoint = Affronter_Fortress_Security::safe_endpoint( $endpoint, $provider );
		if ( is_wp_error( $endpoint ) ) { return $endpoint; }
		$id = sanitize_key( isset( $data['id'] ) && $data['id'] ? $data['id'] : wp_generate_uuid4() );
		$profiles = get_option( self::PROFILES, array() );
		if ( ! is_array( $profiles ) ) { $profiles = array(); }
		$old = isset( $profiles[ $id ] ) ? $profiles[ $id ] : array();
		$key = isset( $data['api_key'] ) ? trim( (string) $data['api_key'] ) : '';
		$encrypted = $key ? Affronter_Fortress_Security::encrypt( $key ) : ( isset( $old['api_key'] ) ? $old['api_key'] : '' );
		if ( is_wp_error( $encrypted ) ) { return $encrypted; }
		$model = sanitize_text_field( isset( $data['model'] ) ? $data['model'] : '' );
		if ( '' === $model || strlen( $model ) > 120 ) { return new WP_Error( 'model', 'Modell-ID fehlt oder ist zu lang.' ); }
		$profiles[ $id ] = array(
			'label' => sanitize_text_field( isset( $data['label'] ) ? $data['label'] : ucfirst( $provider ) ),
			'provider' => $provider,
			'endpoint' => untrailingslashit( $endpoint ),
			'model' => $model,
			'api_version' => sanitize_text_field( isset( $data['api_version'] ) ? $data['api_version'] : '' ),
			'image_model' => sanitize_text_field( isset( $data['image_model'] ) ? $data['image_model'] : '' ),
			'audio_model' => sanitize_text_field( isset( $data['audio_model'] ) ? $data['audio_model'] : '' ),
			'video_model' => sanitize_text_field( isset( $data['video_model'] ) ? $data['video_model'] : '' ),
			'api_key' => $encrypted,
		);
		update_option( self::PROFILES, $profiles, false );
		Affronter_Fortress_Security::audit( 'ai', 'profile_save', 'ok', $provider . ':' . $id );
		return $id;
	}

	public static function delete_profile( $id ) {
		$profiles = get_option( self::PROFILES, array() );
		$id = sanitize_key( $id );
		if ( isset( $profiles[ $id ] ) ) { unset( $profiles[ $id ] ); update_option( self::PROFILES, $profiles, false ); }
		Affronter_Fortress_Security::audit( 'ai', 'profile_delete', 'ok', $id );
		return true;
	}

	private static function profile( $id ) {
		$profiles = get_option( self::PROFILES, array() );
		$id = sanitize_key( $id );
		if ( ! isset( $profiles[ $id ] ) ) { return new WP_Error( 'profile', 'AI-Profil nicht gefunden.' ); }
		$p = $profiles[ $id ];
		$p['id'] = $id;
		$p['api_key'] = Affronter_Fortress_Security::decrypt( isset( $p['api_key'] ) ? $p['api_key'] : '' );
		if ( is_wp_error( $p['api_key'] ) ) { return $p['api_key']; }
		return $p;
	}

	public static function connection_profile( $id ) {
		return self::profile( $id );
	}

	public static function ensure_default_project() {
		global $wpdb;
		$table = $wpdb->prefix . 'aff_fortress_projects';
		$uid = get_current_user_id();
		$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE user_id=%d AND name=%s LIMIT 1", $uid, self::DEFAULT_PROJECT ) );
		if ( $id ) { return (int) $id; }
		$now = current_time( 'mysql', true );
		$wpdb->insert( $table, array( 'user_id' => $uid, 'name' => self::DEFAULT_PROJECT, 'created_at' => $now, 'updated_at' => $now ), array( '%d','%s','%s','%s' ) );
		return (int) $wpdb->insert_id;
	}

	public static function list_projects() {
		global $wpdb;
		self::ensure_default_project();
		$table = $wpdb->prefix . 'aff_fortress_projects';
		return $wpdb->get_results( $wpdb->prepare( "SELECT id,name,created_at,updated_at FROM $table WHERE user_id=%d ORDER BY updated_at DESC", get_current_user_id() ), ARRAY_A );
	}

	public static function create_project( $name ) {
		global $wpdb;
		$name = sanitize_text_field( $name );
		if ( '' === $name || strlen( $name ) > 190 ) { return new WP_Error( 'project_name', 'Projektname fehlt oder ist zu lang.' ); }
		$table = $wpdb->prefix . 'aff_fortress_projects'; $now = current_time( 'mysql', true );
		$wpdb->insert( $table, array( 'user_id' => get_current_user_id(), 'name' => $name, 'created_at' => $now, 'updated_at' => $now ), array( '%d','%s','%s','%s' ) );
		Affronter_Fortress_Security::audit( 'ai', 'project_create', 'ok', $name );
		return (int) $wpdb->insert_id;
	}

	private static function owns_project( $id ) {
		global $wpdb; $table = $wpdb->prefix . 'aff_fortress_projects';
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE id=%d AND user_id=%d", $id, get_current_user_id() ) );
	}

	public static function list_chats( $project_id ) {
		global $wpdb; if ( ! self::owns_project( $project_id ) ) { return new WP_Error( 'project', 'Projekt nicht gefunden.' ); }
		$table = $wpdb->prefix . 'aff_fortress_chats';
		return $wpdb->get_results( $wpdb->prepare( "SELECT id,title,profile_id,created_at,updated_at FROM $table WHERE user_id=%d AND project_id=%d ORDER BY updated_at DESC LIMIT 200", get_current_user_id(), $project_id ), ARRAY_A );
	}

	public static function create_chat( $project_id, $title, $profile_id ) {
		global $wpdb; if ( ! self::owns_project( $project_id ) ) { return new WP_Error( 'project', 'Projekt nicht gefunden.' ); }
		$title = sanitize_text_field( $title ); if ( '' === $title ) { $title = 'Neuer Chat ' . gmdate( 'Y-m-d H:i' ); }
		$table = $wpdb->prefix . 'aff_fortress_chats'; $now = current_time( 'mysql', true );
		$wpdb->insert( $table, array( 'user_id'=>get_current_user_id(),'project_id'=>(int)$project_id,'title'=>substr($title,0,190),'profile_id'=>sanitize_key($profile_id),'created_at'=>$now,'updated_at'=>$now ), array('%d','%d','%s','%s','%s','%s') );
		return (int) $wpdb->insert_id;
	}

	private static function owns_chat( $id ) {
		global $wpdb; $table = $wpdb->prefix . 'aff_fortress_chats';
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id=%d AND user_id=%d", $id, get_current_user_id() ), ARRAY_A );
	}

	public static function messages( $chat_id ) {
		global $wpdb; if ( ! self::owns_chat( $chat_id ) ) { return new WP_Error( 'chat', 'Chat nicht gefunden.' ); }
		$table = $wpdb->prefix . 'aff_fortress_messages';
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id,role,content,created_at FROM $table WHERE chat_id=%d AND user_id=%d ORDER BY id ASC LIMIT 500", $chat_id, get_current_user_id() ), ARRAY_A );
		$out = array();
		foreach ( $rows as $row ) { $plain = Affronter_Fortress_Security::decrypt( $row['content'] ); if ( ! is_wp_error( $plain ) ) { $row['content'] = $plain; $out[] = $row; } }
		return $out;
	}

	private static function save_message( $chat_id, $role, $content ) {
		global $wpdb; $cipher = Affronter_Fortress_Security::encrypt( $content ); if ( is_wp_error( $cipher ) ) { return $cipher; }
		$table = $wpdb->prefix . 'aff_fortress_messages'; $chats = $wpdb->prefix . 'aff_fortress_chats'; $projects = $wpdb->prefix . 'aff_fortress_projects'; $now = current_time( 'mysql', true );
		$wpdb->insert( $table, array( 'chat_id'=>(int)$chat_id,'user_id'=>get_current_user_id(),'role'=>$role,'content'=>$cipher,'created_at'=>$now ), array('%d','%d','%s','%s','%s') );
		$chat = self::owns_chat( $chat_id );
		if ( $chat ) { $wpdb->update( $chats, array('updated_at'=>$now), array('id'=>(int)$chat_id), array('%s'), array('%d') ); $wpdb->update( $projects, array('updated_at'=>$now), array('id'=>(int)$chat['project_id']), array('%s'), array('%d') ); }
		return (int) $wpdb->insert_id;
	}

	public static function store_message( $chat_id, $role, $content ) {
		if ( ! self::owns_chat( $chat_id ) ) { return new WP_Error( 'chat', 'Chat nicht gefunden.' ); }
		$role = in_array( $role, array( 'user', 'assistant' ), true ) ? $role : 'assistant';
		$content = (string) $content;
		if ( '' === trim( $content ) || strlen( $content ) > 100000 ) { return new WP_Error( 'message', 'Nachricht fehlt oder ist zu lang.' ); }
		return self::save_message( $chat_id, $role, $content );
	}

	public static function delete_chat( $chat_id ) {
		global $wpdb; if ( ! self::owns_chat( $chat_id ) ) { return new WP_Error( 'chat', 'Chat nicht gefunden.' ); }
		$wpdb->delete( $wpdb->prefix . 'aff_fortress_messages', array('chat_id'=>(int)$chat_id,'user_id'=>get_current_user_id()), array('%d','%d') );
		$wpdb->delete( $wpdb->prefix . 'aff_fortress_chats', array('id'=>(int)$chat_id,'user_id'=>get_current_user_id()), array('%d','%d') );
		Affronter_Fortress_Security::audit( 'ai', 'chat_delete', 'ok', (string)$chat_id ); return true;
	}

	public static function send( $profile_id, $chat_id, $prompt, $persist = true ) {
		$rate_key = 'aff_fort_ai_rate_' . get_current_user_id();
		$rate = get_transient( $rate_key ); if ( ! is_array( $rate ) ) { $rate = array(); }
		$now = time(); $rate = array_values( array_filter( $rate, function($t) use ($now) { return $t > $now - 60; } ) );
		if ( count( $rate ) >= 10 ) { return new WP_Error( 'rate_limit', 'Maximal zehn AI-Anfragen pro Minute.' ); }
		$rate[] = $now; set_transient( $rate_key, $rate, 70 );
		$prompt = trim( wp_strip_all_tags( (string) $prompt ) );
		if ( '' === $prompt || strlen( $prompt ) > 12000 ) { return new WP_Error( 'prompt', 'Prompt fehlt oder überschreitet 12.000 Zeichen.' ); }
		$p = self::profile( $profile_id ); if ( is_wp_error( $p ) ) { return $p; }
		$history = array();
		if ( $chat_id && self::owns_chat( $chat_id ) ) { $history = array_slice( self::messages( $chat_id ), -20 ); }
		$redacted = Affronter_Fortress_Security::redact( $prompt );
		$messages = array( array( 'role'=>'system', 'content'=>'You are the security-aware Affronter Fortress operations assistant. Never claim to execute server actions. Protect credentials and propose reversible steps.' ) );
		foreach ( $history as $m ) { $messages[] = array( 'role'=>$m['role'], 'content'=>Affronter_Fortress_Security::redact($m['content']) ); }
		$messages[] = array( 'role'=>'user', 'content'=>$redacted );
		if ( $persist && $chat_id ) { self::save_message( $chat_id, 'user', $prompt ); }
		$response = self::request( $p, $messages ); if ( is_wp_error( $response ) ) { Affronter_Fortress_Security::audit('ai','request','error',$response->get_error_code()); return $response; }
		if ( $persist && $chat_id ) { self::save_message( $chat_id, 'assistant', $response ); }
		Affronter_Fortress_Security::audit( 'ai', 'request', 'ok', $p['provider'] . ':' . $p['model'] );
		return array( 'content'=>$response, 'redacted'=>( $redacted !== $prompt ) );
	}

	public static function test_profile( $id ) {
		$p = self::profile( $id ); if ( is_wp_error( $p ) ) { return $p; }
		$result = self::request( $p, array( array('role'=>'user','content'=>'Reply with exactly: OK') ), 128 );
		return is_wp_error( $result ) ? $result : array( 'message'=>'Verbindung erfolgreich.', 'reply'=>substr($result,0,120) );
	}

	public static function generate_with_profile( $profile_id, $messages, $options = array() ) {
		$rate_key = 'aff_fort_ai_team_rate_' . get_current_user_id();
		$rate = get_transient( $rate_key ); if ( ! is_array($rate) ) { $rate=array(); }
		$now=time(); $rate=array_values(array_filter($rate,function($t)use($now){return $t>$now-60;}));
		if ( count($rate) >= 15 ) { return new WP_Error('rate_limit','Maximal 15 Agent-Anfragen pro Minute.'); }
		$rate[]=$now; set_transient($rate_key,$rate,70);
		$p = self::profile( $profile_id ); if ( is_wp_error( $p ) ) { return $p; }
		$clean = array();
		foreach ( (array) $messages as $message ) {
			$role = isset($message['role']) && in_array($message['role'],array('system','user','assistant'),true) ? $message['role'] : 'user';
			$content = Affronter_Fortress_Security::redact( isset($message['content']) ? (string)$message['content'] : '' );
			if ( '' !== trim($content) ) { $clean[] = array('role'=>$role,'content'=>substr($content,0,30000)); }
		}
		if ( empty($clean) ) { return new WP_Error('messages','Keine gültige Nachricht.'); }
		$text = self::request( $p, $clean, 2048, $options );
		if ( is_wp_error($text) ) { return $text; }
		$supported = in_array($p['provider'],array('gemini','openai','chatgpt','grok'),true);
		return array('content'=>$text,'web_search_applied'=>!empty($options['web_search'])&&$supported,'provider'=>$p['provider'],'model'=>$p['model']);
	}

	public static function usage_stats() {
		$u = get_option( self::USAGE_OPTION, array() );
		if ( ! is_array( $u ) ) { $u = array(); }
		return array_merge( array( 'requests' => 0, 'est_input_tokens' => 0, 'est_output_tokens' => 0, 'by_provider' => array() ), $u );
	}

	private static function record_usage( $provider, $messages, $response_text ) {
		$in_chars = 0;
		foreach ( (array) $messages as $m ) { $in_chars += strlen( isset( $m['content'] ) ? (string) $m['content'] : '' ); }
		$out_chars = strlen( (string) $response_text );
		$in_tok = (int) ceil( $in_chars / 4 );
		$out_tok = (int) ceil( $out_chars / 4 );
		$u = self::usage_stats();
		$u['requests'] = (int) $u['requests'] + 1;
		$u['est_input_tokens'] = (int) $u['est_input_tokens'] + $in_tok;
		$u['est_output_tokens'] = (int) $u['est_output_tokens'] + $out_tok;
		if ( ! isset( $u['by_provider'][ $provider ] ) ) {
			$u['by_provider'][ $provider ] = array( 'requests' => 0, 'tokens' => 0 );
		}
		$u['by_provider'][ $provider ]['requests']++;
		$u['by_provider'][ $provider ]['tokens'] += ( $in_tok + $out_tok );
		update_option( self::USAGE_OPTION, $u, false );
	}

	private static function request( $p, $messages, $max_tokens = 2048, $options = array() ) {
		$provider = $p['provider']; $endpoint = untrailingslashit( $p['endpoint'] ); $headers = array( 'Content-Type'=>'application/json' );
		$web_search = ! empty( $options['web_search'] );
		if ( 'gemini' === $provider ) {
			$url = $endpoint . '/models/' . rawurlencode( $p['model'] ) . ':generateContent';
			$headers['x-goog-api-key'] = $p['api_key'];
			$contents = array(); $sys_parts = array();
			foreach ( $messages as $m ) {
				if ( 'system' === $m['role'] ) { $sys_parts[] = $m['content']; continue; }
				$contents[] = array( 'role' => 'assistant' === $m['role'] ? 'model' : 'user', 'parts' => array( array( 'text' => $m['content'] ) ) );
			}
			$body = array( 'contents' => $contents, 'generationConfig' => array( 'maxOutputTokens' => $max_tokens ) );
			if ( ! empty( $sys_parts ) ) {
				$body['systemInstruction'] = array( 'parts' => array( array( 'text' => implode( "\n\n", $sys_parts ) ) ) );
			}
			if ( $web_search ) { $body['tools'] = array( array( 'google_search' => (object) array() ) ); }
		} elseif ( 'claude' === $provider ) {
			$url = $endpoint . '/messages';
			$headers['x-api-key'] = $p['api_key'];
			$headers['anthropic-version'] = '2023-06-01';
			$chat_msgs = array(); $sys_parts = array();
			foreach ( $messages as $m ) {
				if ( 'system' === $m['role'] ) { $sys_parts[] = $m['content']; continue; }
				$chat_msgs[] = array( 'role' => 'assistant' === $m['role'] ? 'assistant' : 'user', 'content' => $m['content'] );
			}
			$body = array( 'model' => $p['model'], 'max_tokens' => $max_tokens, 'messages' => $chat_msgs );
			if ( ! empty( $sys_parts ) ) { $body['system'] = implode( "\n\n", $sys_parts ); }
		} elseif ( in_array( $provider, array('openai','chatgpt'), true ) ) {
			$url = $endpoint . '/responses'; $headers['Authorization'] = 'Bearer ' . $p['api_key'];
			$body = array( 'model'=>$p['model'], 'input'=>$messages, 'max_output_tokens'=>$max_tokens );
			if ( $web_search ) { $body['tools'] = array( array( 'type'=>apply_filters('affronter_fortress_openai_web_tool','web_search') ) ); }
		} else {
			if ( 'azure' === $provider && ! empty( $p['api_version'] ) && false === strpos( $endpoint, '/openai/v1' ) ) {
				$url = $endpoint . '/openai/deployments/' . rawurlencode( $p['model'] ) . '/chat/completions?api-version=' . rawurlencode( $p['api_version'] );
			} else {
				$url = $endpoint . '/chat/completions';
			}
			$headers[ in_array($provider,array('azure','foundry'),true) ? 'api-key' : 'Authorization' ] = in_array($provider,array('azure','foundry'),true) ? $p['api_key'] : 'Bearer ' . $p['api_key'];
			$body = array( 'model'=>$p['model'], 'messages'=>$messages, 'max_tokens'=>$max_tokens );
			if ( $web_search && 'grok' === $provider ) { $body['search_parameters'] = array( 'mode'=>'auto' ); }
		}
		$checked = Affronter_Fortress_Security::safe_endpoint( $url, $provider ); if ( is_wp_error( $checked ) ) { return $checked; }
		$r = wp_safe_remote_post( $url, array( 'timeout'=>45, 'redirection'=>0, 'headers'=>$headers, 'body'=>wp_json_encode($body), 'data_format'=>'body', 'limit_response_size'=>2097152 ) );
		if ( is_wp_error( $r ) ) { return $r; }
		$code = wp_remote_retrieve_response_code( $r ); $data = json_decode( wp_remote_retrieve_body($r), true );
		if ( $code < 200 || $code >= 300 ) { $msg = isset($data['error']['message']) ? $data['error']['message'] : 'HTTP ' . $code; return new WP_Error('provider_http',substr(Affronter_Fortress_Security::redact($msg),0,500)); }
		if ( 'gemini' === $provider ) { $text = isset($data['candidates'][0]['content']['parts'][0]['text']) ? $data['candidates'][0]['content']['parts'][0]['text'] : ''; }
		elseif ( 'claude' === $provider ) { $text = isset($data['content'][0]['text']) ? $data['content'][0]['text'] : ''; }
		elseif ( in_array($provider,array('openai','chatgpt'),true) ) { $text = isset($data['output_text']) ? $data['output_text'] : ''; if (!$text && isset($data['output'])) { foreach($data['output'] as $o){ if(isset($o['content'])){foreach($o['content'] as $c){if(isset($c['text'])){$text.=$c['text'];}}}} } }
		else { $text = isset($data['choices'][0]['message']['content']) ? $data['choices'][0]['message']['content'] : ''; }
		$trimmed = trim( (string) $text );
		if ( '' === $trimmed ) { return new WP_Error('empty_response','Provider lieferte keine Textantwort.'); }
		self::record_usage( $provider, $messages, $trimmed );
		return $trimmed;
	}
}
