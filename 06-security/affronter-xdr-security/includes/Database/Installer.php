<?php

namespace AffronterXDR\Database;

defined('ABSPATH') || exit;

/**
 * Schema installer & automatic zero-downtime upgrader for Affronter XDR v2.0.0.
 * Preserves all v1.0.0 tables and adds afxdr_incidents + afxdr_blocklist + MITRE columns.
 */
final class Installer
{
    public static function maybe_upgrade()
    {
        if (get_option('afxdr_db_version', '') !== AFXDR_DB_VERSION) {
            self::create_tables();
            self::seed_safe_defaults();
            update_option('afxdr_db_version', AFXDR_DB_VERSION);
            update_option('afxdr_version', AFXDR_VERSION);
        }
    }

    public static function create_tables()
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $events_table    = $wpdb->prefix . 'afxdr_events';
        $traffic_table   = $wpdb->prefix . 'afxdr_traffic';
        $lockouts_table  = $wpdb->prefix . 'afxdr_login_lockouts';
        $integrity_table = $wpdb->prefix . 'afxdr_integrity';
        $incidents_table = $wpdb->prefix . 'afxdr_incidents';
        $blocklist_table = $wpdb->prefix . 'afxdr_blocklist';

        $events_sql = "CREATE TABLE {$events_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_type VARCHAR(100) NOT NULL,
            severity VARCHAR(20) NOT NULL,
            mitre_id VARCHAR(32) NULL,
            username VARCHAR(60) NULL,
            ip_address VARCHAR(100) NULL,
            request_uri VARCHAR(255) NULL,
            user_agent VARCHAR(255) NULL,
            message TEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY event_type (event_type),
            KEY severity (severity),
            KEY mitre_id (mitre_id),
            KEY ip_address (ip_address),
            KEY created_at (created_at)
        ) {$charset_collate};";

        $traffic_sql = "CREATE TABLE {$traffic_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            visitor_type VARCHAR(30) NOT NULL,
            ip_address VARCHAR(100) NULL,
            user_agent TEXT NULL,
            request_uri TEXT NULL,
            referrer TEXT NULL,
            method VARCHAR(20) NULL,
            status_code SMALLINT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY visitor_type (visitor_type),
            KEY created_at (created_at)
        ) {$charset_collate};";

        $lockouts_sql = "CREATE TABLE {$lockouts_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ip_address VARCHAR(100) NOT NULL,
            username VARCHAR(60) NULL,
            failed_count INT UNSIGNED NOT NULL DEFAULT 0,
            ban_level TINYINT UNSIGNED NOT NULL DEFAULT 1,
            distinct_usernames INT UNSIGNED NOT NULL DEFAULT 1,
            reason VARCHAR(190) NULL,
            locked_until DATETIME NULL,
            last_attempt DATETIME NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY ip_address (ip_address),
            KEY locked_until (locked_until),
            KEY failed_count (failed_count)
        ) {$charset_collate};";

        $integrity_sql = "CREATE TABLE {$integrity_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            path_hash CHAR(64) NOT NULL,
            file_path TEXT NOT NULL,
            file_hash CHAR(64) NOT NULL,
            file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
            modified_time BIGINT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            first_seen DATETIME NOT NULL,
            last_seen DATETIME NOT NULL,
            last_changed DATETIME NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY path_hash (path_hash),
            KEY status (status),
            KEY last_seen (last_seen),
            KEY last_changed (last_changed)
        ) {$charset_collate};";

        $incidents_sql = "CREATE TABLE {$incidents_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            source_event_id BIGINT UNSIGNED NULL,
            incident_type VARCHAR(60) NOT NULL,
            mitre_tactic VARCHAR(60) NULL,
            mitre_technique VARCHAR(60) NULL,
            title VARCHAR(190) NOT NULL,
            severity VARCHAR(20) NOT NULL DEFAULT 'medium',
            status VARCHAR(25) NOT NULL DEFAULT 'open',
            summary TEXT NULL,
            ip_address VARCHAR(100) NULL,
            username VARCHAR(60) NULL,
            attack_count INT UNSIGNED NOT NULL DEFAULT 1,
            auto_disrupted TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY source_event_id (source_event_id),
            KEY incident_type (incident_type),
            KEY severity (severity),
            KEY status (status),
            KEY ip_address (ip_address),
            KEY created_at (created_at)
        ) {$charset_collate};";

        $blocklist_sql = "CREATE TABLE {$blocklist_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ip_or_cidr VARCHAR(100) NOT NULL,
            list_type VARCHAR(15) NOT NULL DEFAULT 'block',
            reason VARCHAR(190) NULL,
            source VARCHAR(40) NOT NULL DEFAULT 'auto_xdr',
            expires_at DATETIME NULL,
            hits INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY ip_list_unique (ip_or_cidr, list_type),
            KEY list_type (list_type),
            KEY expires_at (expires_at)
        ) {$charset_collate};";

        dbDelta($events_sql);
        dbDelta($traffic_sql);
        dbDelta($lockouts_sql);
        dbDelta($integrity_sql);
        dbDelta($incidents_sql);
        dbDelta($blocklist_sql);
    }

    /**
     * Enable high-impact, zero-breakage defensive controls on first activation/upgrade
     * without overwriting any option the admin already explicitly configured.
     */
    public static function seed_safe_defaults()
    {
        $defaults = array(
            'afxdr_login_max_attempts'       => 3,
            'afxdr_login_lockout_minutes'    => 30,
            'afxdr_instant_ban_unknown_user' => '1',
            'afxdr_unknown_user_ban_hours'   => 24,
            'afxdr_honeypot_usernames'       => "admin\nadministrator\nroot\nwpadmin\ntest\nuser\ndemo\nsuperuser\nwebmaster\nwordpress",
            'afxdr_login_honeypot'           => '1',
            'afxdr_auto_attack_disruption'   => '1',
            'afxdr_waf_enabled'              => '1',
            'afxdr_disable_xmlrpc'           => '1',
            'afxdr_block_rest_users'         => '1',
            'afxdr_block_author_enum'        => '1',
            'afxdr_generic_login_errors'     => '1',
            'afxdr_hide_wp_version'          => '1',
            'afxdr_security_headers'         => '1',
            'afxdr_disable_pingbacks'        => '1',
            'afxdr_block_php_uploads'        => '1',
            'afxdr_disable_file_editor'      => '0',
            'afxdr_trust_cloudflare'         => '0',
            'afxdr_gdpr_mask_alerts'         => '0',
            'afxdr_retention_days'           => 30,
        );

        foreach ($defaults as $key => $val) {
            if (get_option($key, '__MISSING__') === '__MISSING__') {
                add_option($key, $val, '', 'no');
            }
        }
    }

    /**
     * Daily retention pruning to keep database tables lean and fast.
     */
    public static function prune_old_records()
    {
        global $wpdb;
        $days = max(7, min(365, (int) get_option('afxdr_retention_days', 30)));
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));

        $tables = array(
            $wpdb->prefix . 'afxdr_events',
            $wpdb->prefix . 'afxdr_traffic',
        );
        foreach ($tables as $t) {
            if (\AffronterXDR\Core\IpHelper::table_exists($t)) {
                $wpdb->query($wpdb->prepare("DELETE FROM {$t} WHERE created_at < %s", $cutoff));
            }
        }

        // Clean expired temporary bans in blocklist
        $bl = $wpdb->prefix . 'afxdr_blocklist';
        if (\AffronterXDR\Core\IpHelper::table_exists($bl)) {
            $wpdb->query($wpdb->prepare("DELETE FROM {$bl} WHERE list_type = 'block' AND expires_at IS NOT NULL AND expires_at < %s", gmdate('Y-m-d H:i:s')));
        }
    }
}
