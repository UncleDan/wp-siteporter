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
 * OneDrive, personal or business. It only sees the folder of the application.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class onedrive extends cloud {
    /** Address of the API. */
    const API = 'https://graph.microsoft.com/v1.0/me/drive';

    #[\Override]
    protected function service(): array {
        $u = 'https://login.microsoftonline.com/common/oauth2/v2.0';
        return [
            'authorize' => "$u/authorize", 'token' => "$u/token",
            'scope' => 'offline_access Files.ReadWrite.AppFolder', 'extra' => ['response_mode' => 'query'],
        ];
    }

    #[\Override]
    public function piece(string $file, string $name, array $c): array {
        $total = filesize($file);
        if (!isset($c['url'])) {
            // By id: the name of the folder depends on the language of the account.
            $d = rawurlencode((string) $this->api('GET', self::API . '/special/approot')->json('id'));
            $url = self::API . "/items/$d:/" . rawurlencode($name) . ':/createUploadSession';
            $r = $this->api('POST', $url, ['item' => ['@microsoft.graph.conflictBehavior' => 'fail']]);
            return ['at' => 0, 'url' => self::secure($r->json('uploadUrl'))];
        }
        $x = $this->read($file, $c['at']);
        $to = $c['at'] + strlen($x);
        // Without our token: the address is enough.
        $r = $this->ask('PUT', $c['url'], [
            'Content-Range' => "bytes {$c['at']}-" . ($to - 1) . "/$total", 'Content-Type' => 'application/octet-stream',
        ], $x);
        if ($to < $total) {
            return ['at' => $to] + $c;
        }
        if ((int) $r->json('size') !== $total) {
            throw new problem('notcomplete');
        }
        return ['done' => (string) $r->json('id')];
    }

    #[\Override]
    public function delete(string $remote): void {
        $this->api('DELETE', self::API . '/items/' . rawurlencode($remote), null, [], [404]);
    }

    #[\Override]
    public function cancel(string $name, array $c): void {
        if (isset($c['url'])) {
            $this->ask('DELETE', $c['url'], [], null, [404]);
        }
    }
}
