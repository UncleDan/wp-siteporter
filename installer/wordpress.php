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

/**
 * Part of the installer that knows WordPress. It goes into the file downloaded with each package; here it does nothing.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignoreFile
defined('ABSPATH') || exit;
// BEGIN
// ---------------------------------------------------------------- WordPress.
function site_name() {
    return 'WordPress';
}
function site_texts() {
    return array(
        'copy_help' => array('No emails are sent, search engines are kept out, the scheduled work is off, backups are suspended and their access data are not carried over.', 'Le email non partono, i motori di ricerca restano fuori, le attività pianificate sono spente, i backup sono sospesi e i loro dati di accesso non vengono riportati.'),
        'replace_help' => array('Scheduled posts, emails and backups start here too: turn off the old site first.', 'Articoli programmati, email e backup partono anche qui: spegni prima il vecchio sito.'),
        'n_copy' => array('Being a test copy, its scheduled work is off and its emails are blocked. To make it the real site delete this file, and the line DISABLE_WP_CRON in wp-config.php:', 'Essendo una copia di prova, le attività pianificate sono spente e le email bloccate. Per farla diventare il sito vero elimina questo file, e la riga DISABLE_WP_CRON in wp-config.php:'),
        'n_permalinks' => array('This server does not accept rewrite rules in .htaccess: if the inner pages are not found, in Settings, Permalinks choose "Plain", or ask the provider.', 'Questo server non accetta regole di riscrittura in .htaccess: se le pagine interne non si trovano, in Impostazioni, Permalink scegli "Semplice", oppure chiedi al fornitore.'),
    );
}
function site_login() {
    return '?siteporter=ready';
}
function site_login_mark() {
    return 'Site Porter: ready';
}
function site_checks() {
    return array();
}
/** What to do with a text column when the address changes. The guid of a post is an identifier, and never changes. */
function site_replaces($table, $column) {
    return $table === 'siteporter' || $column === 'guid' || $column === 'user_pass' ? 'text' : 'replace';
}
function site_rules($P, $c, $rules) {
    if (!$rules) {
        return '';
    }
    $b = rtrim($c['web'], '/') . '/';
    return "# BEGIN WordPress\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]\nRewriteBase $b\n"
        . "RewriteRule ^index\\.php$ - [L]\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule . {$b}index.php [L]\n</IfModule>\n# END WordPress\n";
}
/**
 * Changes the value of a constant in the text of wp-config.php, wherever its define() is. False if there is none.
 */
