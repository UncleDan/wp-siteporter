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
 * Plain HTTP requests to the storage services.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class http {
    /** @var callable|null Replaces the network in the automated tests. */
    public static $fake = null;

    /** @var int */
    public $status = 0;

    /** @var string[] Headers, with lower case names. */
    public $headers = [];

    /** @var string */
    public $body = '';

    /**
     * Sends a request. Redirects are not followed: they could take a credential elsewhere.
     *
     * @param platform $platform
     * @param string $method
     * @param string $url
     * @param string[] $headers Name => value.
     * @param string|null $body
     */
    public static function send(platform $platform, string $method, string $url, array $headers = [], ?string $body = null): self {
        $r = new self();
        if (self::$fake) {
            [$r->status, $r->headers, $r->body] = (self::$fake)($method, $url, $headers, $body) + [200, [], ''];
            return $r;
        }
        $lines = ['Expect:'];
        foreach ($headers as $k => $v) {
            $lines[] = "$k: $v";
        }
        $c = curl_init($url);
        $o = [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $lines, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 120, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION => function ($c, $h) use ($r) {
                $x = explode(':', $h, 2);
                if (isset($x[1])) {
                    $r->headers[strtolower(trim($x[0]))] = trim($x[1]);
                }
                return strlen($h);
            },
        ];
        if ($method === 'HEAD') {
            $o[CURLOPT_NOBODY] = true;
        } else if ($body !== null) {
            $o[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($c, $o + $platform->curl_options());
        $x = curl_exec($c);
        $n = curl_errno($c);
        $r->status = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        if ($x === false) {
            throw new problem(in_array($n, [35, 51, 58, 60, 77], true) ? 'httpcertificate' : 'httpsilent');
        }
        $r->body = (string) $x;
        return $r;
    }

    /**
     * True for a 2xx answer.
     */
    public function ok(): bool {
        return $this->status >= 200 && $this->status < 300;
    }

    /**
     * A header, or an empty string.
     *
     * @param string $name In lower case.
     */
    public function header(string $name): string {
        return $this->headers[$name] ?? '';
    }

    /**
     * A field of a JSON answer, or null.
     *
     * @param string $key
     * @return mixed
     */
    public function json(string $key) {
        $x = json_decode($this->body, true);
        return is_array($x) ? ($x[$key] ?? null) : null;
    }
}
