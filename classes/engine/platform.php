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
 * Everything the engine needs to know about the site it runs in. Each platform has its own version.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class platform {
    /**
     * Identifier used in file names: "moodle" or "wordpress".
     */
    abstract public function id(): string;

    /**
     * Name of the site.
     */
    abstract public function site_name(): string;

    /**
     * Version of this plugin.
     */
    abstract public function version(): string;

    /**
     * Private folder for packages. It must not be readable from the web.
     */
    abstract public function work_dir(): string;

    /**
     * Checks that stop any package, as a problem. Does nothing when everything is fine.
     */
    abstract public function check(): void;

    /**
     * Root folder of the code.
     */
    abstract public function code_dir(): string;

    /**
     * Code files, as paths relative to code_dir().
     *
     * @return iterable<string>
     */
    abstract public function code_files(): iterable;

    /**
     * Private files, as [root, relative path, full path]. Root is "data" or "code". Read after the database.
     *
     * @param string[] $wanted What wanted_files() gave.
     * @param callable $missing Called with the name of each file the site no longer has.
     * @return iterable<array>
     */
    abstract public function private_files(array $wanted, callable $missing): iterable;

    /**
     * Files the database refers to, read in the same snapshot.
     *
     * @param \mysqli $db
     * @return iterable<string>
     */
    abstract public function wanted_files(\mysqli $db): iterable;

    /**
     * A new connection to the database of the site, in utf8mb4.
     */
    abstract public function connect(): \mysqli;

    /**
     * Prefix of the tables of the site.
     */
    abstract public function prefix(): string;

    /**
     * Tables to carry without their rows, without prefix.
     */
    abstract public function empty_tables(): array;

    /**
     * Configuration the installer needs: it travels encrypted.
     */
    abstract public function config(): array;

    /**
     * Plain data for the installer: layout, requirements. Anyone who has the installer can read them.
     */
    abstract public function manifest(): array;

    /**
     * Part of the installer that knows this platform.
     */
    abstract public function installer_file(): string;

    /**
     * Records of a type: "plan", "destination", "run", "setting" or "log". Each one is an array with its "id".
     *
     * @param string $type
     * @return array[] By id.
     */
    abstract public function all(string $type): array;

    /**
     * One record, or null.
     *
     * @param string $type
     * @param int $id
     */
    abstract public function get(string $type, int $id): ?array;

    /**
     * Writes a record and gives its id.
     *
     * @param string $type
     * @param array $data With "id" to replace an existing one.
     */
    abstract public function put(string $type, array $data): int;

    /**
     * Deletes a record.
     *
     * @param string $type
     * @param int $id
     */
    abstract public function forget(string $type, int $id): void;

    /**
     * Encrypts a secret with the key of the site.
     *
     * @param string $x
     */
    abstract public function seal(string $x): string;

    /**
     * Opens what seal() closed. Throws a problem if the key of the site has changed.
     *
     * @param string $x
     */
    abstract public function unseal(string $x): string;

    /**
     * Email addresses of the administrators.
     *
     * @return string[]
     */
    abstract public function admin_emails(): array;

    /**
     * Sends an email with the settings of the site. False if it did not leave.
     *
     * @param string $to
     * @param string $subject
     * @param string $text
     */
    abstract public function mail(string $to, string $subject, string $text): bool;

    /**
     * Translated text.
     *
     * @param string $key
     * @param mixed $a
     */
    abstract public function t(string $key, $a = null): string;

    /**
     * Time zone of the site.
     */
    abstract public function timezone(): \DateTimeZone;

    /**
     * A date as people of this site write it.
     *
     * @param int $time
     */
    abstract public function date(int $time): string;

    /**
     * Writes an unexpected error to the log of the site.
     *
     * @param \Throwable $x
     */
    abstract public function log(\Throwable $x): void;

    /**
     * Options for cURL: proxy of the site and certificates.
     */
    public function curl_options(): array {
        return [];
    }

    /**
     * Address the cloud services send people back to.
     */
    abstract public function oauth_url(): string;

    /**
     * The current time.
     */
    public function now(): int {
        return time();
    }

    /**
     * Text of an error, translated if it was foreseen.
     *
     * @param \Throwable $x
     */
    public function explain(\Throwable $x): string {
        if ($x instanceof problem) {
            return $this->t($x->key, $x->a);
        }
        $this->log($x);
        return $this->t('err_unexpected');
    }
}
