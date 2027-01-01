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

use SitePorter\phpseclib3\Crypt\PublicKeyLoader;
use SitePorter\phpseclib3\Net\SFTP as client;
use SitePorter\Engine\libraries;
use SitePorter\Engine\problem;

/**
 * SFTP with password or key. The first test notes the fingerprint of the server; if it changes later, nothing is sent.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sftp extends destination {
    /** @var client|null */
    private $s = null;

    /**
     * Connects.
     *
     * @param bool $first Whether an unknown fingerprint is accepted.
     */
    private function connect(bool $first = false): client {
        if ($this->s) {
            return $this->s;
        }
        libraries::load();
        $s = new client($this->field('server'), (int) ($this->field('port') ?: 22), 15);
        $s->setTimeout(60);
        try {
            $k = $s->getServerPublicHostKey();
        } catch (\Throwable $x) {
            $k = false;
        }
        if (!$k) {
            throw new problem('sftpsilent');
        }
        $print = 'SHA256:' . rtrim(base64_encode(hash('sha256', base64_decode(explode(' ', $k)[1] ?? ''), true)), '=');
        $known = $this->field('fingerprint');
        if ($known === '' && !$first) {
            throw new problem('sftpuntested');
        }
        if ($known !== '' && !hash_equals($known, $print)) {
            throw new problem('sftpchanged');
        }
        $c = (string) $this->data['password'];
        try {
            if ($this->field('privatekey') !== '') {
                $k = PublicKeyLoader::load($this->field('privatekey'), $c !== '' ? $c : false);
                if ($c !== '') {
                    // Opening a protected key takes seconds: only the first time. Here it is encrypted with the key of the site.
                    $this->remember(['privatekey' => $k->withPassword(false)->toString('PKCS8'), 'password' => '']);
                }
                $c = $k;
            }
        } catch (\Throwable $x) {
            throw new problem('sftpkey');
        }
        try {
            $ok = $s->login($this->field('user'), $c);
        } catch (\Throwable $x) {
            $ok = false;
        }
        if (!$ok) {
            throw new problem('sftplogin');
        }
        if ($known === '') {
            $this->remember(['fingerprint' => $print]);
        }
        $d = $this->folder();
        if ($d !== '' && !$s->is_dir($d) && !$s->mkdir($d, 0700, true)) {
            throw new problem('folder');
        }
        $this->s = $s;
        return $s;
    }

    /**
     * Full remote path.
     *
     * @param string $n
     */
    private function path(string $n): string {
        $d = $this->folder();
        return $d !== '' ? "$d/$n" : $n;
    }

    #[\Override]
    public function test(): void {
        $this->connect(true);
        parent::test();
    }

    #[\Override]
    public function piece(string $file, string $name, array $c): array {
        $s = $this->connect();
        $p = $this->path("$name.part");
        $total = filesize($file);
        $at = (int) ($c['at'] ?? 0);
        $x = $this->read($file, $at);
        if (!$s->put($p, $x, client::SOURCE_STRING, $at > 0 ? $at : -1)) {
            throw new problem('refused');
        }
        $at += strlen($x);
        if ($at < $total) {
            return ['at' => $at];
        }
        $s->clearStatCache();
        if ($s->filesize($p) !== $total) {
            throw new problem('notcomplete');
        }
        if (!$s->rename($p, $this->path($name))) {
            throw new problem('refused');
        }
        return ['done' => $name];
    }

    #[\Override]
    public function delete(string $remote): void {
        $s = $this->connect();
        $s->clearStatCache();
        if ($s->file_exists($this->path($remote)) && !$s->delete($this->path($remote), false)) {
            throw new problem('refused');
        }
    }

    #[\Override]
    public function cancel(string $name, array $c): void {
        $this->delete("$name.part");
    }
}
