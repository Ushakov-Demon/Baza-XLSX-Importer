<?php
defined('WP_UNINSTALL_PLUGIN') || exit;

// Remove all cached files and the temp directory
$tmp_dir = WP_CONTENT_DIR . '/uploads/xlsx-importer-tmp/';

if (is_dir($tmp_dir)) {
    foreach (glob($tmp_dir . '*') as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    @rmdir($tmp_dir);
}

// Remove all user transients
global $wpdb;
$wpdb->query(
    "DELETE FROM {$wpdb->options}
     WHERE option_name LIKE '\_transient\_xlsx\_tmp\_%'
        OR option_name LIKE '\_transient\_timeout\_xlsx\_tmp\_%'"
);
