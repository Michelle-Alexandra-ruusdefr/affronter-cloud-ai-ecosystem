<?php
/**
 * Plugin Name: Affronter MCP Connector Integration — Computing Planet Edition
 * Plugin URI: https://affronter-group.com/mcp-connector-integration
 * Description: Hyper-Scale Power-User MCP (Model Context Protocol) Command Center for WordPress: 30,000 Curated MCP Connectors & Cloud Productivity Integrations (30 Compressed Shards: AWS, Microsoft 365/Azure/Copilot, Google Cloud/Workspace/Gemini, Slack, Atlassian, Claude.ai, ChatGPT & 23 Enterprise Suites), O(1) Sharded Streaming Engine, High-Speed Bulk SQL & Server-Side Pagination, Full-Width 1400×650 Computing-Planet Banner Studio, Mars Sol Dashboard & 10 World Clocks, JSON-RPC 2.0 Playground, Smart 401 Auth Assistant & Built-in WordPress MCP Server.
 * Version: 3.0.0
 * Author: Michelle-Sandra Affronter II — Affronter II | AI-Development and Digital Services GmbH
 * Author URI: https://affronter-group.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mcp-connector
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

if (!defined('ABSPATH')) {
    exit;
}

define('MCP_CONNECTOR_VERSION', '3.0.0');
define('MCP_CONNECTOR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('MCP_CONNECTOR_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MCP_CONNECTOR_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main MCP Connector Integration Bootstrap Class
 */
class MCP_Connector_Integration {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies() {
        require_once MCP_CONNECTOR_PLUGIN_DIR . 'includes/class-mcp-connector-database.php';
        require_once MCP_CONNECTOR_PLUGIN_DIR . 'includes/class-mcp-connector-i18n.php';
        require_once MCP_CONNECTOR_PLUGIN_DIR . 'includes/class-mcp-connector-statistics.php';
        require_once MCP_CONNECTOR_PLUGIN_DIR . 'includes/class-mcp-connector-presets.php';
        require_once MCP_CONNECTOR_PLUGIN_DIR . 'includes/class-mcp-connector-client.php';
        require_once MCP_CONNECTOR_PLUGIN_DIR . 'includes/class-mcp-connector-server.php';
        require_once MCP_CONNECTOR_PLUGIN_DIR . 'includes/class-mcp-connector-api.php';
        require_once MCP_CONNECTOR_PLUGIN_DIR . 'includes/class-mcp-connector-admin.php';
    }

    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        add_action('plugins_loaded', array($this, 'init'));
        add_filter('cron_schedules', array($this, 'register_cron_schedules'));
        add_action('mcp_connector_watchdog_event', array('MCP_Connector_Client', 'run_cron_watchdog'));

        // Frontend shortcodes
        add_shortcode('mcp_connector_status', array($this, 'shortcode_connector_status'));
        add_shortcode('mcp_mars_sol_clock', array($this, 'shortcode_mars_sol_clock'));
        add_shortcode('mcp_connector_directory', array($this, 'shortcode_connector_directory'));

