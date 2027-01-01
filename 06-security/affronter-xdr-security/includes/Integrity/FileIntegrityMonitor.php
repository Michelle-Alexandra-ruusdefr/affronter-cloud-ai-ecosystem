<?php

namespace AffronterXDR\Integrity;

use AffronterXDR\Core\IpHelper;
use AffronterXDR\Detection\EventCollector;

defined('ABSPATH') || exit;

/**
 * SHA-256 File Integrity Monitoring (FIM) + wp-content/uploads Webshell Heuristic Scanner.
 */
final class FileIntegrityMonitor
{
    public function __construct()
    {
        add_action('afxdr_integrity_scan', array($this, 'run_scan'));
    }

    public static function run_now()
    {
        $monitor = new self();
        return $monitor->run_scan();
    }

    public function run_scan()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'afxdr_integrity';
        if (!IpHelper::table_exists($table)) {
            return array('checked' => 0, 'new' => 0, 'changed' => 0, 'deleted' => 0, 'webshells' => array());
        }

        $files = $this->get_monitored_files();
        $stats = array(
            'checked'   => 0,
            'new'       => 0,
            'changed'   => 0,
            'deleted'   => 0,
            'webshells' => array(),
        );

        foreach ($files as $file_path) {
            $file_path = $this->normalize_path($file_path);
            if (!file_exists($file_path) || !is_file($file_path) || !is_readable($file_path)) {
                continue;
            }

            $stats['checked']++;
            $path_hash     = hash('sha256', $file_path);
            $file_hash     = hash_file('sha256', $file_path);
            $file_size     = (int) filesize($file_path);
            $modified_time = (int) filemtime($file_path);

            $record = $wpdb->get_row(
                $wpdb->prepare("SELECT * FROM {$table} WHERE path_hash = %s LIMIT 1", $path_hash),
                ARRAY_A
            );

            if (!$record) {
                $wpdb->insert(
                    $table,
                    array(
                        'path_hash'     => $path_hash,
                        'file_path'     => $file_path,
                        'file_hash'     => $file_hash,
                        'file_size'     => $file_size,
                        'modified_time' => $modified_time,
                        'status'        => 'active',
                        'first_seen'    => current_time('mysql'),
                        'last_seen'     => current_time('mysql'),
                        'last_changed'  => null,
                    ),
                    array('%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s')
                );
                $stats['new']++;
                continue;
            }

            if (!hash_equals((string) $record['file_hash'], (string) $file_hash)) {
                $wpdb->update(
                    $table,
                    array(
                        'file_hash'     => $file_hash,
                        'file_size'     => $file_size,
                        'modified_time' => $modified_time,
                        'status'        => 'modified',
                        'last_seen'     => current_time('mysql'),
                        'last_changed'  => current_time('mysql'),
                    ),
                    array('path_hash' => $path_hash),
                    array('%s', '%d', '%d', '%s', '%s', '%s'),
                    array('%s')
                );
                $stats['changed']++;
                EventCollector::log(
                    'file_modified',
                    'high',
                    'Critical monitored file changed: ' . $this->short_path($file_path),
                    null,
                    IpHelper::get_client_ip(),
                    'T1505.003'
                );
                continue;
            }

            $wpdb->update(
                $table,
                array(
                    'file_size'     => $file_size,
                    'modified_time' => $modified_time,
                    'status'        => 'active',
                    'last_seen'     => current_time('mysql'),
                ),
                array('path_hash' => $path_hash),
                array('%d', '%d', '%s', '%s'),
                array('%s')
            );
        }

        $stats['deleted']   = $this->detect_deleted_files($table);
        $stats['webshells'] = $this->scan_uploads_for_php();

        update_option('afxdr_last_fim_scan', array(
            'time'      => current_time('mysql'),
            'checked'   => $stats['checked'],
            'changed'   => $stats['changed'],
            'deleted'   => $stats['deleted'],
            'webshells' => $stats['webshells'],
        ), false);

        EventCollector::log(
            'file_integrity_scan_completed',
            (!empty($stats['webshells']) || $stats['deleted'] > 0) ? 'high' : 'low',
            sprintf('FIM & Webshell scan completed: %d files checked, %d changed, %d deleted, %d suspicious upload PHP files.', $stats['checked'], $stats['changed'], $stats['deleted'], count($stats['webshells'])),
            null,
            IpHelper::get_client_ip(),
            'T1505.003'
        );

