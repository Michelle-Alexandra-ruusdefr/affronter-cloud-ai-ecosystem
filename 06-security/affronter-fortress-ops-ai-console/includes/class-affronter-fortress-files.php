<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/** Compatibility/service marker. File operations are routed through the audited main controller. */
final class Affronter_Fortress_Files {
	const VERSION = '2.1.0';
	public static function capabilities(){return array('path_jail'=>true,'atomic_write'=>true,'encrypted_snapshot'=>true,'max_edit_bytes'=>2097152);}
}
