<?php
/**
 * The tests run inside a real WordPress, with a table of their own:
 *
 *     WP_PATH=/path/to/wordpress vendor/bin/phpunit
 *
 * @package SitePorter
 */

$wp = rtrim((string) getenv('WP_PATH'), '/');
if (!is_file("$wp/wp-load.php")) {
    exit("Set WP_PATH to the folder of a WordPress used only for tests.\n");
}
$_SERVER += ['HTTP_HOST' => 'localhost', 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/', 'SERVER_PROTOCOL' => 'HTTP/1.1'];
define('DISABLE_WP_CRON', true);
require "$wp/wp-load.php";
if (!defined('SITEPORTER_FILE')) {
    require dirname(__DIR__) . '/siteporter.php';
}
require __DIR__ . '/fixtures/TestCase.php';
require __DIR__ . '/fixtures/test_platform.php';
