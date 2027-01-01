<?php
/**
 * Plugin Name:       Site Porter
 * Plugin URI:        https://github.com/UncleDan/wp-siteporter
 * Description:       Moves the whole site to another server, and keeps encrypted backups of it: here, by FTP, SFTP, S3, Google Drive, Dropbox or OneDrive.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Daniele Lolli (UncleDan)
 * Author URI:        https://github.com/UncleDan
 * License:           GPL v3 or later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package SitePorter
 */

defined('ABSPATH') || exit;

define('SITEPORTER_VERSION', '0.1.0');
define('SITEPORTER_FILE', __FILE__);

spl_autoload_register(function ($class) {
    if (strpos($class, 'SitePorter\\') !== 0 || strpos($class, 'SitePorter\\phpseclib3\\') === 0 || strpos($class, 'SitePorter\\ConstantTime\\') === 0) {
        return;
    }
    $file = __DIR__ . '/classes/' . str_replace(['Engine\\', '\\'], ['engine/', '/'], substr($class, 11)) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

SitePorter\Plugin::start();
