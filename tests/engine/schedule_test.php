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
 * Tests of the dates.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \SitePorter\Engine\schedule
 */
#[\PHPUnit\Framework\Attributes\CoversClass(schedule::class)]
final class schedule_test extends \PHPUnit\Framework\TestCase {
    /**
     * Plans, a moment, and the starts expected after it.
     */
    public static function plans_provider(): array {
        $d = ['repeat' => 'daily', 'time' => '02:30', 'weekdays' => [], 'positions' => [], 'monthday' => null];
        return [
            'daily' => [$d, '2027-01-01 02:30', ['2027-01-02 02:30', '2027-01-03 02:30']],
            'same day' => [$d, '2027-01-01 02:29', ['2027-01-01 02:30']],
            'clocks forward: 02:30 does not exist' => [$d, '2027-03-27 12:00', ['2027-03-28 03:30', '2027-03-29 02:30']],
            'clocks back: only once' => [$d, '2027-10-30 12:00', ['2027-10-31 02:30', '2027-11-01 02:30']],
            'weekly' => [['repeat' => 'weekly', 'weekdays' => [1, 4]] + $d, '2027-01-01 12:00', ['2027-01-04 02:30', '2027-01-07 02:30', '2027-01-11 02:30']],
            'day 31 in short months' => [['repeat' => 'monthday', 'monthday' => 31] + $d, '2027-01-31 12:00',
                ['2027-02-28 02:30', '2027-03-31 02:30', '2027-04-30 02:30']],
            'leap year' => [['repeat' => 'monthday', 'monthday' => 30] + $d, '2028-02-01 12:00', ['2028-02-29 02:30', '2028-03-30 02:30']],
            'first Sunday' => [['repeat' => 'monthweekday', 'weekdays' => [7], 'positions' => [1]] + $d, '2027-01-03 12:00',
                ['2027-02-07 02:30', '2027-03-07 02:30']],
            'last Monday' => [['repeat' => 'monthweekday', 'weekdays' => [1], 'positions' => [-1]] + $d, '2027-01-01 12:00',
                ['2027-01-25 02:30', '2027-02-22 02:30', '2027-03-29 02:30']],
            'second and fourth Tuesday' => [['repeat' => 'monthweekday', 'weekdays' => [2], 'positions' => [2, 4]] + $d, '2027-01-01 12:00',
                ['2027-01-12 02:30', '2027-01-26 02:30', '2027-02-09 02:30', '2027-02-23 02:30']],
        ];
    }

    /**
     * Next starts.
     *
     * @dataProvider plans_provider
     * @param array $plan
     * @param string $after
     * @param string[] $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('plans_provider')]
    public function test_next(array $plan, string $after, array $expected): void {
        $z = new \DateTimeZone('Europe/Rome');
        $t = (new \DateTimeImmutable($after, $z))->getTimestamp();
        foreach ($expected as $x) {
            $t = schedule::next($plan, $t, $z);
            $this->assertSame($x, (new \DateTimeImmutable("@$t"))->setTimezone($z)->format('Y-m-d H:i'));
        }
    }
}
