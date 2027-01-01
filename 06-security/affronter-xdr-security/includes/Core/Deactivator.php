<?php

namespace AffronterXDR\Core;

defined('ABSPATH') || exit;

final class Deactivator
{
    public static function deactivate()
    {
        wp_clear_scheduled_hook('afxdr_daily_prune');
        wp_clear_scheduled_hook('afxdr_integrity_scan');
        wp_clear_scheduled_hook('afxdr_incident_scan');
    }
}
