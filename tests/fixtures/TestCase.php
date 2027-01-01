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
 * Test that starts with an empty table.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase {
    /**
     * Empties the table of the tests.
     */
    protected function resetAfterTest(): void {
        global $wpdb;
        $t = test_platform::TABLE;
        $wpdb->query("DROP TABLE IF EXISTS $t");
        $wpdb->query("CREATE TABLE $t (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, type VARCHAR(20) NOT NULL, data LONGTEXT NOT NULL) DEFAULT CHARSET utf8mb4");
    }
}
