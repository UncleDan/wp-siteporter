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
use SitePorter\Engine\problem;

/**
 * Dropbox. With an application of type "App folder" it only sees its own folder.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dropbox extends cloud {
    #[\Override]
    protected function service(): array {
        return [
            'authorize' => 'https://www.dropbox.com/oauth2/authorize', 'token' => 'https://api.dropboxapi.com/oauth2/token',
            'scope' => 'files.content.write files.content.read', 'extra' => ['token_access_type' => 'offline'],
        ];
    }

    /**
     * A step of an upload session.
     *
     * @param string $action
     * @param array $arg
     * @param string $x
     */
    private function session(string $action, array $arg, string $x): http {
        $url = "https://content.dropboxapi.com/2/files/upload_session/$action";
        return $this->api('POST', $url, $x, ['Dropbox-API-Arg' => json_encode($arg)]);
    }

    #[\Override]
    public function piece(string $file, string $name, array $c): array {
        $total = filesize($file);
        $at = (int) ($c['at'] ?? 0);
        $x = $this->read($file, $at);
        if (!isset($c['session'])) {
            return ['session' => (string) $this->session('start', ['close' => false], $x)->json('session_id'), 'at' => strlen($x)];
        }
        $cursor = ['session_id' => $c['session'], 'offset' => $at];
        if ($x !== '') {
            $this->session('append_v2', ['cursor' => $cursor, 'close' => false], $x);
            return ['session' => $c['session'], 'at' => $at + strlen($x)];
        }
        $commit = ['path' => "/$name", 'mode' => 'add', 'autorename' => false, 'mute' => true];
        $r = $this->session('finish', ['cursor' => $cursor, 'commit' => $commit], '');
        if ((int) $r->json('size') !== $total) {
            throw new problem('notcomplete');
        }
        return ['done' => (string) $r->json('id')];
    }

    #[\Override]
    public function delete(string $remote): void {
        $r = $this->api('POST', 'https://api.dropboxapi.com/2/files/delete_v2', ['path' => $remote], [], [409]);
        if ($r->status === 409 && strpos((string) $r->json('error_summary'), 'not_found') === false) {
            throw new problem('refused');
        }
    }
}
