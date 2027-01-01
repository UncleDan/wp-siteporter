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
 * Tests of the installer: change of address in the contents.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \SitePorter\Engine\package
 */
#[\PHPUnit\Framework\Attributes\CoversClass(package::class)]
final class installer_test extends \PHPUnit\Framework\TestCase {
    /**
     * Takes out of the installer the parts to test. They are functions of a file that runs on its own.
     */
    public static function setUpBeforeClass(): void {
        parent::setUpBeforeClass();
        if (!class_exists('siteporter_installer_parts\Fixer')) {
            $x = file_get_contents(__DIR__ . '/../../classes/engine/installer.php.tpl');
            $a = strpos($x, '/** What to replace: old address');
            $x = substr($x, $a, strpos($x, '// ---------------------------------------------------------------- Archives.') - $a);
            $f = tempnam(sys_get_temp_dir(), 'siteporter');
            file_put_contents($f, "<?php namespace siteporter_installer_parts;\nfunction root() { return '/new/web'; }\n$x");
            require($f);
            unlink($f);
        }
    }

    /**
     * Gives a fixer from one address to another.
     *
     * @param string $old
     * @param string $new
     */
    private function fixer(string $old, string $new): object {
        $c = '\siteporter_installer_parts\Fixer';
        return new $c(\siteporter_installer_parts\replacements(['address' => $new], ['address' => $old]));
    }

    /**
     * Texts before and after.
     */
    public static function texts_provider(): array {
        return [
            'link' => ['<a href="https://old.example.org/a">', '<a href="https://new.example.com/site/a">'],
            'http too' => ['http://old.example.org', 'https://new.example.com/site'],
            'without protocol' => ['src="//old.example.org/a.png"', 'src="//new.example.com/site/a.png"'],
            'JSON' => ['{"u":"https:\/\/old.example.org\/a"}', '{"u":"https:\/\/new.example.com\/site\/a"}'],
            'encoded' => ['?u=https%3A%2F%2Fold.example.org%2Fa', '?u=https%3A%2F%2Fnew.example.com%2Fsite%2Fa'],
            'longer names stay' => ['https://old.example.org.uk https://old.example.orgs https://old.example.org:81', null],
            'other names stay' => ['https://very.old.example.org old.example.org', null],
            'end of sentence' => ['See https://old.example.org.', 'See https://new.example.com/site.'],
        ];
    }

    /**
     * Plain texts.
     *
     * @dataProvider texts_provider
     * @param string $x
     * @param string|null $y
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('texts_provider')]
    public function test_texts(string $x, ?string $y): void {
        $this->assertSame($y ?? $x, $this->fixer('https://old.example.org', 'https://new.example.com/site')->fix($x));
    }

    /**
     * Serialized values have lengths, also one inside the other.
     */
    public function test_serialized(): void {
        $f = $this->fixer('https://old.example.org', 'https://new.example.com/site');
        $v = function ($w) {
            $o = new \stdClass();
            $o->url = "$w/ü 😀";
            $o->{"key of $w"} = [1, 1.5, true, null, -3, '', 'x";}', "$w"];
            return serialize(['a' => $o, 'deep' => serialize([$w => serialize("$w/x")]), 'json' => json_encode(["$w/j"])]);
        };
        $x = $f->fix($v('https://old.example.org'));
        $this->assertSame($v('https://new.example.com/site'), $x);
        // phpcs:ignore moodle.PHP.ForbiddenFunctions.Found
        $this->assertNotFalse(unserialize($x));
        // What only looks serialized is treated as text.
        $this->assertSame('a:1:{broken https://new.example.com/site', $f->fix('a:1:{broken https://old.example.org'));
        $this->assertSame("s:3:\"https://new.example.com/site\";", $f->fix("s:3:\"https://old.example.org\";"));
    }

    /**
     * The installer is a valid program, and each package has its own.
     */
    public function test_program(): void {
        $f = tempnam(sys_get_temp_dir(), 'siteporter');
        file_put_contents($f, "<?php // BEGIN\n");
        $x = package::installer(['id' => "it's"], $f);
        unlink($f);
        $this->assertStringContainsString("'id' => 'it\\'s'", $x);
        $this->assertNotEmpty(token_get_all($x, TOKEN_PARSE));
    }
}
