<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/** Remote transport capability marker retained for v2.0.2 compatibility. */
final class Affronter_Fortress_Remote {
	const VERSION = '2.2.1';
	public static function capabilities(){
		$curl=false;
		if(function_exists('curl_version')&&defined('CURLPROTO_SFTP')&&defined('CURLOPT_SSH_HOST_PUBLIC_KEY_SHA256')){$v=curl_version();$p=isset($v['protocols'])&&is_array($v['protocols'])?array_map('strtolower',$v['protocols']):array();$curl=in_array('sftp',$p,true);}
		return array('sftp'=>function_exists('ssh2_sftp')||$curl,'sftp_curl'=>$curl,'ftps'=>function_exists('ftp_ssl_connect'),'plain_ftp'=>defined('AFFRONTER_FORTRESS_ALLOW_PLAIN_FTP')&&AFFRONTER_FORTRESS_ALLOW_PLAIN_FTP,'transfer_limit_bytes'=>67108864,'note'=>'SFTP uses optional ext-ssh2 or cURL-SFTP with SHA-256 host-key pinning. The local Operations Console requires neither.');
	}
}
