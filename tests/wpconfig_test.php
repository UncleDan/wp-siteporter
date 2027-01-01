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

namespace SitePorter;

/**
 * Tests of the changes to wp-config.php.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \SitePorter\Site
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class wpconfig_test extends \PHPUnit\Framework\TestCase {
    /**
     * Takes the function out of the installer.
     */
    public static function setUpBeforeClass(): void {
        parent::setUpBeforeClass();
        if (!function_exists('siteporter_installer_wp\set_constant')) {
            $x = file_get_contents(dirname(__DIR__) . '/installer/wordpress.php');
            $a = strpos($x, 'function set_constant');
            $x = substr($x, $a, strpos($x, "/**\n * Writes wp-config.php") - $a);
            $f = tempnam(sys_get_temp_dir(), 'siteporter');
            file_put_contents($f, "<?php namespace siteporter_installer_wp;\n$x");
            require $f;
            unlink($f);
        }
    }

    /**
     * Ways of writing a constant.
     */
    public static function texts_provider(): array {
        return [
            'usual' => ["define( 'A', 'x' );", "define( 'A', 'new');"],
            'compact' => ['define("A","x");', 'define("A", \'new\');'],
            'expression' => ["define('A', getenv('A') ?: foo(1, [2, 3]));", "define('A', 'new');"],
            'with a comment' => ["define( /* (x, */ 'A', 'a)b' ); // define('A', 'old')", "define( /* (x, */ 'A', 'new'); // define('A', 'old')"],
            'inside a condition' => ["if (!defined('A')) { \\define('A', 1); }", "if (!defined('A')) { \\define('A', 'new'); }"],
            'only in a comment' => ["# define('A', 'x');", null],
            'another name' => ["define('AB', 'A');", null],
        ];
    }

    /**
     * Changes a constant, and only that one.
     *
     * @dataProvider texts_provider
     * @param string $x
     * @param string|null $y
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('texts_provider')]
    public function test_constant(string $x, ?string $y): void {
        $s = "<?php\n$x\n\$z = 1;\n";
        $this->assertSame($y !== null, \siteporter_installer_wp\set_constant($s, 'A', "'new'"));
        $this->assertSame("<?php\n" . ($y ?? $x) . "\n\$z = 1;\n", $s);
        $this->assertNotEmpty(token_get_all($s, TOKEN_PARSE));
    }
}
