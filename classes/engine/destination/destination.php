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

use SitePorter\Engine\http;
use SitePorter\Engine\platform;
use SitePorter\Engine\problem;

/**
 * A place to send backups to. Files go in pieces, because on shared hosting a request does not last long.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class destination {
    /** Size of a piece: a multiple of 256 and 320 KiB (Google, OneDrive), and the minimum of S3. */
    const PIECE = 5242880;

    /** Classes by type. */
    const TYPES = [
        'ftp' => ftp::class, 'sftp' => sftp::class, 's3' => s3::class,
        'gdrive' => googledrive::class, 'dropbox' => dropbox::class, 'onedrive' => onedrive::class,
    ];

    /** Fields by type: name => [required, secret]. */
    const FIELDS = [
        'ftp' => ['server' => [1, 0], 'port' => [0, 0], 'security' => [1, 0], 'user' => [1, 0], 'password' => [1, 1], 'folder' => [0, 0]],
        'sftp' => ['server' => [1, 0], 'port' => [0, 0], 'user' => [1, 0], 'password' => [0, 1], 'privatekey' => [0, 1], 'folder' => [0, 0]],
        's3' => ['server' => [0, 0], 'region' => [1, 0], 'bucket' => [1, 0], 'user' => [1, 0], 'password' => [1, 1], 'folder' => [0, 0]],
        'gdrive' => ['user' => [1, 0], 'password' => [1, 1]],
        'dropbox' => ['user' => [1, 0], 'password' => [1, 1]],
        'onedrive' => ['user' => [1, 0], 'password' => [1, 1]],
    ];

    /** @var platform */
    protected $p;

    /** @var array Record of the destination. */
    protected $record;

    /** @var array Its access data, in clear. */
    protected $data;

    /**
     * Constructor.
     *
     * @param platform $platform
     * @param array $record
     */
    final public function __construct(platform $platform, array $record) {
        $this->p = $platform;
        $this->record = $record;
        $this->data = self::data($platform, $record);
    }

    /**
     * Access data of a destination, in clear.
     *
     * @param platform $platform
     * @param array $record
     */
    public static function data(platform $platform, array $record): array {
        return empty($record['data']) ? [] : json_decode($platform->unseal($record['data']), true);
    }

    /**
     * The right class for a destination.
     *
     * @param platform $platform
     * @param array $record
     */
    public static function of(platform $platform, array $record): self {
        $c = self::TYPES[$record['type']];
        $d = new $c($platform, $record);
        if (!$d->data) {
            throw new problem('nocredentials');
        }
        return $d;
    }

    /**
     * Whether a type asks for consent in the browser.
     *
     * @param string $type
     */
    public static function is_cloud(string $type): bool {
        return is_subclass_of(self::TYPES[$type], cloud::class);
    }

    /**
     * Sends a piece.
     *
     * @param string $file
     * @param string $name
     * @param array $c Position reached, empty at the beginning.
     * @return array New position. At the end it has "done", with what delete() needs.
     */
    abstract public function piece(string $file, string $name, array $c): array;

    /**
     * Deletes a file. It is fine if it is not there any more.
     *
     * @param string $remote
     */
    abstract public function delete(string $remote): void;

    /**
     * Cleans up after an upload that will not go on.
     *
     * @param string $name
     * @param array $c
     */
    public function cancel(string $name, array $c): void {
    }

    /**
     * Writes a small file and deletes it: missing permissions come out at once.
     */
    public function test(): void {
        $f = tempnam($this->p->work_dir(), 'test');
        file_put_contents($f, 'Site Porter: test of the connection.');
        $name = 'siteporter-test-' . bin2hex(random_bytes(6)) . '.txt';
        $c = [];
        try {
            for ($i = 0; $i < 6 && !isset($c['done']); $i++) {
                $c = $this->piece($f, $name, $c);
            }
            if (!isset($c['done'])) {
                throw new problem('notcomplete');
            }
            $this->delete($c['done']);
        } finally {
            @unlink($f);
        }
    }

    /**
     * Notes how the last use went.
     *
     * @param string|null $error
     */
    public function result(?string $error): void {
        $r = $this->p->get('destination', $this->record['id']);
        if ($r) {
            $r['error'] = $error;
            if ($error === null) {
                $r['tested'] = $this->p->now();
            }
            $this->p->put('destination', $r);
        }
    }

    /**
     * Adds something to the access data.
     *
     * @param array $x
     */
    protected function remember(array $x): void {
        $this->data = $x + $this->data;
        $this->record = $this->p->get('destination', $this->record['id']) ?: $this->record;
        $this->record['data'] = $this->p->seal(json_encode($this->data));
        $this->p->put('destination', $this->record);
    }

    /**
     * A field, as text.
     *
     * @param string $k
     */
    protected function field(string $k): string {
        return trim((string) ($this->data[$k] ?? ''));
    }

    /**
     * Folder, without the last slash.
     */
    protected function folder(): string {
        return rtrim($this->field('folder'), '/');
    }

    /**
     * Reads a piece of a file.
     *
     * @param string $file
     * @param int $at
     */
    protected function read(string $file, int $at): string {
        $h = @fopen($file, 'rb');
        if (!$h) {
            throw new problem('gone');
        }
        fseek($h, $at);
        $x = (string) stream_get_contents($h, self::PIECE);
        fclose($h);
        return $x;
    }

    /**
     * Sends a request and complains if the answer is not good.
     *
     * @param string $method
     * @param string $url
     * @param string[] $headers
     * @param string|null $body
     * @param int[] $allowed Other answers that are fine.
     */
    protected function ask(string $method, string $url, array $headers = [], ?string $body = null, array $allowed = []): http {
        $r = http::send($this->p, $method, $url, $headers, $body);
        if ($r->ok() || in_array($r->status, $allowed, true)) {
            return $r;
        }
        $why = trim((string) preg_replace('/[^\p{L}\p{N}.,:_\/-]+/u', ' ', $this->reason($r)));
        $a = ['status' => $r->status, 'why' => $why !== '' ? ': ' . mb_substr($why, 0, 150) : ''];
        $keys = [401 => 'httpdenied', 403 => 'httpdenied', 429 => 'httptoomany', 507 => 'httpfull'];
        throw new problem($keys[$r->status] ?? 'httpstatus', $a);
    }

    /**
     * Why the service refuses, in its own words.
     *
     * @param http $r
     */
    protected function reason(http $r): string {
        $e = $r->json('error');
        if (is_array($e)) {
            return (string) ($e['message'] ?? $e['code'] ?? $r->json('error_summary'));
        }
        return (string) ($r->json('error_description') ?? $r->json('error_summary') ?? $e);
    }
}
