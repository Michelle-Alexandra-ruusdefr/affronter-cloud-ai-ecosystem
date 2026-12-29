<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }
// Privacy-safe explicit purge only. Normal uninstall preserves encrypted chats/settings for rollback.
if ( ! defined( 'AFFRONTER_FORTRESS_PURGE_ON_UNINSTALL' ) || ! AFFRONTER_FORTRESS_PURGE_ON_UNINSTALL ) { return; }
global $wpdb;
foreach ( array( 'aff_fortress_visitors', 'aff_fortress_notes', 'aff_fortress_messages', 'aff_fortress_chats', 'aff_fortress_projects' ) as $suffix ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $suffix ) . '`' );
}
foreach ( array( 'affronter_fortress_ai_profiles_v2', 'affronter_fortress_ssh_profiles_v2', 'affronter_fortress_smtp_profiles_v1', 'affronter_fortress_audit_v2', 'affronter_fortress_extensions_v1', 'affronter_fortress_ext_configs_v3', 'affronter_fortress_integrity_baseline_v3', 'affronter_fortress_failed_logins_v3', 'affronter_fortress_webhook_v3', 'affronter_fortress_warroom_v31', 'affronter_fortress_tickets_v31', 'affronter_fortress_events_v31', 'affronter_fortress_stat_map_v1', 'affronter_fortress_visitor_tracking_v1', 'affronter_fortress_ai_usage_v1', 'affronter_fortress_db_version' ) as $option ) { delete_option( $option ); }
delete_metadata( 'user', 0, 'affronter_fortress_agents_v1', '', true );
delete_metadata( 'user', 0, 'affronter_fortress_agents_seeded_230', '', true );
delete_metadata( 'user', 0, 'affronter_fortress_skills_v1', '', true );
