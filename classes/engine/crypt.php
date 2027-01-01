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
 * Encryption of the chunks: AES-256-GCM, with a key derived from the password.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class crypt {
    /** Rounds of PBKDF2. */
    const ROUNDS = 600000;

    /**
     * What is needed to encrypt with a password: salt, key and the hash used to check it.
     *
     * @param string $password
     */
    public static function keys(string $password): array {
        $salt = random_bytes(16);
        return [
            'salt' => base64_encode($salt),
            'key' => base64_encode(hash_pbkdf2('sha256', $password, $salt, self::ROUNDS, 32, true)),
            'hash' => password_hash($password, PASSWORD_BCRYPT),
        ];
    }

    /**
     * Encrypts a chunk. It is tied to its package and its name, so it cannot be swapped with another one.
     *
     * @param mixed $x
     * @param string $key
     * @param string $id Package.
     * @param string $name
     * @param int $level Compression level.
     */
    public static function close($x, string $key, string $id, string $name, int $level = 6): string {
        $iv = random_bytes(12);
        $tag = '';
        $x = gzdeflate(serialize($x), $level);
        $c = openssl_encrypt($x, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, "$id|$name");
        if ($c === false) {
            throw new problem('crypt');
        }
        return $iv . $tag . $c;
    }

    /**
     * Opens a chunk. False if it is damaged or the key is wrong.
     *
     * @param string $x
     * @param string $key
     * @param string $id
     * @param string $name
     * @return mixed
     */
    public static function open(string $x, string $key, string $id, string $name) {
        $y = openssl_decrypt(
            substr($x, 28),
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            substr($x, 0, 12),
            substr($x, 12, 16),
            "$id|$name"
        );
        // What was decrypted is authentic: we wrote it.
        // phpcs:ignore moodle.PHP.ForbiddenFunctions.Found
        return $y === false ? false : unserialize(gzinflate($y), ['allowed_classes' => false]);
    }
}
