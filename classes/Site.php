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

use SitePorter\Engine\database;
use SitePorter\Engine\platform;
use SitePorter\Engine\problem;
use SitePorter\Engine\tree;

/**
 * What the engine has to know about WordPress.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class Site extends platform {
    /** Files at the root of the web space that belong to the server, not to the site. */
    const SERVERFILES = ['.htaccess', '.user.ini', 'php.ini', 'error_log', '.well-known', 'cgi-bin', '.maintenance', 'wp-config.php'];

    /** What is not worth taking, inside wp-content: caches, parts tied to the server, backups of other plugins. */
    const SKIPCONTENT = ['cache', 'upgrade', 'upgrade-temp-backup', 'debug.log', 'advanced-cache.php', 'object-cache.php', 'wp-rocket-config',
        'et-cache', 'litespeed', 'w3tc-config', 'ai1wm-backups', 'updraft', 'backups-dup-lite', 'backups-dup-pro', 'wpvividbackups',
        'backup-migration', 'backuply', 'wp-staging', 'uploads/backup-guard', 'uploads/wp-staging', 'uploads/backup',
        'uploads/wp-migrate-db', 'uploads/cache'];

    /** @var array[] Texts by language. */
    private static $texts = [];

    /**
     * Our table.
     */
    protected function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'siteporter';
    }

    /**
     * Creates or updates our table.
     */
    public static function create_table(): void {
        global $wpdb;
        $t = (new self())->table();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta("CREATE TABLE $t (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            type varchar(20) NOT NULL,
            data longtext NOT NULL,
            PRIMARY KEY  (id),
            KEY type (type)
            ) {$wpdb->get_charset_collate()};");
        update_option('siteporter_version', SITEPORTER_VERSION);
    }

    #[\Override]
    public function id(): string {
        return 'wordpress';
    }

    #[\Override]
    public function site_name(): string {
        return wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
    }

    #[\Override]
    public function version(): string {
        return SITEPORTER_VERSION;
    }

    #[\Override]
    public function work_dir(): string {
        $n = (string) get_option('siteporter_folder');
        if (!preg_match('/^siteporter-private-[0-9a-f]{32}$/D', $n)) {
            $n = 'siteporter-private-' . bin2hex(random_bytes(16));
            update_option('siteporter_folder', $n, false);
        }
        $d = WP_CONTENT_DIR . "/$n";
        if (!is_dir($d)) {
            // The name cannot be guessed, and where the server reads these files it refuses everybody.
            if (!wp_mkdir_p($d)) {
                throw new problem('write', $n);
            }
            @chmod($d, 0700);
            file_put_contents("$d/.htaccess", "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
            file_put_contents("$d/web.config", '<?xml version="1.0"?><configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>');
            file_put_contents("$d/index.php", "<?php\n");
        }
        return $d;
    }

    #[\Override]
    public function check(): void {
        $missing = array_filter(['mysqli', 'openssl', 'zlib', 'mbstring', 'curl', 'json'], function ($x) {
            return !extension_loaded($x);
        });
        if ($missing) {
            throw new problem('extensions', implode(', ', $missing));
        }
        if (is_multisite()) {
            throw new problem('multisite');
        }
        if (untrailingslashit(get_option('home')) !== untrailingslashit(get_option('siteurl'))) {
            throw new problem('twoaddresses');
        }
        if ($this->inside(WP_CONTENT_DIR) === null || $this->inside(wp_upload_dir(null, false)['basedir']) === null) {
            throw new problem('contentdir');
        }
    }

    /**
     * Path inside the folder of WordPress, or null if it is elsewhere.
     *
     * @param string $f
     */
    private function inside(string $f): ?string {
        $root = wp_normalize_path($this->code_dir()) . '/';
        $f = wp_normalize_path($f);
        return strpos($f, $root) === 0 ? substr($f, strlen($root)) : null;
    }

    #[\Override]
    public function code_dir(): string {
        return untrailingslashit(ABSPATH);
    }

    /**
     * What to leave out.
     *
     * @param string $r Path inside the site.
     * @param string $f Full path.
     */
    private function skip(string $r, string $f): bool {
        $content = (string) $this->inside(WP_CONTENT_DIR);
        if (in_array($r, self::SERVERFILES, true) || basename($r) === 'node_modules') {
            return true;
        }
        if (strpos($r, "$content/") === 0) {
            $x = substr($r, strlen($content) + 1);
            return in_array($x, self::SKIPCONTENT, true) || preg_match('~^siteporter-private-|^(uploads/)?(backwpup|wpvivid|snapshots)[^/]*$~', $x);
        }
        // Another site in a folder of this one.
        return strpos($r, '/') === false && is_dir($f) && (is_file("$f/wp-load.php") || is_file("$f/wp-config.php"));
    }

    #[\Override]
    public function code_files(): iterable {
        $uploads = $this->inside(wp_upload_dir(null, false)['basedir']);
        return tree::files($this->code_dir(), function ($r, $f) use ($uploads) {
            return $r === $uploads || $this->skip($r, $f);
        });
    }

    #[\Override]
    public function wanted_files(\mysqli $db): iterable {
        return [];
    }

    #[\Override]
    public function private_files(array $wanted, callable $missing): iterable {
        $d = wp_upload_dir(null, false)['basedir'];
        $uploads = $this->inside($d);
        if (is_dir($d)) {
            $files = tree::files($d, function ($r, $f) use ($uploads) {
                return $this->skip("$uploads/$r", $f);
            });
            foreach ($files as $r) {
                yield ['code', "$uploads/$r", "$d/$r"];
            }
        }
    }

    #[\Override]
    public function connect(): \mysqli {
        global $wpdb;
        $x = $wpdb->parse_db_host(DB_HOST);
        [$host, $port, $socket] = $x ?: [DB_HOST, null, null];
        return database::open([
            'host' => $host ?: 'localhost', 'user' => DB_USER, 'password' => DB_PASSWORD, 'name' => DB_NAME,
            'port' => $port ?: ini_get('mysqli.default_port'), 'socket' => $socket ?: (ini_get('mysqli.default_socket') ?: null),
            'flags' => defined('MYSQL_CLIENT_FLAGS') ? MYSQL_CLIENT_FLAGS : 0,
        ]);
    }

    #[\Override]
    public function prefix(): string {
        global $wpdb;
        return $wpdb->prefix;
    }

    #[\Override]
    public function empty_tables(): array {
        return [];
    }

    /**
     * The file wp-config.php, which may also be one folder above.
     */
    private static function config_file(): string {
        $x = ABSPATH . 'wp-config.php';
        return is_file($x) ? $x : dirname(ABSPATH) . '/wp-config.php';
    }

    #[\Override]
    public function config(): array {
        $x = @file_get_contents(self::config_file());
        if ($x === false) {
            throw new problem('read', 'wp-config.php');
        }
        return [
            'address' => untrailingslashit(get_option('home')), 'prefix' => $this->prefix(), 'codepath' => $this->code_dir(), 'wpconfig' => $x,
            'content' => $this->inside(WP_CONTENT_DIR), 'permalinks' => (string) get_option('permalink_structure') !== '',
        ];
    }

    #[\Override]
    public function manifest(): array {
        require ABSPATH . WPINC . '/version.php';
        $db = $this->connect();
        [$family] = $db->family();
        $db->close();
        return [
            'layout' => 'plain', 'datadir' => false, 'dbfamily' => $family, 'dbmin' => $family === 'mariadb' ? '5.5.5' : ($required_mysql_version ?? '5.5.5'),
            'phpmin' => $required_php_version ?? '7.4', 'extensions' => ['mysqli', 'openssl', 'zlib', 'zip', 'mbstring', 'json'],
        ];
    }

    #[\Override]
    public function installer_file(): string {
        return dirname(__DIR__) . '/installer/wordpress.php';
    }

    /**
     * A row of our table as the engine wants it.
     *
     * @param object $r
     */
    private static function record($r): array {
        return ['id' => (int) $r->id] + json_decode($r->data, true);
    }

    // phpcs:disable WordPress.DB -- Our own table: nothing else reads it, and what the engine writes has to be read at once.
    #[\Override]
    public function all(string $type): array {
        global $wpdb;
        $r = [];
        foreach ($wpdb->get_results($wpdb->prepare("SELECT id, data FROM {$this->table()} WHERE type = %s ORDER BY id", $type)) as $x) {
            $r[(int) $x->id] = self::record($x);
        }
        return $r;
    }

    #[\Override]
    public function get(string $type, int $id): ?array {
        global $wpdb;
        $x = $wpdb->get_row($wpdb->prepare("SELECT id, data FROM {$this->table()} WHERE type = %s AND id = %d", $type, $id));
        return $x ? self::record($x) : null;
    }

    #[\Override]
    public function put(string $type, array $data): int {
        global $wpdb;
        $id = $data['id'] ?? 0;
        unset($data['id']);
        $r = ['type' => $type, 'data' => json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE)];
        $ok = $id ? $wpdb->update($this->table(), $r, ['id' => $id]) : $wpdb->insert($this->table(), $r);
        if ($ok === false) {
            throw new problem('unexpected');
        }
        return $id ?: (int) $wpdb->insert_id;
    }

    #[\Override]
    public function forget(string $type, int $id): void {
        global $wpdb;
        $wpdb->delete($this->table(), ['type' => $type, 'id' => $id]);
    }
    // phpcs:enable WordPress.DB

    /**
     * Key for the secrets kept in the database: it comes from wp-config.php.
     */
    private static function key(): string {
        return hash('sha256', 'siteporter|' . wp_salt('auth'), true);
    }

    #[\Override]
    public function seal(string $x): string {
        $iv = random_bytes(12);
        $tag = '';
        return base64_encode($iv . openssl_encrypt($x, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag) . $tag);
    }

    #[\Override]
    public function unseal(string $x): string {
        $x = (string) base64_decode($x, true);
        $y = strlen($x) < 28 ? false
            : openssl_decrypt(substr($x, 12, -16), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($x, 0, 12), substr($x, -16));
        if ($y === false) {
            throw new problem('sealed');
        }
        return $y;
    }

    #[\Override]
    public function admin_emails(): array {
        return array_values(array_filter([(string) get_option('admin_email')]));
    }

    #[\Override]
    public function mail(string $to, string $subject, string $text): bool {
        return (bool) wp_mail($to, $subject, $text);
    }

    #[\Override]
    public function t(string $key, $a = null): string {
        $l = strpos(get_user_locale(), 'it') === 0 ? 'it' : 'en';
        if (!isset(self::$texts[$l])) {
            self::$texts[$l] = require dirname(__DIR__) . "/languages/$l.php";
        }
        $x = self::$texts[$l][$key] ?? "[[$key]]";
        $r = [];
        foreach (is_array($a) ? $a : [] as $k => $v) {
            $r['{$a->' . $k . '}'] = (string) $v;
        }
        return strtr($x, is_array($a) ? $r : ['{$a}' => (string) $a]);
    }

    #[\Override]
    public function timezone(): \DateTimeZone {
        return wp_timezone();
    }

    #[\Override]
    public function date(int $time): string {
        return (string) wp_date(get_option('date_format') . ' ' . get_option('time_format'), $time);
    }

    #[\Override]
    public function log(\Throwable $x): void {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log('Site Porter: ' . get_class($x) . ': ' . $x->getMessage() . ' in ' . $x->getFile() . ':' . $x->getLine());
    }

    #[\Override]
    public function curl_options(): array {
        $o = [CURLOPT_CAINFO => ABSPATH . WPINC . '/certificates/ca-bundle.crt'];
        if (defined('WP_PROXY_HOST') && defined('WP_PROXY_PORT')) {
            $o[CURLOPT_PROXY] = WP_PROXY_HOST . ':' . WP_PROXY_PORT;
            $o[CURLOPT_NOPROXY] = defined('WP_PROXY_BYPASS_HOSTS') ? str_replace(['*', ' '], '', WP_PROXY_BYPASS_HOSTS) : '';
            if (defined('WP_PROXY_USERNAME') && defined('WP_PROXY_PASSWORD')) {
                $o[CURLOPT_PROXYUSERPWD] = WP_PROXY_USERNAME . ':' . WP_PROXY_PASSWORD;
            }
        }
        return $o;
    }

    #[\Override]
    public function oauth_url(): string {
        return admin_url('index.php');
    }
}
