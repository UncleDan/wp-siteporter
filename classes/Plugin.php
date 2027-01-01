<?php
// This file is part of Site Porter.
//
// Site Porter is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Site Porter is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Site Porter.  If not, see <http://www.gnu.org/licenses/>.

namespace SitePorter;

use SitePorter\Engine\pages;
use SitePorter\Engine\problem;
use SitePorter\Engine\runner;

/**
 * Connects Site Porter with WordPress: menu, page, scheduled work.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class Plugin {
    /** Scheduled work. */
    const HOOK = 'siteporter_run';

    /** What the installer looks for, to know that the new site works. */
    const READY = 'Site Porter: ready';

    /**
     * Registers everything.
     */
    public static function start(): void {
        register_activation_hook(SITEPORTER_FILE, [self::class, 'activate']);
        register_deactivation_hook(SITEPORTER_FILE, [self::class, 'deactivate']);
        // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval
        add_filter('cron_schedules', [self::class, 'schedules']);
        add_action(self::HOOK, [self::class, 'run']);
        add_action('init', [self::class, 'ready'], 0);
        add_action('admin_init', [self::class, 'admin_init']);
        add_action('admin_menu', [self::class, 'menu']);
        add_filter('plugin_action_links_' . plugin_basename(SITEPORTER_FILE), [self::class, 'links']);
    }

    /**
     * Who can use Site Porter: it gives access to the whole site.
     */
    public static function allowed(): bool {
        return current_user_can('manage_options') && current_user_can('activate_plugins') && is_super_admin();
    }

    /**
     * Creates the table and the scheduled work.
     */
    public static function activate(): void {
        Site::create_table();
        self::schedule();
    }

    /**
     * Stops the scheduled work.
     */
    public static function deactivate(): void {
        wp_clear_scheduled_hook(self::HOOK);
    }

    /**
     * Plans the scheduled work, if needed.
     */
    private static function schedule(): void {
        if (!wp_next_scheduled(self::HOOK)) {
            wp_schedule_event(time(), 'siteporter_minute', self::HOOK);
        }
    }

    /**
     * Adds a frequency.
     *
     * @param array $x
     */
    public static function schedules($x) {
        $x['siteporter_minute'] = ['interval' => 60, 'display' => 'Site Porter'];
        return $x;
    }

    /**
     * Goes on with transfers and backups, a little every minute.
     */
    public static function run(): void {
        $r = new runner(new Site());
        if (!$r->busy()) {
            return;
        }
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        $max = (int) ini_get('max_execution_time');
        $r->tick(PHP_SAPI === 'cli' ? 50 : ($max > 0 ? min(20, $max / 2) : 20));
    }

    /**
     * Answers the installer, which asks whether the new site works.
     */
    public static function ready(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (isset($_GET['siteporter']) && $_GET['siteporter'] === 'ready') {
            nocache_headers();
            header('Content-Type: text/plain');
            die(self::READY);
        }
    }

    /**
     * After an update the table may have to change. The cloud services come back to the dashboard: here we take them in.
     */
    public static function admin_init(): void {
        if (get_option('siteporter_version') !== SITEPORTER_VERSION) {
            Site::create_table();
        }
        self::schedule();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The state is checked against the one kept for this person.
        $in = wp_unslash($_GET);
        if (isset($in['state']) && is_string($in['state']) && strpos($in['state'], 'siteporter-') === 0 && self::allowed()) {
            self::back((new pages(new Site(), new Page()))->consent($in));
        }
    }

    /**
     * Adds the page to the menu "Tools".
     */
    public static function menu(): void {
        if (self::allowed()) {
            $x = add_management_page('Site Porter', 'Site Porter', 'manage_options', 'siteporter', [self::class, 'show']);
            add_action("load-$x", [self::class, 'load']);
        }
    }

    /**
     * Link in the list of the plugins.
     *
     * @param array $x
     */
    public static function links($x) {
        if (self::allowed()) {
            array_unshift($x, '<a href="' . esc_url((new Page())->url()) . '">' . esc_html((new Site())->t('settings')) . '</a>');
        }
        return $x;
    }

    /**
     * Before the page is shown: actions and downloads.
     */
    public static function load(): void {
        if (!self::allowed()) {
            wp_die(esc_html__('Sorry, you are not allowed to access this page.'), 403);
        }
        $pages = new pages(new Site(), new Page());
        if (isset($_POST['action2'])) {
            check_admin_referer('siteporter', 'siteporter_nonce');
            $in = wp_unslash($_POST);
            $r = $pages->action(is_string($in['action2']) ? $in['action2'] : '', $in);
            if (isset($r['json'])) {
                wp_send_json($r['json']);
            }
            if (isset($r['location'])) {
                // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Consent page of the cloud service.
                wp_redirect($r['location']);
                exit;
            }
            self::back($r);
        }
        if (isset($_GET['download'])) {
            try {
                $pages->download((int) $_GET['download'], (int) ($_GET['n'] ?? 0));
            } catch (problem $x) {
                self::back(['error' => (new Site())->explain($x)]);
            }
            exit;
        }
        wp_enqueue_style('siteporter', plugins_url('assets/siteporter.css', SITEPORTER_FILE), [], SITEPORTER_VERSION);
        wp_enqueue_script('siteporter', plugins_url('assets/siteporter.js', SITEPORTER_FILE), [], SITEPORTER_VERSION, true);
    }

    /**
     * Goes back to our page with a message.
     *
     * @param array $r
     */
    private static function back(array $r): void {
        $page = new Page();
        $page->keep('message', ['ok' => isset($r['ok']), 'text' => $r['ok'] ?? $r['error']]);
        wp_safe_redirect($page->url($r['to'] ?? []));
        exit;
    }

    /**
     * Shows the page.
     */
    public static function show(): void {
        $page = new Page();
        $m = $page->take('message');
        echo '<div class="wrap"><h1>Site Porter</h1>';
        if ($m) {
            echo '<div class="notice is-dismissible ' . ($m['ok'] ? 'notice-success' : 'notice-error') . '"><p>' . esc_html($m['text']) . '</p></div>';
        }
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.Security.NonceVerification.Recommended -- Escaped there.
        echo (new pages(new Site(), $page))->show(wp_unslash($_GET)) . '</div>';
    }
}
