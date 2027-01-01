<?php

namespace AffronterXDR\Hardening;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\Detection\EventCollector;

defined('ABSPATH') || exit;

/**
 * 12 Defensive Attack Surface Reduction (ASR) & Hardening Controls (properly booted in v2.0.0!).
 */
final class HardeningEngine
{
    public function __construct()
    {
        if ($this->enabled('afxdr_disable_file_editor', '0') && !defined('DISALLOW_FILE_EDIT')) {
            define('DISALLOW_FILE_EDIT', true);
        }

        add_filter('xmlrpc_enabled', array($this, 'maybe_disable_xmlrpc'), 999);
        add_filter('xmlrpc_methods', array($this, 'maybe_strip_xmlrpc_methods'), 999);
        add_filter('the_generator', array($this, 'maybe_hide_wp_version'), 999);
        add_filter('login_errors', array($this, 'maybe_generic_login_errors'), 999);
        add_filter('rest_endpoints', array($this, 'maybe_block_rest_user_enumeration'), 999);
        add_filter('wp_headers', array($this, 'maybe_strip_pingback_header'), 999);
        add_action('template_redirect', array($this, 'maybe_block_author_enumeration'), 1);
        add_action('send_headers', array($this, 'maybe_send_security_headers'), 1);
    }

    public function maybe_disable_xmlrpc($enabled)
    {
        return $this->enabled('afxdr_disable_xmlrpc', '1') ? false : $enabled;
    }

    public function maybe_strip_xmlrpc_methods($methods)
    {
        if ($this->enabled('afxdr_disable_xmlrpc', '1')) {
            return array();
        }
        if ($this->enabled('afxdr_disable_pingbacks', '1') && is_array($methods)) {
            unset($methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'], $methods['system.multicall']);
        }
        return $methods;
    }

    public function maybe_hide_wp_version($generator)
    {
        return $this->enabled('afxdr_hide_wp_version', '1') ? '' : $generator;
    }

    public function maybe_generic_login_errors($error)
    {
        if ($this->enabled('afxdr_generic_login_errors', '1')) {
            return __('Ungültige Anmeldedaten. Bitte prüfe Benutzername und Passwort.', 'affronter-xdr');
        }
        return $error;
    }

    /**
     * Block unauthenticated /wp-json/wp/v2/users enumeration (major brute-force recon vector!).
     */
    public function maybe_block_rest_user_enumeration($endpoints)
    {
        if (!$this->enabled('afxdr_block_rest_users', '1')) {
            return $endpoints;
        }
        if (is_user_logged_in() && current_user_can('list_users')) {
            return $endpoints;
        }
        if (isset($endpoints['/wp/v2/users'])) {
            unset($endpoints['/wp/v2/users']);
        }
        if (isset($endpoints['/wp/v2/users/(?P<id>[\d]+)'])) {
            unset($endpoints['/wp/v2/users/(?P<id>[\d]+)']);
        }
        return $endpoints;
    }

    public function maybe_strip_pingback_header($headers)
    {
        if ($this->enabled('afxdr_disable_pingbacks', '1') && is_array($headers)) {
            unset($headers['X-Pingback']);
        }
        return $headers;
    }

    public function maybe_block_author_enumeration()
    {
        if (!$this->enabled('afxdr_block_author_enum', '1') || is_admin()) {
            return;
        }
        if (isset($_GET['author']) && is_numeric($_GET['author'])) {
            EventCollector::log(
                'user_enum_blocked',
                'medium',
                'Blocked author ID enumeration probe (?author=' . absint($_GET['author']) . ').',
                null,
                IpHelper::get_client_ip(),
                'T1087'
            );
            wp_safe_redirect(home_url('/'), 301);
            exit;
        }
    }

    public function maybe_send_security_headers()
    {
        if (!$this->enabled('afxdr_security_headers', '1') || headers_sent()) {
            return;
        }
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header('X-XSS-Protection: 1; mode=block');
        if (is_ssl()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    private function enabled($option_name, $default = '0')
    {
        return get_option($option_name, $default) === '1';
    }
}
