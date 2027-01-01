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
 * When a backup plan starts: daily, on chosen days of the week, on a day of the month, or for example on the second
 * and fourth Tuesday.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class schedule {
    /** Kinds of repetition. */
    const KINDS = ['daily', 'weekly', 'monthday', 'monthweekday'];

    /** Positions in the month; -1 is the last one. */
    const POSITIONS = [1, 2, 3, 4, -1];

    /**
     * Whether a plan starts on a given day.
     *
     * @param array $plan
     * @param \DateTimeImmutable $day
     */
    public static function falls(array $plan, \DateTimeImmutable $day): bool {
        $n = (int) $day->format('j');
        $last = (int) $day->format('t');
        $weekday = in_array((int) $day->format('N'), $plan['weekdays'] ?? [], true);
        $positions = $plan['positions'] ?? [];
        switch ($plan['repeat']) {
            case 'daily':
                return true;
            case 'weekly':
                return $weekday;
            case 'monthday':
                return $n === min((int) $plan['monthday'], $last); // In short months the 31st is the last day.
            case 'monthweekday':
                return $weekday
                    && (in_array(intdiv($n - 1, 7) + 1, $positions, true) || (in_array(-1, $positions, true) && $n + 7 > $last));
        }
        return false;
    }

    /**
     * First start after a given moment, or null.
     *
     * @param array $plan
     * @param int $after
     * @param \DateTimeZone $zone
     */
    public static function next(array $plan, int $after, \DateTimeZone $zone): ?int {
        [$hour, $minute] = array_map('intval', explode(':', $plan['time']));
        $day = (new \DateTimeImmutable("@$after"))->setTimezone($zone)->setTime(12, 0);
        for ($i = 0; $i < 70; $i++, $day = $day->modify('+1 day')) {
            if (self::falls($plan, $day) && ($x = $day->setTime($hour, $minute)->getTimestamp()) > $after) {
                return $x;
            }
        }
        return null;
    }

    /**
     * The plan in words.
     *
     * @param array $plan
     * @param platform $platform
     */
    public static function describe(array $plan, platform $platform): string {
        $days = $plan['weekdays'] ?? [];
        sort($days);
        $positions = $plan['positions'] ?? [];
        usort($positions, function ($a, $b) {
            return ($a < 0 ? 9 : $a) <=> ($b < 0 ? 9 : $b);
        });
        $sunday = $days === [7] ? '_f' : ''; // In some languages Sunday has another gender.
        $a = [
            'time' => $plan['time'],
            'day' => $plan['monthday'] ?? '',
            'days' => self::join(array_map(function ($x) use ($platform) {
                return $platform->t("day$x");
            }, $days), $platform),
            'positions' => self::join(array_map(function ($x) use ($platform, $sunday) {
                return $platform->t('position' . ($x < 0 ? 'last' : $x) . $sunday);
            }, $positions), $platform),
        ];
        $x = $platform->t('when_' . $plan['repeat'], $a);
        return mb_strtoupper(mb_substr($x, 0, 1)) . mb_substr($x, 1);
    }

    /**
     * Joins names as in "a, b and c".
     *
     * @param string[] $l
     * @param platform $platform
     */
    private static function join(array $l, platform $platform): string {
        $last = array_pop($l);
        return $l ? implode(', ', $l) . ' ' . $platform->t('and') . ' ' . $last : (string) $last;
    }
}
