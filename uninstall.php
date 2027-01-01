<?php
/**
 * Takes away everything when the plugin is deleted. The copies sent elsewhere stay there.
 *
 * @package SitePorter
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

(function () {
    global $wpdb;
    $n = (string) get_option('siteporter_folder');
    if (preg_match('/^siteporter-private-[0-9a-f]{32}$/D', $n) && is_dir(WP_CONTENT_DIR . "/$n")) {
        $all = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(WP_CONTENT_DIR . "/$n", FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($all as $f) {
            $f->isDir() && !$f->isLink() ? rmdir($f->getPathname()) : unlink($f->getPathname());
        }
        rmdir(WP_CONTENT_DIR . "/$n");
    }
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}siteporter"); // phpcs:ignore WordPress.DB
    delete_option('siteporter_folder');
    delete_option('siteporter_version');
})();
