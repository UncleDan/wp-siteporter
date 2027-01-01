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
 * The real site with little code, a clock that can be moved and emails that go nowhere.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class test_platform extends \SitePorter\Site {
    /** Its own table, outside the prefix of the site. */
    const TABLE = 'test_siteporter';

    /** @var int */
    public $time = 1798797600;

    /** @var array[] Emails sent: to, subject, text. */
    public $mails = [];

    /** @var bool */
    public $mailworks = true;

    /** @var string|null Folder of the code, or that of the plugin. */
    public $code = null;

    #[\Override]
    protected function table(): string {
        return self::TABLE;
    }

    #[\Override]
    public function now(): int {
        return $this->time;
    }

    #[\Override]
    public function timezone(): \DateTimeZone {
        return new \DateTimeZone('Europe/Rome');
    }

    /**
     * The folder of the code is not that of WordPress here: nothing to check.
     */
    #[\Override]
    public function check(): void {
    }

    #[\Override]
    public function code_dir(): string {
        return $this->code ?? dirname(__DIR__, 2);
    }

    #[\Override]
    public function code_files(): iterable {
        return tree::files($this->code_dir(), function ($r) {
            return $r === 'lib' || $r === 'config.php';
        });
    }

    #[\Override]
    public function private_files(array $wanted, callable $missing): iterable {
        return [];
    }

    #[\Override]
    public function admin_emails(): array {
        return ['admin@example.org'];
    }

    #[\Override]
    public function mail(string $to, string $subject, string $text): bool {
        $this->mails[] = [$to, $subject, $text];
        return $this->mailworks;
    }
}