        // WordPress main dashboard widget
        add_action('wp_dashboard_setup', array($this, 'register_wp_dashboard_widget'));
    }

    public function init() {
        MCP_Connector_Database::maybe_upgrade();

        if (is_admin()) {
            MCP_Connector_Admin::get_instance();
        }
        MCP_Connector_API::get_instance();
        MCP_Connector_Statistics::get_instance();
    }

    public function register_cron_schedules($schedules) {
        if (!isset($schedules['mcp_every_15min'])) {
            $schedules['mcp_every_15min'] = array(
                'interval' => 15 * MINUTE_IN_SECONDS,
                'display'  => __('Every 15 Minutes (Affronter MCP Watchdog)', 'mcp-connector'),
            );
        }
        return $schedules;
    }

    public static function sync_cron_schedule($settings = null) {
        if (!$settings) {
            $settings = MCP_Connector_Database::get_settings();
        }
        wp_clear_scheduled_hook('mcp_connector_watchdog_event');
        if (!empty($settings['cron_watchdog_enabled'])) {
            $interval = $settings['cron_watchdog_interval'] ?? 'hourly';
            wp_schedule_event(time() + 120, $interval, 'mcp_connector_watchdog_event');
        }
    }

    public function activate() {
        MCP_Connector_Database::create_tables();
        self::sync_cron_schedule();
        flush_rewrite_rules();
    }

    public function deactivate() {
        wp_clear_scheduled_hook('mcp_connector_watchdog_event');
        flush_rewrite_rules();
    }

    /**
     * Register compact WP Admin Dashboard Widget on /wp-admin/index.php
     */
    public function register_wp_dashboard_widget() {
        if (!current_user_can('manage_options')) {
            return;
        }
        wp_add_dashboard_widget(
            'affronter_mcp_telemetry_widget',
            '🔴 Affronter MCP Connector & Mars Sol Pulse',
            array($this, 'render_wp_dashboard_widget')
        );
    }

    public function render_wp_dashboard_widget() {
        $stats = MCP_Connector_Statistics::get_live_stats(7);
        $jd_utc = (time() / 86400.0) + 2440587.5;
        $msd    = (($jd_utc + 69.184 / 86400.0 - 2451549.5) / 1.0274912517) + 44796.0 - 0.0009626;
        echo '<div style="font-family:system-ui,-apple-system,sans-serif;line-height:1.5;">';
        echo '<p style="margin:0 0 10px;font-size:12px;color:#7c2d12;font-weight:700;">Affronter Cloud AI-Ecosystem · Mars Sol Date: <code>' . esc_html(number_format($msd, 3)) . '</code></p>';
        echo '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:12px;">';
        echo '<div style="background:#fff7ed;border:1px solid #fdba74;border-radius:8px;padding:8px;text-align:center;"><strong style="font-size:18px;color:#c1272d;">' . intval($stats['active_connectors']) . '/' . intval($stats['total_connectors']) . '</strong><div style="font-size:11px;color:#64748b;">Aktive MCPs</div></div>';
        echo '<div style="background:#eff6ff;border:1px solid #93c5fd;border-radius:8px;padding:8px;text-align:center;"><strong style="font-size:18px;color:#0b1530;">' . intval($stats['discovered_tools']) . '</strong><div style="font-size:11px;color:#64748b;">MCP Tools</div></div>';
        echo '<div style="background:#ecfdf5;border:1px solid #6ee7b7;border-radius:8px;padding:8px;text-align:center;"><strong style="font-size:18px;color:#047857;">' . esc_html($stats['success_rate']) . '%</strong><div style="font-size:11px;color:#64748b;">Success Rate</div></div>';
        echo '</div>';
        echo '<a class="button button-primary" style="background:#c1272d;border-color:#991b1b;" href="' . esc_url(admin_url('admin.php?page=mcp-connector')) . '">Command Center öffnen</a> ';
        echo '<a class="button" href="' . esc_url(admin_url('admin.php?page=mcp-connector-playground')) . '">JSON-RPC Playground</a>';
        echo '</div>';
    }

    /**
     * Frontend Shortcode: [mcp_connector_status]
     * Displays public active connectors without exposing secrets.
     */
    public function shortcode_connector_status($atts) {
        $atts = shortcode_atts(array('limit' => 12), $atts, 'mcp_connector_status');
        $connectors = MCP_Connector_Database::get_connectors(array(
            'status'    => 'active',
            'is_public' => 1,
        ));
        $connectors = array_slice($connectors, 0, max(1, intval($atts['limit'])));

        ob_start();
        echo '<div class="affronter-mcp-public-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;font-family:system-ui,-apple-system,sans-serif;">';
        if (empty($connectors)) {
            echo '<p style="color:#64748b;">Keine öffentlichen aktiven MCP-Connectors freigegeben.</p>';
        } else {
            foreach ($connectors as $c) {
                $tools = json_decode($c->discovered_tools ?? '[]', true);
                $tcount = is_array($tools) ? count($tools) : 0;
                $hcolor = ($c->health_status === 'healthy') ? '#10b981' : (($c->health_status === 'degraded') ? '#f59e0b' : '#c1272d');
                echo '<div style="background:#fff;border:2px solid #fdba74;border-top:4px solid #c1272d;border-radius:14px;padding:16px;box-shadow:0 4px 12px rgba(11,21,48,.06);">';
                echo '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">';
                echo '<strong style="color:#0b1530;font-size:15px;">' . esc_html($c->name) . '</strong>';
                echo '<span style="background:' . esc_attr($hcolor) . ';color:#fff;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;text-transform:uppercase;">' . esc_html($c->health_status) . '</span>';
                echo '</div>';
                echo '<div style="font-size:12px;color:#475569;margin-bottom:6px;">Transport: <code>' . esc_html($c->transport) . '</code> · ' . intval($tcount) . ' Tools</div>';
                if ($c->last_latency_ms > 0) {
                    echo '<div style="font-size:12px;color:#7c2d12;font-weight:600;">Latenz: ' . esc_html(round($c->last_latency_ms)) . ' ms</div>';
                }
                echo '</div>';
            }
        }
        echo '</div>';
        return ob_get_clean();
    }

    /**
     * Frontend Shortcode: [mcp_connector_directory]
     */
    public function shortcode_connector_directory($atts) {
        return $this->shortcode_connector_status($atts);
    }

    /**
     * Frontend Shortcode: [mcp_mars_sol_clock]
     * Renders live Mars Sol Date + 10 World Clocks widget on any frontend page.
     */
    public function shortcode_mars_sol_clock() {
        $uid = 'aff-mars-widget-' . wp_rand(1000, 9999);
        ob_start();
        ?>
        <div id="<?php echo esc_attr($uid); ?>" style="background:linear-gradient(135deg,#0b1530,#1e293b);color:#f8fafc;border:2px solid #c1272d;border-radius:16px;padding:18px;font-family:system-ui,-apple-system,sans-serif;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                <strong style="font-size:15px;color:#fdba74;">🔴 Affronter Mars Sol Clock · Computing Planet Mars</strong>
                <span data-msd style="font-variant-numeric:tabular-nums;background:#c1272d;color:#fff;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;">MSD — · MTC —</span>
            </div>
            <div data-clocks style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;font-variant-numeric:tabular-nums;font-size:12px;"></div>
        </div>
        <script>
        (function(){
            var root = document.getElementById('<?php echo esc_js($uid); ?>');
            if(!root) return;
            var zones = [
                ['New York','America/New_York'],['Berlin','Europe/Berlin'],['Zürich','Europe/Zurich'],
                ['Johannesburg','Africa/Johannesburg'],['Mexiko-Stadt','America/Mexico_City'],['Sydney','Australia/Sydney'],
                ['Moskau','Europe/Moscow'],['Wladiwostok','Asia/Vladivostok'],['Südpol','Antarctica/McMurdo'],['Nordpol','UTC']
            ];
            function tick(){
                var now = new Date();
                var jd = now.getTime()/86400000 + 2440587.5;
                var msd = ((jd + 69.184/86400 - 2451549.5)/1.0274912517) + 44796.0 - 0.0009626;
                var mtcH = (msd % 1) * 24;
                var h = Math.floor(mtcH), m = Math.floor((mtcH - h)*60), s = Math.floor((((mtcH - h)*60)-m)*60);
                var pad = function(n){ return String(n).padStart(2,'0'); };
                root.querySelector('[data-msd]').textContent = 'MSD ' + msd.toFixed(3) + ' · ' + pad(h)+':'+pad(m)+':'+pad(s)+' MTC';
                var html = '';
                zones.forEach(function(z){
                    var t = new Intl.DateTimeFormat('de-DE',{hour:'2-digit',minute:'2-digit',second:'2-digit',timeZone:z[1]}).format(now);
                    html += '<div style="background:rgba(255,255,255,.07);border-left:3px solid #d97706;border-radius:8px;padding:6px 8px;"><div style="color:#fed7aa;font-size:11px;">'+z[0]+'</div><div style="font-weight:700;font-size:14px;">'+t+'</div></div>';
                });
                root.querySelector('[data-clocks]').innerHTML = html;
            }
            tick(); setInterval(tick, 1000);
        })();
        </script>
        <?php
        return ob_get_clean();
    }
}

MCP_Connector_Integration::get_instance();