        return $stats;
    }

    /**
     * Scan wp-content/uploads/ (max 500 entries, fast bounded traversal) for rogue PHP/phtml files & webshell signatures.
     */
    public function scan_uploads_for_php()
    {
        $findings = array();
        if (get_option('afxdr_block_php_uploads', '1') !== '1' || !function_exists('wp_upload_dir')) {
            return $findings;
        }
        $up = wp_upload_dir();
        $base = isset($up['basedir']) ? $up['basedir'] : '';
        if ($base === '' || !is_dir($base)) {
            return $findings;
        }

        try {
            $iter = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            $visited = 0;
            foreach ($iter as $file) {
                $visited++;
                if ($visited > 1500) {
                    break;
                }
                if (!$file->isFile()) {
                    continue;
                }
                $ext = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
                if (!in_array($ext, array('php', 'phtml', 'php5', 'phar'), true)) {
                    continue;
                }
                $path = $this->normalize_path($file->getPathname());
                $head = @file_get_contents($path, false, null, 0, 8192);
                $sig  = 'Rogue PHP file in uploads/';
                if (is_string($head) && preg_match('/(eval\s*\(\s*base64_decode|gzinflate\s*\(|shell_exec\s*\(|passthru\s*\(|system\s*\(\s*\$_|assert\s*\(\s*\$_)/i', $head, $m)) {
                    $sig = 'Webshell pattern matched: ' . $m[1];
                }
                $rel = $this->short_path($path);
                $findings[] = array('path' => $rel, 'reason' => $sig, 'size' => (int) $file->getSize());

                EventCollector::log(
                    'webshell_suspected',
                    'critical',
                    $sig . ' -> ' . $rel,
                    null,
                    IpHelper::get_client_ip(),
                    'T1505.003'
                );
            }
        } catch (\Throwable $e) {
            // Safely ignore unreadable directories
        }

        return $findings;
    }

    private function detect_deleted_files($table)
    {
        global $wpdb;
        $deleted = 0;
        $records = $wpdb->get_results("SELECT id, file_path FROM {$table} WHERE status IN ('active','modified')", ARRAY_A);
        if (!is_array($records)) {
            return 0;
        }
        foreach ($records as $record) {
            $fp = $this->normalize_path($record['file_path']);
            if (file_exists($fp)) {
                continue;
            }
            $wpdb->update(
                $table,
                array('status' => 'deleted', 'last_changed' => current_time('mysql')),
                array('id' => absint($record['id'])),
                array('%s', '%s'),
                array('%d')
            );
            $deleted++;
            EventCollector::log(
                'file_deleted',
                'critical',
                'Critical monitored file missing/deleted: ' . $this->short_path($fp),
                null,
                IpHelper::get_client_ip(),
                'T1485'
            );
        }
        return $deleted;
    }

    private function get_monitored_files()
    {
        $candidates = array(
            ABSPATH . 'index.php',
            ABSPATH . '.htaccess',
            ABSPATH . 'wp-config.php',
            ABSPATH . 'wp-login.php',
            ABSPATH . 'wp-settings.php',
            dirname(ABSPATH) . '/wp-config.php',
            AFXDR_PATH . 'affront-xdr-security.php',
        );
        $theme_dir = function_exists('get_stylesheet_directory') ? get_stylesheet_directory() : '';
        if ($theme_dir) {
            $candidates[] = $theme_dir . '/functions.php';
            $candidates[] = $theme_dir . '/header.php';
        }
        $files = array();
        foreach ($candidates as $c) {
            if (file_exists($c)) {
                $files[] = $c;
            }
        }
        return apply_filters('afxdr_integrity_monitored_files', array_unique($files));
    }

    private function normalize_path($path)
    {
        return function_exists('wp_normalize_path') ? wp_normalize_path($path) : str_replace('\\', '/', $path);
    }

    private function short_path($path)
    {
        $path = $this->normalize_path($path);
        $root = $this->normalize_path(ABSPATH);
        return strpos($path, $root) === 0 ? str_replace($root, '', $path) : basename($path);
    }
}