function set_constant(&$s, $name, $value) {
    $t = token_get_all($s);
    $o = '';
    $found = false;
    for ($i = 0, $n = count($t); $i < $n; $i++) {
        $x = is_array($t[$i]) ? $t[$i][1] : $t[$i];
        $o .= $x;
        if (!is_array($t[$i]) || strtolower(ltrim($x, '\\')) !== 'define') {
            continue;
        }
        // define ( 'NAME' , value up to the closing bracket
        $k = $i + 1;
        $skip = function () use (&$k, $t, $n) {
            $y = '';
            while ($k < $n && is_array($t[$k]) && in_array($t[$k][0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true)) {
                $y .= $t[$k++][1];
            }
            return $y;
        };
        $y = $skip();
        if ($k >= $n || $t[$k] !== '(') {
            continue;
        }
        $y .= $t[$k++] . $skip();
        if ($k >= $n || !is_array($t[$k]) || $t[$k][0] !== T_CONSTANT_ENCAPSED_STRING || substr($t[$k][1], 1, -1) !== $name) {
            continue;
        }
        $y .= $t[$k++][1] . $skip();
        if ($k >= $n || $t[$k] !== ',') {
            continue;
        }
        $y .= $t[$k++] . ' ' . $value;
        for ($depth = 0; $k < $n; $k++) {
            if (in_array($t[$k], array('(', '[', '{'), true)) {
                $depth++;
            } else if (in_array($t[$k], array(')', ']', '}'), true) && $depth-- === 0) {
                break;
            }
        }
        $o .= $y;
        $i = $k - 1;
        $found = true;
    }
    if ($found) {
        $s = $o;
    }
    return $found;
}
/**
 * Writes wp-config.php and adjusts the database. Gives the notes for the last page.
 */
function site_settings($P, $c, $cfg, $d, $dir, $rules) {
    $p = $cfg['prefix'];
    $b = $c['db'];
    $s = str_replace($cfg['codepath'] . '/', root() . '/', $cfg['wpconfig']);
    $v = function ($x) {
        return var_export((string) $x, true);
    };
    $host = $b['socket'] !== '' ? 'localhost:' . $b['socket'] : (strpos($b['host'], ':') !== false ? '[' . trim($b['host'], '[]') . ']' : $b['host']) . ($b['port'] === 3306 ? '' : ':' . $b['port']);
    $new = '';
    foreach (array('DB_NAME' => $b['name'], 'DB_USER' => $b['user'], 'DB_PASSWORD' => $b['password'], 'DB_HOST' => $host) as $k => $x) {
        if (!set_constant($s, $k, $v($x))) {
            $new .= "define('$k', " . $v($x) . ");\n";
        }
    }
    foreach (array('WP_HOME', 'WP_SITEURL') as $k) {
        set_constant($s, $k, $v($c['address']));
    }
    if ($c['copy'] && !set_constant($s, 'DISABLE_WP_CRON', 'true')) {
        $new .= "define('DISABLE_WP_CRON', true); // This is a test copy.\n";
    }
    if ($new !== '') {
        $s = preg_replace_callback('/^\s*<\?php\b[ \t]*\R?/', function ($m) use ($new) {
            return "<?php\n" . $new;
        }, $s, 1);
    }
    write_file("$dir/wp-config.php", $s, 0640);

    $set = function ($name, $value) use ($d, $p) {
        $d->query('UPDATE ' . q($p . 'options') . " SET option_value = '" . $d->real_escape_string($value) . "' WHERE option_name = '$name'");
    };
    // The packages have stayed on the old server.
    $d->query('DELETE FROM ' . q($p . 'options') . " WHERE option_name = 'siteporter_folder'");
    $t = q($p . 'siteporter');
    $d->query("DELETE FROM $t WHERE type IN ('run', 'log')");
    $n = array();
    if ($c['copy']) {
        foreach ($d->query("SELECT id, type, data FROM $t WHERE type IN ('plan', 'destination')")->fetch_all() as $x) {
            $y = json_decode($x[2], true);
            $y = ($x[1] === 'plan' ? array('active' => false, 'next' => null) : array('data' => '', 'tested' => 0, 'error' => null)) + $y;
            $d->query("UPDATE $t SET data = '" . $d->real_escape_string(json_encode($y)) . "' WHERE id = " . (int) $x[0]);
        }
        $set('blog_public', '0');
        $f = $cfg['content'] . '/mu-plugins/siteporter-test-copy.php';
        make_dir(dirname("$dir/$f"), 0755);
        write_file("$dir/$f", <<<'X'
<?php
/**
 * Plugin Name: Site Porter: test copy
 * Description: This site is a test copy: no emails leave, and search engines are kept out. Delete this file if it becomes the real site.
 */
defined('ABSPATH') || exit;
add_filter('pre_wp_mail', '__return_true', PHP_INT_MAX);
add_filter('pre_option_blog_public', '__return_zero', PHP_INT_MAX);
add_action('admin_notices', function () {
    echo '<div class="notice notice-info"><p>' . (strpos(get_user_locale(), 'it') === 0 ? 'Questo sito è una copia di prova: le email non partono.' : 'This site is a test copy: no emails are sent.') . '</p></div>';
});
X
        , 0644);
        $n[] = array(t('n_copy'), $f);
    }
    if (!$rules && $cfg['permalinks']) {
        $n[] = array(t('n_permalinks'));
    }
    return $n;
}
