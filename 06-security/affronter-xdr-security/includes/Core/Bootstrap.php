<?php

namespace AffronterXDR\Core;

use AffronterXDR\Database\Installer;

defined('ABSPATH') || exit;

/**
 * Main v2.0.0 Bootstrap — loads and boots ALL defensive XDR engines (including WAF & Hardening!) and Admin SOC views.
 */
final class Bootstrap
{
    private static $instance = null;

    public static function init()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
    }

    private function __construct()
    {
        $this->load_dependencies();
        add_action('plugins_loaded', array($this, 'boot'), 5);
        add_action('afxdr_daily_prune', array('\AffronterXDR\Database\Installer', 'prune_old_records'));
    }

    private function load_dependencies()
    {
        $files = array(
            'includes/Detection/EventCollector.php',
            'includes/Firewall/WafEngine.php',
            'includes/LoginProtection/LoginShield.php',
            'includes/Hardening/HardeningEngine.php',
            'includes/Traffic/TrafficMonitor.php',
            'includes/SecurityScore/SecurityScoreEngine.php',
            'includes/Integrity/FileIntegrityMonitor.php',
            'includes/Incidents/IncidentEngine.php',
            'includes/Admin/UiHelper.php',
            'includes/Admin/AdminMenu.php',
            'includes/Admin/ThreatAnalyticsPage.php',
            'includes/Admin/LoginShieldPage.php',
            'includes/Admin/IncidentPage.php',
            'includes/Admin/FirewallHuntingPage.php',
            'includes/Admin/IntegrityPage.php',
            'includes/Admin/HardeningSettings.php',
        );

        foreach ($files as $rel) {
            $path = AFXDR_PATH . $rel;
            if (file_exists($path)) {
                require_once $path;
            }
        }
    }

    public function boot()
    {
        // Auto-upgrade DB tables & safe defensive defaults on drop-in ZIP update
        Installer::maybe_upgrade();

        // Boot Real-Time Defense Engines (ALL active!)
        new \AffronterXDR\Firewall\WafEngine();
        new \AffronterXDR\LoginProtection\LoginShield();
        new \AffronterXDR\Hardening\HardeningEngine();
        new \AffronterXDR\Traffic\TrafficMonitor();
        new \AffronterXDR\Integrity\FileIntegrityMonitor();
        new \AffronterXDR\Incidents\IncidentEngine();

        if (is_admin()) {
            new \AffronterXDR\Admin\AdminMenu();
            new \AffronterXDR\Admin\ThreatAnalyticsPage();
            new \AffronterXDR\Admin\LoginShieldPage();
            new \AffronterXDR\Admin\IncidentPage();
            new \AffronterXDR\Admin\FirewallHuntingPage();
            new \AffronterXDR\Admin\IntegrityPage();
            new \AffronterXDR\Admin\HardeningSettings();
        }

        do_action('afxdr_loaded');
    }
}
