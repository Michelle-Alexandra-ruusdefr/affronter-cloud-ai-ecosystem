<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/** Compatibility/service marker. Scanner requests are bounded and audited by the main controller. */
final class Affronter_Fortress_Scanner {
	const VERSION = '2.1.0';
	public static function capabilities(){return array('heuristic_triage'=>true,'max_files'=>2500,'max_file_bytes'=>4194304,'av_replacement'=>false);}
}
