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

namespace SitePorter\Engine\destination;

use SitePorter\Engine\problem;

/**
 * FTP and FTPS. The file grows as ".part" and takes its real name only when it is whole.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ftp extends destination {
    /** @var resource|\CurlHandle|null */
    private $h = null;

    /**
     * Runs a request in the chosen folder.
     *
     * @param string $name
     * @param array $o
     * @param bool $complain
     */
    private function call(string $name, array $o, bool $complain = true): bool {
        if (!$this->h) {
            $this->h = curl_init();
        }
        curl_reset($this->h);
        $s = $this->field('security');
        $folder = implode('/', array_map('rawurlencode', explode('/', ltrim($this->folder() . '/', '/'))));
        $port = (int) ($this->field('port') ?: ($s === 'implicit' ? 990 : 21));
        $url = ($s === 'implicit' ? 'ftps' : 'ftp') . '://' . $this->field('server') . ":$port/$folder" . rawurlencode($name);
        curl_setopt_array($this->h, $o + [
            CURLOPT_URL => $url, CURLOPT_USERNAME => $this->field('user'), CURLOPT_PASSWORD => (string) $this->data['password'],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 120,
            CURLOPT_USE_SSL => $s === 'none' ? CURLUSESSL_NONE : CURLUSESSL_ALL, CURLOPT_PROTOCOLS => CURLPROTO_FTP | CURLPROTO_FTPS,
            CURLOPT_FTP_CREATE_MISSING_DIRS => CURLFTP_CREATE_DIR, CURLOPT_FTP_SKIP_PASV_IP => true,
        ]);
        if (curl_exec($this->h) !== false) {
            return true;
        }
        if (!$complain) {
            return false;
        }
        $n = curl_errno($this->h);
        $keys = [
            6 => 'ftpsilent', 7 => 'ftpsilent', 28 => 'ftpsilent', 9 => 'folder', 51 => 'ftpcertificate', 60 => 'ftpcertificate',
            35 => 'ftpssl', 64 => 'ftpssl', 67 => 'ftplogin', 25 => 'refused', 55 => 'refused', 70 => 'refused',
        ];
        throw new problem($keys[$n] ?? 'ftpother', curl_strerror($n));
    }

    /**
     * Size of a remote file, -1 if it is not there.
     *
     * @param string $name
     */
    private function size(string $name): int {
        $ok = $this->call($name, [CURLOPT_NOBODY => true, CURLOPT_HEADER => false], false);
        if (!$ok && !in_array(curl_errno($this->h), [78, 9, 19], true)) {
            $this->call($name, [CURLOPT_NOBODY => true]); // A real error: this time it says which one.
        }
        return $ok ? (int) curl_getinfo($this->h, CURLINFO_CONTENT_LENGTH_DOWNLOAD) : -1;
    }

    #[\Override]
    public function piece(string $file, string $name, array $c): array {
        $total = filesize($file);
        $at = $c ? $this->size("$name.part") : 0;
        if ($at < 0 || $at > $total) {
            $at = 0;
        }
        $x = $this->read($file, $at);
        if ($x !== '') {
            $m = fopen('php://temp', 'w+b');
            fwrite($m, $x);
            rewind($m);
            $this->call("$name.part", [
                CURLOPT_UPLOAD => true, CURLOPT_INFILE => $m, CURLOPT_INFILESIZE => strlen($x), CURLOPT_APPEND => $at > 0,
            ]);
            fclose($m);
        }
        if ($at + strlen($x) < $total) {
            return ['started' => 1];
        }
        if ($this->size("$name.part") !== $total) {
            throw new problem('notcomplete');
        }
        $this->command(["RNFR $name.part", "RNTO $name"]);
        return ['done' => $name];
    }

    /**
     * Commands, sent after entering the folder.
     *
     * @param string[] $x
     */
    private function command(array $x): void {
        $this->call('', [CURLOPT_POSTQUOTE => $x, CURLOPT_NOBODY => true]);
    }

    #[\Override]
    public function delete(string $remote): void {
        if ($this->size($remote) >= 0) {
            $this->command(["DELE $remote"]);
        }
    }

    #[\Override]
    public function cancel(string $name, array $c): void {
        $this->delete("$name.part");
    }
}
