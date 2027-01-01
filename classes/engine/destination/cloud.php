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
 * Services that ask for consent in the browser (OAuth 2 with PKCE). Each site registers its own application: there is
 * no shared key in here.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class cloud extends destination {
    /**
     * Addresses "authorize" and "token", "scope" and "extra" parameters for the consent.
     */
    abstract protected function service(): array;

    /**
     * Whether the consent has been given.
     */
    public function connected(): bool {
        return $this->field('refresh') !== '';
    }

    /**
     * Address of the consent page.
     *
     * @param string $state
     * @param string $verifier
     */
    public function consent(string $state, string $verifier): string {
        $s = $this->service();
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        return $s['authorize'] . '?' . http_build_query([
            'client_id' => $this->field('user'), 'redirect_uri' => $this->p->oauth_url(), 'response_type' => 'code',
            'scope' => $s['scope'], 'state' => $state, 'code_challenge' => $challenge, 'code_challenge_method' => 'S256',
        ] + $s['extra'], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Turns the code of the consent into a lasting access.
     *
     * @param string $code
     * @param string $verifier
     */
    public function exchange(string $code, string $verifier): void {
        $r = $this->tokens([
            'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $this->p->oauth_url(), 'code_verifier' => $verifier,
        ]);
        if (empty($r['refresh_token'])) {
            throw new problem('notpermanent');
        }
        $this->remember(['folderid' => '']);
    }

    /**
     * Asks for tokens and keeps them.
     *
     * @param array $x
     */
    private function tokens(array $x): array {
        $x += ['client_id' => $this->field('user'), 'client_secret' => $this->field('password')];
        $r = $this->ask(
            'POST',
            $this->service()['token'],
            ['Content-Type' => 'application/x-www-form-urlencoded'],
            http_build_query($x, '', '&'),
            [400, 401]
        );
        $y = json_decode($r->body, true) ?: [];
        if (!$r->ok()) {
            throw new problem(($y['error'] ?? '') === 'invalid_grant' ? 'expired' : 'badapp');
        }
        if (empty($y['access_token'])) {
            throw new problem('notoken');
        }
        $this->remember(array_filter([ // OneDrive gives a new refresh token every time.
            'access' => $y['access_token'], 'expires' => time() + (int) ($y['expires_in'] ?? 3600), 'refresh' => $y['refresh_token'] ?? null,
        ]));
        return $y;
    }

    /**
     * Header with a valid access token.
     */
    private function bearer(): array {
        if (!$this->connected()) {
            throw new problem('notconnected');
        }
        if ((int) ($this->data['expires'] ?? 0) < time() + 300) {
            $this->tokens(['grant_type' => 'refresh_token', 'refresh_token' => $this->field('refresh')]);
        }
        return ['Authorization' => 'Bearer ' . $this->field('access')];
    }

    /**
     * Request with our access.
     *
     * @param string $method
     * @param string $url
     * @param array|string|null $body An array goes as JSON.
     * @param string[] $headers
     * @param int[] $allowed
     */
    protected function api(string $method, string $url, $body = null, array $headers = [], array $allowed = []): http {
        if (is_array($body)) {
            $body = json_encode($body);
            $headers += ['Content-Type' => 'application/json'];
        } else if ($body !== null) {
            $headers += ['Content-Type' => 'application/octet-stream'];
        }
        return $this->ask($method, $url, $headers + $this->bearer(), $body, $allowed);
    }

    /**
     * The service gives the address for the pieces: only https is accepted.
     *
     * @param string|null $u
     */
    protected static function secure(?string $u): string {
        if (strpos((string) $u, 'https://') !== 0) {
            throw new problem('notstarted');
        }
        return $u;
    }
}
