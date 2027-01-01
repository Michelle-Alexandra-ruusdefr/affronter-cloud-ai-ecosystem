<?php

namespace AffronterXDR\Core;

use AffronterXDR\Database\Installer;

defined('ABSPATH') || exit;

final class Activator
{
    public static function activate()
    {
        Installer::create_tables();
        Installer::seed_safe_defaults();

        update_option('afxdr_version', AFXDR_VERSION);
        update_option('afxdr_db_version', AFXDR_DB_VERSION);

        if (!wp_next_scheduled('afxdr_daily_prune')) {
            wp_schedule_event(time() + 3600, 'daily', 'afxdr_daily_prune');
        }
        if (!wp_next_scheduled('afxdr_integrity_scan')) {
            wp_schedule_event(time() + 600, 'twicedaily', 'afxdr_integrity_scan');
        }
        if (!wp_next_scheduled('afxdr_incident_scan')) {
            wp_schedule_event(time() + 300, 'hourly', 'afxdr_incident_scan');
        }
    }
}
