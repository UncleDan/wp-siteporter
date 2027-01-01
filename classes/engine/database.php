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

namespace SitePorter\Engine;

/**
 * Connection that always complains with an exception, whatever the site has chosen for its own.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class database extends \mysqli {
    /**
     * Opens a connection in utf8mb4.
     *
     * @param array $c host, user, password, name, port, socket, flags.
     */
    public static function open(array $c): self {
        $d = new self();
        $d->options(MYSQLI_OPT_CONNECT_TIMEOUT, 15);
        try {
            $ok = @$d->real_connect($c['host'], $c['user'], $c['password'], $c['name'], (int) $c['port'], $c['socket'], $c['flags'] ?? 0);
        } catch (\mysqli_sql_exception $x) {
            $ok = false;
        }
        if (!$ok) {
            throw new problem('dbconnect');
        }
        $d->set_charset('utf8mb4');
        $d->query("SET SESSION sql_mode = ''");
        return $d;
    }

    /**
     * Query.
     *
     * @param string $query
     * @param int $mode
     * @return \mysqli_result|bool
     */
    #[\ReturnTypeWillChange]
    public function query($query, $mode = MYSQLI_STORE_RESULT) {
        $r = parent::query($query, $mode);
        if ($r === false) {
            throw new \mysqli_sql_exception($this->error, $this->errno);
        }
        return $r;
    }

    /**
     * Family and version, as ["mariadb", "11.8"].
     */
    public function family(): array {
        $v = (string) $this->query('SELECT VERSION()')->fetch_row()[0];
        preg_match('/(\d+\.\d+)\.\d+(?=-mariadb)|^(\d+\.\d+)/i', $v, $m);
        return [stripos($v, 'mariadb') !== false ? 'mariadb' : 'mysql', end($m)];
    }
}
