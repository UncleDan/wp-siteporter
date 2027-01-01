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

use SitePorter\Engine\web;

/**
 * What the pages need from WordPress.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class Page implements web {
    /** Classes of the elements. */
    const CSS = [
        'button' => 'button', 'primary' => 'button button-primary', 'danger' => 'button button-link-delete', 'table' => 'widefat striped',
        'input' => 'regular-text', 'select' => '', 'warning' => 'notice notice-warning inline', 'error' => 'notice notice-error inline',
    ];

    #[\Override]
    public function url(array $params = []): string {
        return add_query_arg(['page' => 'siteporter'] + $params, admin_url('tools.php'));
    }

    #[\Override]
    public function token(): string {
        return wp_nonce_field('siteporter', 'siteporter_nonce', false, false);
    }

    #[\Override]
    public function is_my_password(string $password): bool {
        $u = wp_get_current_user();
        return $password !== '' && $u->exists() && wp_check_password($password, $u->user_pass, $u->ID);
    }

    /**
     * Name of what is kept for the current person.
     *
     * @param string $name
     */
    private static function name(string $name): string {
        return "siteporter_{$name}_" . get_current_user_id();
    }

    #[\Override]
    public function keep(string $name, array $x): void {
        set_transient(self::name($name), $x, HOUR_IN_SECONDS);
    }

    #[\Override]
    public function take(string $name): ?array {
        $x = get_transient(self::name($name));
        delete_transient(self::name($name));
        return is_array($x) ? $x : null;
    }

    #[\Override]
    public function css(string $what): string {
        return self::CSS[$what] ?? '';
    }

    #[\Override]
    public function can_close(): bool {
        return false; // The maintenance mode of WordPress ends on its own after ten minutes.
    }

    #[\Override]
    public function close(): void {
    }

    #[\Override]
    public function download(string $path, string $name): void {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        while (ob_get_level()) {
            ob_end_clean();
        }
        $size = filesize($path);
        $from = 0;
        $to = $size - 1;
        // A download that was cut short can go on from there.
        if (preg_match('/^bytes=(\d+)-(\d*)$/D', (string) ($_SERVER['HTTP_RANGE'] ?? ''), $m) && $m[1] < $size) {
            $from = (int) $m[1];
            $to = $m[2] !== '' ? min($to, max($from, (int) $m[2])) : $to;
            status_header(206);
            header("Content-Range: bytes $from-$to/$size");
        }
        nocache_headers();
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Accept-Ranges: bytes');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . ($to - $from + 1));
        $h = fopen($path, 'rb');
        fseek($h, $from);
        for ($left = $to - $from + 1; $left > 0 && !feof($h) && !connection_aborted(); $left -= strlen($x)) {
            $x = (string) fread($h, min(1048576, $left));
            echo $x; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            flush();
        }
        exit;
    }
}
