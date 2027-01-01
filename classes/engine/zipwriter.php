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
 * Writes a zip that only grows. PHP's own class copies the whole archive at every step, which is not viable with large sites.
 * The position reached is kept outside: a step that was cut short is repeated from there.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class zipwriter {
    /** Most entries in one archive, below the limit of the plain zip format. */
    const MAXENTRIES = 65000;

    /** @var resource The archive. */
    private $zip;

    /** @var resource The index, appended at the end. */
    private $index;

    /** @var int */
    private $at;

    /** @var int */
    private $indexat;

    /** @var int */
    private $count;

    /**
     * Opens or resumes an archive.
     *
     * @param string $file
     * @param array $at What at() gave, or an empty array.
     */
    public function __construct(string $file, array $at) {
        [$this->at, $this->indexat, $this->count] = $at ?: [0, 0, 0];
        $this->zip = self::resume($file, $this->at);
        $this->index = self::resume("$file.index", $this->indexat);
    }

    /**
     * Opens a file at a known position, dropping what an interrupted step left after it.
     *
     * @param string $file
     * @param int $at
     * @return resource
     */
    private static function resume(string $file, int $at) {
        $h = @fopen($file, 'c+b');
        if (!$h || fstat($h)['size'] < $at || !ftruncate($h, $at) || fseek($h, $at) !== 0) {
            throw new problem('write', basename($file));
        }
        return $h;
    }

    /**
     * Writes everything or complains.
     *
     * @param resource $h
     * @param string $x
     */
    private static function write($h, string $x): int {
        $n = strlen($x);
        for ($i = 0; $i < $n; $i += $w) {
            $w = @fwrite($h, $i ? substr($x, $i) : $x);
            if (!$w) {
                throw new problem('space');
            }
        }
        return $n;
    }

    /**
     * Adds an entry.
     *
     * @param string $name
     * @param string $data
     * @param bool $compress
     * @param int $time
     */
    public function add(string $name, string $data, bool $compress, int $time = 0): void {
        $size = strlen($data);
        $crc = crc32($data);
        $method = 0;
        if ($compress && $size > 100) {
            $z = gzdeflate($data, 6);
            if (strlen($z) < $size) {
                $data = $z;
                $method = 8;
            }
        }
        $t = getdate($time ?: 315532800);
        $y = max(1980, $t['year']);
        $time = ($t['hours'] << 11) | ($t['minutes'] << 5) | ($t['seconds'] >> 1);
        $date = (($y - 1980) << 9) | ($t['mon'] << 5) | $t['mday'];
        // Bit 11 of the flags says that names are in UTF-8.
        $flags = preg_match('//u', $name) ? 0x800 : 0;
        $common = pack('vvvvVVVvv', $flags, $method, $time, $date, $crc, strlen($data), $size, strlen($name), 0);
        $offset = $this->at;
        $this->at += self::write($this->zip, "PK\x03\x04" . pack('v', 20) . $common . $name . $data);
        $this->indexat += self::write(
            $this->index,
            "PK\x01\x02" . pack('vv', 0x0314, 20) . $common . pack('vvvVV', 0, 0, 0, 0100640 << 16, $offset) . $name
        );
        $this->count++;
    }

    /**
     * Position to resume from.
     */
    public function at(): array {
        return [$this->at, $this->indexat, $this->count];
    }

    /**
     * Bytes written.
     */
    public function size(): int {
        return $this->at + $this->indexat;
    }

    /**
     * Number of entries.
     */
    public function count(): int {
        return $this->count;
    }

    /**
     * Makes sure what was written is on disk before the position is saved.
     */
    public function flush(): void {
        if (!fflush($this->zip) || !fflush($this->index)) {
            throw new problem('space');
        }
    }

    /**
     * Appends the index and closes. The separate index stays, in case this step has to be repeated.
     */
    public function finish(): void {
        rewind($this->index);
        $start = $this->at;
        while (!feof($this->index)) {
            $x = (string) fread($this->index, 1 << 20);
            if ($x !== '') {
                self::write($this->zip, $x);
            }
        }
        $n = $this->count;
        self::write($this->zip, "PK\x05\x06" . pack('vvvvVVv', 0, 0, $n, $n, $this->indexat, $start, 0));
        if (!fflush($this->zip)) {
            throw new problem('space');
        }
        $this->close();
    }

    /**
     * Closes the files.
     */
    public function close(): void {
        fclose($this->zip);
        fclose($this->index);
    }
}
