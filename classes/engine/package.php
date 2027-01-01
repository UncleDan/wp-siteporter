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
 * Creates a package: one or more zip archives and the installer that puts them on a new server.
 *
 * The code of the site goes in the archives as it is. Database, uploaded files and configuration are always encrypted.
 * The work is done in short steps, because on shared hosting a request does not last long: every step starts from the
 * last position saved, so one that was cut short is simply repeated.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class package {
    /** Size of a chunk of database or files, before compression. */
    const CHUNK = 4194304;

    /** Code files larger than this travel as private files, in several chunks. */
    const BIGCODE = 8388608;

    /** How many times the database is read again before giving up. */
    const TRIES = 3;

    /** @var platform */
    private $platform;

    /** @var array State, saved after every step. */
    private $s;

    /** @var string Folder of this package. */
    private $dir;

    /** @var string|null Encryption key. */
    private $key;

    /** @var zipwriter|null */
    private $zip = null;

    /**
     * Opens a package.
     *
     * @param platform $platform
     * @param string $id
     * @param string|null $key Needed only to go on with the work.
     */
    public function __construct(platform $platform, string $id, ?string $key = null) {
        $this->platform = $platform;
        $this->dir = self::dir($platform, $id);
        $this->key = $key;
        $s = json_decode((string) @file_get_contents("$this->dir/state.json"), true);
        if (!$s) {
            throw new problem('gone');
        }
        $this->s = $s;
    }

    /**
     * Folder of a package.
     *
     * @param platform $platform
     * @param string $id
     */
    public static function dir(platform $platform, string $id): string {
        if (!preg_match('/^[0-9a-f]{16}$/D', $id)) {
            throw new problem('gone');
        }
        return rtrim($platform->work_dir(), '/') . '/' . $id;
    }

    /**
     * Prepares a new package and gives its id.
     *
     * @param platform $platform
     * @param string $kind "transfer" or "backup".
     * @param array $keys Salt and hash of the password, from crypt::keys().
     * @param int $partsize Largest size of an archive, in bytes.
     */
    public static function create(platform $platform, string $kind, array $keys, int $partsize): string {
        $platform->check();
        $id = bin2hex(random_bytes(8));
        $dir = self::dir($platform, $id);
        if (!@mkdir($dir, 0750, true)) {
            throw new problem('write', basename($dir));
        }
        $when = (new \DateTimeImmutable('@' . $platform->now()))->setTimezone($platform->timezone());
        $s = [
            'id' => $id,
            'kind' => $kind,
            'created' => $platform->now(),
            'name' => 'siteporter-' . $platform->id() . "-$kind" . $when->format('-Ymd-His-') . substr($id, 0, 7),
            'salt' => $keys['salt'],
            'hash' => $keys['hash'],
            'partsize' => max(10485760, $partsize),
            'phase' => 'list',
            'at' => [],
            'parts' => [],
            'chunks' => ['code' => 0, 'db' => 0, 'file' => 0],
            'missing' => [],
            'missingcount' => 0,
            'raw' => 0,
        ];
        file_put_contents("$dir/state.json", json_encode($s));
        return $id;
    }

    /**
     * Current state.
     */
    public function state(): array {
        return $this->s;
    }

    /**
     * True when it can be downloaded.
     */
    public function ready(): bool {
        return $this->s['phase'] === 'ready';
    }

    /**
     * Files of a finished package, as [path, name]. The installer gets .txt so that a public folder cannot run it.
     *
     * @return array[]
     */
    public function files(): array {
        $l = [];
        foreach ($this->s['parts'] as $i => $p) {
            $l[] = [$this->part($i), $p['name']];
        }
        $l[] = ["$this->dir/installer.txt", $this->s['name'] . '-installer.php.txt'];
        return $l;
    }

    /**
     * Size of the archives.
     */
    public function bytes(): int {
        return array_sum(array_column($this->s['parts'], 'bytes'));
    }

    /**
     * Deletes a package from this server.
     *
     * @param platform $platform
     * @param string $id
     */
    public static function delete(platform $platform, string $id): void {
        $d = self::dir($platform, $id);
        foreach (glob("$d/*") ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($d);
    }

    /**
     * Path of an archive.
     *
     * @param int $i
     */
    private function part(int $i): string {
        return sprintf('%s/part%02d.zip', $this->dir, $i + 1);
    }

    /**
     * Saves the position reached.
     */
    private function save(): void {
        if ($this->zip) {
            $this->zip->flush();
            $this->s['at'] = $this->zip->at();
        }
        $f = "$this->dir/state.json";
        if (@file_put_contents("$f.new", json_encode($this->s, JSON_INVALID_UTF8_SUBSTITUTE)) === false || !@rename("$f.new", $f)) {
            throw new problem('space');
        }
    }

    /**
     * Adds an entry to the current archive, and starts another one when it is full.
     *
     * @param string $name
     * @param string $data
     * @param bool $compress
     * @param int $time
     */
    private function add(string $name, string $data, bool $compress, int $time = 0): void {
        $z = $this->zip;
        if ($z && $z->count() && ($z->size() + strlen($data) > $this->s['partsize'] || $z->count() >= zipwriter::MAXENTRIES)) {
            $this->end_part();
        }
        if (!$this->zip) {
            $this->zip = new zipwriter($this->part(count($this->s['parts'])), $this->s['at']);
        }
        $this->zip->add($name, $data, $compress, $time);
    }

    /**
     * Closes the current archive.
     */
    private function end_part(): void {
        $f = $this->part(count($this->s['parts']));
        $n = $this->zip->count();
        $this->zip->finish();
        $this->zip = null;
        clearstatcache(true, $f);
        $this->s['parts'][] = ['entries' => $n, 'bytes' => filesize($f)];
        $this->s['at'] = [];
    }

    /**
     * Encrypts a chunk and adds it.
     *
     * @param string $type
     * @param array $x
     * @param int $level
     */
    private function chunk(string $type, array $x, int $level): void {
        $n = ++$this->s['chunks'][$type];
        $name = sprintf('%s-%06d', $type, $n);
        $this->add("data/$name", crypt::close($x, $this->key, $this->s['id'], $name, $level), false);
    }

    /**
     * Works for a few seconds. Returns true when the package is ready.
     *
     * @param float $end When to stop, as a microtime.
     */
    public function advance(float $end): bool {
        if ($this->ready()) {
            return true;
        }
        if (strlen((string) $this->key) !== 32) {
            throw new problem('nokey');
        }
        $steps = [
            'list' => 'step_list', 'code' => 'step_code', 'database' => 'step_database',
            'scan' => 'step_scan', 'files' => 'step_files', 'config' => 'step_config', 'sums' => 'step_sums',
        ];
        do {
            if (!empty($this->s['at']) && !$this->zip) {
                $this->zip = new zipwriter($this->part(count($this->s['parts'])), $this->s['at']);
            }
            $this->{$steps[$this->s['phase']]}();
            $this->save();
        } while (!$this->ready() && microtime(true) < $end);
        if ($this->zip) {
            $this->zip->close();
            $this->zip = null;
        }
        return $this->ready();
    }

    /**
     * Lists the code.
     */
    private function step_list(): void {
        $h = fopen("$this->dir/code.list", 'wb');
        $big = fopen("$this->dir/big.list", 'wb');
        $root = $this->platform->code_dir();
        $n = 0;
        foreach ($this->platform->code_files() as $f) {
            if (preg_match('/[\n\t]/', $f)) {
                $this->missing($f);
                continue;
            }
            $ok = fwrite(@filesize("$root/$f") > self::BIGCODE ? $big : $h, "$f\n");
            if (!$ok) {
                throw new problem('space');
            }
            $n++;
        }
        fclose($h);
        fclose($big);
        $this->s = ['phase' => 'code', 'line' => 0, 'total' => max(1, $n)] + $this->s;
    }

    /**
     * Adds some files of the code.
     */
    private function step_code(): void {
        $h = fopen("$this->dir/code.list", 'rb');
        fseek($h, $this->s['line']);
        $root = $this->platform->code_dir();
        for ($i = 0, $weight = 0; $i < 500 && $weight < 20000000; $i++) {
            $l = fgets($h);
            if ($l === false) {
                $this->s['phase'] = 'database';
                $this->s['tries'] = 0;
                break;
            }
            $n = substr($l, 0, -1);
            $x = @file_get_contents("$root/$n");
            if ($x === false) {
                clearstatcache();
                if (!file_exists("$root/$n")) {
                    continue; // Deleted in the meantime.
                }
                throw new problem('read', $n);
            }
            $weight += strlen($x);
            $this->add("site/$n", $x, true, (int) @filemtime("$root/$n"));
            $this->s['chunks']['code']++;
            $this->s['raw'] += strlen($x);
        }
        if ($this->s['phase'] === 'code') {
            $this->s['line'] = ftell($h);
        }
        fclose($h);
    }

    /**
     * Notes a file that could not be included.
     *
     * @param string $name
     */
    private function missing(string $name): void {
        $this->s['missingcount']++;
        if (count($this->s['missing']) < 50) {
            $this->s['missing'][] = $name;
        }
    }

    /**
     * The whole database in one consistent snapshot. This is the only step that cannot be divided.
     */
    private function step_database(): void {
        if (++$this->s['tries'] > self::TRIES) {
            throw new problem('dbinterrupted');
        }
        $this->save();
        $db = $this->platform->connect();
        $db->query('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $db->query('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        $tables = $this->tables($db);
        $empty = $this->platform->empty_tables();
        $prefix = strlen($this->platform->prefix());
        foreach ($tables as $t => $info) {
            if (!in_array(substr($t, $prefix), $empty, true)) {
                $tables[$t]['rows'] = $this->rows($db, $t, array_keys($info['columns']));
            }
        }
        $h = fopen("$this->dir/wanted.list", 'wb');
        foreach ($this->platform->wanted_files($db) as $x) {
            fwrite($h, "$x\n");
        }
        fclose($h);
        $db->query('ROLLBACK');
        $db->close();
        $x = crypt::close($tables, $this->key, $this->s['id'], 'tables');
        if (file_put_contents("$this->dir/tables", $x) !== strlen($x)) {
            throw new problem('space');
        }
        $this->s['phase'] = 'scan';
    }

    /**
     * Structure of the tables.
     *
     * @param \mysqli $db
     * @return array[]
     */
    private function tables(\mysqli $db): array {
        $like = $db->real_escape_string(addcslashes($this->platform->prefix(), '_%\\')) . '%';
        $tables = [];
        $r = $db->query("SELECT table_name AS t FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' AND table_name LIKE '$like' ORDER BY table_name");
        foreach ($r->fetch_all(MYSQLI_ASSOC) as $x) {
            $create = $db->query('SHOW CREATE TABLE ' . self::quote($x['t']))->fetch_row()[1];
            $tables[$x['t']] = ['create' => $create, 'rows' => 0, 'columns' => []];
        }
        $r = $db->query("SELECT table_name AS t, column_name AS c, data_type AS d, extra AS e, character_maximum_length AS m
            FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name LIKE '$like' ORDER BY table_name, ordinal_position");
        foreach ($r->fetch_all(MYSQLI_ASSOC) as $x) {
            if (!isset($tables[$x['t']]) || preg_match('/(STORED|VIRTUAL|PERSISTENT) GENERATED/i', (string) $x['e'])) {
                continue;
            }
            $d = strtolower($x['d']);
            $kind = 'other';
            if (preg_match('/blob|binary|geometry|point|linestring|polygon/', $d)) {
                $kind = 'binary';
            } else if ($d === 'bit') {
                $kind = 'bit';
            } else if (preg_match('/char|text|json/', $d)) {
                $kind = 'text';
            }
            $max = strpos($d, 'char') !== false ? (int) $x['m'] : 0;
            $tables[$x['t']]['columns'][$x['c']] = [$kind, $max];
        }
        if (!$tables) {
            throw new problem('notables');
        }
        return $tables;
    }

    /**
     * Name for an SQL statement.
     *
     * @param string $x
     */
    private static function quote(string $x): string {
        return '`' . str_replace('`', '``', $x) . '`';
    }

    /**
     * Writes the rows of a table and counts them.
     *
     * @param \mysqli $db
     * @param string $table
     * @param string[] $columns
     */
    private function rows(\mysqli $db, string $table, array $columns): int {
        $r = $db->query(
            'SELECT ' . implode(',', array_map([self::class, 'quote'], $columns)) . ' FROM ' . self::quote($table),
            MYSQLI_USE_RESULT
        );
        $rows = [];
        $weight = 0;
        $n = 0;
        while ($x = $r->fetch_row()) {
            $rows[] = $x;
            $n++;
            foreach ($x as $v) {
                $weight += strlen((string) $v) + 24;
            }
            if ($weight > self::CHUNK) {
                $this->chunk('db', ['t' => $table, 'r' => $rows], 6);
                $rows = [];
                $weight = 0;
            }
        }
        $error = $db->errno;
        $r->close();
        if ($error) {
            throw new \mysqli_sql_exception('The database interrupted the reading of ' . $table, $error); // Or some rows would be missing.
        }
        if ($rows) {
            $this->chunk('db', ['t' => $table, 'r' => $rows], 6);
        }
        return $n;
    }

    /**
     * Lists the private files. It comes after the database: no row can refer to a file added later.
     */
    private function step_scan(): void {
        $h = fopen("$this->dir/file.list", 'wb');
        $bytes = 0;
        $root = $this->platform->code_dir();
        foreach (array_filter(explode("\n", (string) file_get_contents("$this->dir/big.list"))) as $f) {
            fwrite($h, "code\t$f\t$root/$f\n");
            $bytes += (int) @filesize("$root/$f");
        }
        $wanted = array_filter(explode("\n", (string) file_get_contents("$this->dir/wanted.list")));
        foreach (
            $this->platform->private_files($wanted, function ($x) {
                $this->missing($x);
            }) as [$r, $n, $f]
        ) {
            if (preg_match('/[\n\t]/', "$n$f")) {
                $this->missing($n);
                continue;
            }
            if (!fwrite($h, "$r\t$n\t$f\n")) {
                throw new problem('space');
            }
            $bytes += (int) @filesize($f);
        }
        fclose($h);
        $this->s = ['phase' => 'files', 'line' => 0, 'inside' => 0, 'total' => max(1, $bytes), 'done' => 0] + $this->s;
    }

    /**
     * One chunk of private files. A large file takes several of them.
     */
    private function step_files(): void {
        $h = fopen("$this->dir/file.list", 'rb');
        fseek($h, $this->s['line']);
        $items = [];
        $weight = 0;
        while ($weight < self::CHUNK) {
            $l = fgets($h);
            if ($l === false) {
                $this->s['phase'] = 'config';
                break;
            }
            [$root, $name, $file] = explode("\t", substr($l, 0, -1));
            $f = @fopen($file, 'rb');
            if (!$f) {
                clearstatcache();
                if (file_exists($file)) {
                    throw new problem('read', $name);
                }
                $this->missing($name);
                $this->s['line'] = ftell($h);
                $this->s['inside'] = 0;
                continue;
            }
            fseek($f, $this->s['inside']);
            $x = (string) stream_get_contents($f, self::CHUNK - $weight);
            $items[] = ['r' => $root, 'n' => $name, 'o' => $this->s['inside'], 'd' => $x];
            $weight += strlen($x) + 300;
            $this->s['inside'] += strlen($x);
            $this->s['done'] += strlen($x);
            $this->s['raw'] += strlen($x);
            if ($x === '' || $this->s['inside'] >= fstat($f)['size']) {
                $this->s['line'] = ftell($h);
                $this->s['inside'] = 0;
            }
            fclose($f);
        }
        fclose($h);
        if ($items) {
            $this->chunk('file', $items, 1);
        }
    }

    /**
     * Structure of the database and configuration, in the last archive.
     */
    private function step_config(): void {
        $x = (string) file_get_contents("$this->dir/tables");
        $x = ['tables' => crypt::open($x, $this->key, $this->s['id'], 'tables'), 'config' => $this->platform->config()];
        $this->add('data/config', crypt::close($x, $this->key, $this->s['id'], 'config'), false);
        $this->end_part();
        $this->s['phase'] = 'sums';
    }

    /**
     * Checksum of one archive; after the last one, the installer.
     */
    private function step_sums(): void {
        $many = count($this->s['parts']) > 1;
        foreach ($this->s['parts'] as $i => $p) {
            if (!isset($p['sha256'])) {
                $this->s['parts'][$i]['name'] = $this->s['name'] . ($many ? sprintf('.part%02d', $i + 1) : '') . '.zip';
                $this->s['parts'][$i]['sha256'] = hash_file('sha256', $this->part($i));
                return;
            }
        }
        $s = $this->s;
        $data = [
            'id' => $s['id'], 'kind' => $s['kind'], 'platform' => $this->platform->id(), 'made' => $this->platform->version(),
            'created' => $s['created'], 'name' => $s['name'], 'parts' => $s['parts'], 'chunks' => $s['chunks'],
            'hash' => $s['hash'], 'salt' => $s['salt'], 'rounds' => crypt::ROUNDS, 'raw' => $s['raw'], 'missing' => $s['missingcount'],
            'phpfrom' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        ] + $this->platform->manifest();
        file_put_contents("$this->dir/installer.txt", self::installer($data, $this->platform->installer_file()));
        foreach (['code.list', 'big.list', 'wanted.list', 'file.list', 'tables'] as $f) {
            @unlink("$this->dir/$f");
        }
        foreach (glob("$this->dir/*.index") ?: [] as $f) {
            @unlink($f);
        }
        $this->s['phase'] = 'ready';
    }

    /**
     * Puts together the installer: common part, platform part, data of the package.
     *
     * @param array $data
     * @param string $platformfile
     */
    public static function installer(array $data, string $platformfile): string {
        $x = (string) file_get_contents(__DIR__ . '/installer.php.tpl');
        $p = preg_replace('~^<\?php.*?// BEGIN\n~s', '', (string) file_get_contents($platformfile));
        $x = str_replace(['/*PLATFORM*/', '/*DATA*/array()/*END*/'], [$p, var_export($data, true)], $x, $n);
        if ($n !== 2) {
            throw new \LogicException('Invalid installer template.');
        }
        return $x;
    }

    /**
     * How far the work has come, from 0 to 100.
     */
    public function percent(): int {
        $s = $this->s;
        switch ($s['phase']) {
            case 'list':
                return 0;
            case 'code':
                return (int) (30 * min(1, $s['chunks']['code'] / $s['total']));
            case 'database':
            case 'scan':
                return 32;
            case 'files':
                return 40 + (int) (50 * min(1, $s['done'] / $s['total']));
            case 'ready':
                return 100;
        }
        return 92;
    }
}
