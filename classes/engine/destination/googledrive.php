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
 * Google Drive. It only sees the files created by this application (scope drive.file).
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class googledrive extends cloud {
    /** Address of the API. */
    const API = 'https://www.googleapis.com/drive/v3/files';

    #[\Override]
    protected function service(): array {
        return [
            'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth', 'token' => 'https://oauth2.googleapis.com/token',
            'scope' => 'https://www.googleapis.com/auth/drive.file', 'extra' => ['access_type' => 'offline', 'prompt' => 'consent'],
        ];
    }

    /**
     * Our folder, created if needed.
     */
    private function where(): string {
        $i = $this->field('folderid');
        if ($i !== '' && $this->api('GET', self::API . "/$i?fields=id,trashed", null, [], [404])->json('trashed') === false) {
            return $i;
        }
        $x = ['name' => 'Backup ' . $this->p->site_name(), 'mimeType' => 'application/vnd.google-apps.folder'];
        $i = (string) $this->api('POST', self::API . '?fields=id', $x)->json('id');
        $this->remember(['folderid' => $i]);
        return $i;
    }

    #[\Override]
    public function piece(string $file, string $name, array $c): array {
        $total = filesize($file);
        if (!isset($c['url'])) {
            $r = $this->api(
                'POST',
                'https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&fields=id,size',
                ['name' => $name, 'parents' => [$this->where()]],
                ['X-Upload-Content-Length' => (string) $total]
            );
            return ['at' => 0, 'url' => self::secure($r->header('location'))];
        }
        $x = $this->read($file, $c['at']);
        $to = $c['at'] + strlen($x);
        $r = $this->api('PUT', $c['url'], $x, ['Content-Range' => "bytes {$c['at']}-" . ($to - 1) . "/$total"], [308]);
        if ($r->status === 308) {
            if (!preg_match('/-(\d+)$/', $r->header('range'), $m) || $to >= $total) {
                throw new problem('notcomplete');
            }
            return ['at' => (int) $m[1] + 1] + $c;
        }
        if ((int) $r->json('size') !== $total) {
            throw new problem('notcomplete');
        }
        return ['done' => (string) $r->json('id')];
    }

    #[\Override]
    public function delete(string $remote): void {
        $this->api('DELETE', self::API . '/' . rawurlencode($remote), null, [], [404]);
    }
}
