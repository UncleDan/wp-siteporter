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
 * Amazon S3 and compatible services: multipart upload, requests signed with Signature V4.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class s3 extends destination {
    /**
     * Signed request.
     *
     * @param string $method
     * @param string $name
     * @param string[] $query
     * @param string $body
     * @param int[] $allowed
     */
    private function call(string $method, string $name, array $query = [], string $body = '', array $allowed = []): http {
        $r = $this->field('region');
        $u = parse_url(rtrim($this->field('server'), '/') ?: "https://s3.$r.amazonaws.com");
        $host = $u['host'] . (isset($u['port']) ? ':' . $u['port'] : '');
        $path = '/' . $this->field('bucket') . '/' . ltrim($this->folder() . '/', '/') . $name;
        $path = implode('/', array_map('rawurlencode', explode('/', $path)));
        ksort($query);
        $q = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $t = gmdate('Ymd\THis\Z');
        $day = substr($t, 0, 8);
        $hash = hash('sha256', $body);
        $scope = "$day/$r/s3/aws4_request";
        $names = 'host;x-amz-content-sha256;x-amz-date';
        $x = "$method\n$path\n$q\nhost:$host\nx-amz-content-sha256:$hash\nx-amz-date:$t\n\n$names\n$hash";
        $x = "AWS4-HMAC-SHA256\n$t\n$scope\n" . hash('sha256', $x);
        $k = 'AWS4' . $this->field('password');
        foreach ([$day, $r, 's3', 'aws4_request'] as $y) {
            $k = hash_hmac('sha256', $y, $k, true);
        }
        $headers = [
            'x-amz-date' => $t, 'x-amz-content-sha256' => $hash,
            'Authorization' => 'AWS4-HMAC-SHA256 Credential=' . $this->field('user') . "/$scope, SignedHeaders=$names, Signature="
                . hash_hmac('sha256', $x, $k),
        ];
        if ($body !== '') {
            $headers['Content-Type'] = 'application/octet-stream';
        }
        $url = $u['scheme'] . "://$host$path" . ($q !== '' ? "?$q" : '');
        return $this->ask($method, $url, $headers, in_array($method, ['POST', 'PUT'], true) ? $body : null, $allowed);
    }

    /**
     * Reads an XML answer.
     *
     * @param http $r
     */
    private static function xml(http $r): ?\SimpleXMLElement {
        $x = (string) preg_replace('/ xmlns="[^"]*"/', '', $r->body);
        $x = $x === '' ? false : @simplexml_load_string($x, 'SimpleXMLElement', LIBXML_NONET);
        return $x instanceof \SimpleXMLElement ? $x : null;
    }

    #[\Override]
    protected function reason(http $r): string {
        $x = self::xml($r);
        return $x ? trim("{$x->Code} {$x->Message}") : '';
    }

    #[\Override]
    public function piece(string $file, string $name, array $c): array {
        if (!isset($c['upload'])) {
            $x = self::xml($this->call('POST', $name, ['uploads' => '']));
            $c = ['upload' => $x ? (string) $x->UploadId : '', 'parts' => []];
            if ($c['upload'] === '') {
                throw new problem('notstarted');
            }
            return $c;
        }
        $total = filesize($file);
        $n = count($c['parts']) + 1;
        // At most 10000 parts of 5 MB: an archive cannot be larger than 48 GB.
        if (($n - 1) * self::PIECE < $total) {
            $x = $this->read($file, ($n - 1) * self::PIECE);
            $e = $this->call('PUT', $name, ['partNumber' => $n, 'uploadId' => $c['upload']], $x)->header('etag');
            if ($e === '') {
                throw new problem('notcomplete');
            }
            $c['parts'][] = $e;
            if ($n * self::PIECE < $total) {
                return $c;
            }
        }
        $x = '<CompleteMultipartUpload>';
        foreach ($c['parts'] as $i => $e) {
            $x .= '<Part><PartNumber>' . ($i + 1) . '</PartNumber><ETag>' . htmlspecialchars($e, ENT_XML1) . '</ETag></Part>';
        }
        $r = self::xml($this->call('POST', $name, ['uploadId' => $c['upload']], "$x</CompleteMultipartUpload>"));
        // S3 may answer 200 with an error inside.
        if ($r && $r->getName() === 'Error') {
            throw new problem('notcomplete');
        }
        if ((int) $this->call('HEAD', $name)->header('content-length') !== $total) {
            throw new problem('notcomplete');
        }
        return ['done' => $name];
    }

    #[\Override]
    public function delete(string $remote): void {
        $this->call('DELETE', $remote, [], '', [404]);
    }

    #[\Override]
    public function cancel(string $name, array $c): void {
        if (isset($c['upload'])) {
            $this->call('DELETE', $name, ['uploadId' => $c['upload']], '', [404]);
        }
    }
}
