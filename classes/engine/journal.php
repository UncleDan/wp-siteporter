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
 * Log of what Site Porter does, and the emails about it.
 *
 * An entry keeps the key of its text and not the text, so that everyone reads it in their own language. It never holds
 * passwords, nor who did something.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class journal {
    /** When to write an email. The first one is the default. */
    const WHEN = ['errors', 'always', 'never'];

    /** Who receives it. The first one is the default. */
    const WHO = ['admins', 'both', 'others'];

    /** Entries kept. */
    const KEEP = 500;

    /** @var platform */
    private $p;

    /**
     * Constructor.
     *
     * @param platform $platform
     */
    public function __construct(platform $platform) {
        $this->p = $platform;
    }

    /**
     * Adds an entry. It never stops the work.
     *
     * @param string $key Without "log_".
     * @param mixed $a
     * @param bool $error
     */
    public function add(string $key, $a = null, bool $error = false): void {
        try {
            $this->p->put('log', ['time' => $this->p->now(), 'key' => "log_$key", 'a' => $a, 'error' => $error]);
            $all = array_keys($this->p->all('log'));
            sort($all);
            foreach (array_slice($all, 0, max(0, count($all) - self::KEEP)) as $id) {
                $this->p->forget('log', $id);
            }
        } catch (\Throwable $x) {
            $this->p->log($x);
        }
    }

    /**
     * Entries, the latest first, as [time, text, error].
     *
     * @param bool $errors Only the errors.
     * @return array[]
     */
    public function entries(bool $errors = false): array {
        $l = $this->p->all('log');
        krsort($l);
        $r = [];
        foreach ($l as $x) {
            if (!$errors || $x['error']) {
                $r[] = [$x['time'], $this->p->t($x['key'], $x['a']), $x['error']];
            }
        }
        return $r;
    }

    /**
     * Empties the log.
     */
    public function clear(): void {
        foreach (array_keys($this->p->all('log')) as $id) {
            $this->p->forget('log', $id);
        }
    }

    /**
     * Choices about emails: when, who, others.
     */
    public function choices(): array {
        $l = $this->p->all('setting');
        $x = (reset($l) ?: [])['mail'] ?? [];
        return $x + ['when' => self::WHEN[0], 'who' => self::WHO[0], 'others' => []];
    }

    /**
     * Writes an email about how a job went, if it has been asked for.
     *
     * @param string $text
     * @param bool $error
     */
    public function report(string $text, bool $error): void {
        $when = $this->choices()['when'];
        if ($when === 'always' || ($when === 'errors' && $error)) {
            $this->send($text, $error);
        }
    }

    /**
     * Sends an email to those who have been chosen. False if for someone it did not leave.
     *
     * @param string $text
     * @param bool $error
     */
    public function send(string $text, bool $error = false): bool {
        $c = $this->choices();
        $to = $c['who'] === 'others' ? [] : $this->p->admin_emails();
        $to = array_unique(array_merge($to, $c['who'] === 'admins' ? [] : $c['others']));
        $subject = $this->p->t($error ? 'mail_subjecterror' : 'mail_subject', $this->p->site_name());
        $bad = [];
        foreach ($to as $x) {
            try {
                $ok = $this->p->mail($x, $subject, $text);
            } catch (\Throwable $y) {
                $this->p->log($y);
                $ok = false;
            }
            if (!$ok) {
                $bad[] = $x;
            }
        }
        if ($bad || !$to) {
            $this->add('mailfailed', implode(', ', $bad), true);
            return false;
        }
        $this->add('mailsent', implode(', ', $to));
        return true;
    }
}
