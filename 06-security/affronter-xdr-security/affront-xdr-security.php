<?php
/**
 * Plugin Name: Affronter XDR Security Suite — Microsoft Defender XDR Enterprise Edition
 * Plugin URI: https://affronter-group.com
 * Description: Enterprise Extended Detection & Response (XDR) Security Fortress for WordPress inspired by Microsoft Defender XDR: Real-Time Brute-Force & Ghost-User Instant Trap, Automatic Attack Disruption (Password-Spray / Credential-Stuffing), Real-Time WAF (SQLi/XSS/LFI/RCE/Scanner Shield), XML-RPC & REST User-Enumeration Hard-Kill, MITRE ATT&CK Correlated Incident Center, 0–100 Secure Score SVG Ring, Advanced Hunting & CSV/JSON Evidence Export, File Integrity & Uploads Webshell Radar, Active Session Kill-Switch, Zero-Trust Webhook Alerts & Affronter Mars Sol Dashboard.
 * Version: 2.0.0
 * Author: Michelle-Sandra Affronter II — Affronter II | AI-Development and Digital Services GmbH
 * Author URI: https://affronter-group.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: affronter-xdr
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

defined('ABSPATH') || exit;

define('AFXDR_VERSION', '2.0.0');
define('AFXDR_DB_VERSION', '2.0.0');
define('AFXDR_PATH', plugin_dir_path(__FILE__));
define('AFXDR_URL', plugin_dir_url(__FILE__));
define('AFXDR_BASENAME', plugin_basename(__FILE__));

require_once AFXDR_PATH . 'includes/Core/IpHelper.php';
require_once AFXDR_PATH . 'includes/Database/Installer.php';
require_once AFXDR_PATH . 'includes/Core/Activator.php';
require_once AFXDR_PATH . 'includes/Core/Deactivator.php';
require_once AFXDR_PATH . 'includes/Core/Bootstrap.php';

register_activation_hook(
    __FILE__,
    array('AffronterXDR\Core\Activator', 'activate')
);

register_deactivation_hook(
    __FILE__,
    array('AffronterXDR\Core\Deactivator', 'deactivate')
);

\AffronterXDR\Core\Bootstrap::init();
