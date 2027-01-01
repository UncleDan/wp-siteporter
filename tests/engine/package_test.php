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
 * Tests of the packages: what goes in comes out the same.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \SitePorter\Engine\package
 */
#[\PHPUnit\Framework\Attributes\CoversClass(package::class)]
final class package_test extends TestCase {
    /** @var string A password. */
    const PASSWORD = 'correct horse 1 è';

    /** @var string[] Folders to delete. */
    private $folders = [];

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    protected function tearDown(): void {
        foreach ($this->folders as $d) {
            array_map('unlink', glob("$d/*"));
            rmdir($d);
        }
        parent::tearDown();
    }

    /**
     * Makes a folder with files.
     *
     * @param string[] $files
     */
    private function folder(array $files): string {
        $d = sys_get_temp_dir() . '/siteporter' . bin2hex(random_bytes(6));
        mkdir($d);
        foreach ($files as $n => $x) {
            file_put_contents("$d/$n", $x);
        }
        $this->folders[] = $d;
        return $d;
    }

    /**
     * Reads a package back, as the installer does.
     *
     * @param package $x
     * @param string $key
     * @return array Code files, database rows by table, private files, configuration.
     */
    private function read(package $x, string $key): array {
        $r = ['code' => [], 'rows' => [], 'files' => [], 'config' => null];
        foreach ($x->files() as [$f, $name]) {
            if (substr($name, -4) !== '.zip') {
                continue;
            }
            $z = new \ZipArchive();
            $this->assertTrue($z->open($f, \ZipArchive::CHECKCONS), $name);
            for ($i = 0; $i < $z->numFiles; $i++) {
                $n = $z->getNameIndex($i);
                $c = $z->getFromIndex($i);
                if (strpos($n, 'site/') === 0) {
                    $r['code'][substr($n, 5)] = $c;
                    continue;
                }
                $n = substr($n, 5);
                $c = crypt::open($c, $key, $x->state()['id'], $n);
                $this->assertIsArray($c, $n);
                if (strpos($n, 'db-') === 0) {
                    $r['rows'][$c['t']] = array_merge($r['rows'][$c['t']] ?? [], $c['r']);
                } else if ($n === 'config') {
                    $r['config'] = $c;
                } else {
                    foreach ($c as $y) {
                        $k = $y['r'] . '/' . $y['n'];
                        $this->assertSame(strlen($r['files'][$k] ?? ''), $y['o']);
                        $r['files'][$k] = ($r['files'][$k] ?? '') . $y['d'];
                    }
                }
            }
            $z->close();
        }
        return $r;
    }

    /**
     * Code, large files, database and configuration, in several archives and in many short steps.
     */
    public function test_round_trip(): void {
        $p = new test_platform();
        $large = random_bytes(9000000);
        $code = ['index.php' => '<?php // è', 'empty.txt' => '', 'large.bin' => $large, 'config.php' => 'secret'];
        for ($i = 0; $i < 4; $i++) {
            $code["random$i.bin"] = random_bytes(5000000);
        }
        $p->code = $this->folder($code);
        $p->put('plan', ['name' => 'Ünï 😀 "quotes" \\ ' . str_repeat('x', 5000)]);
        $keys = crypt::keys(self::PASSWORD);
        $key = base64_decode($keys['key']);
        $id = package::create($p, 'backup', $keys, 10485760);
        $steps = 0;
        do {
            // A new object each time: nothing may depend on what is in memory.
            $x = new package($p, $id, $key);
            $done = $x->advance(0);
            $steps++;
        } while (!$done && $steps < 1000);
        $this->assertTrue($x->ready());
        $this->assertGreaterThan(5, $steps);
        $this->assertGreaterThan(2, count($x->state()['parts']));
        $r = $this->read($x, $key);
        unset($code['config.php'], $code['large.bin']);
        ksort($code);
        ksort($r['code']);
        $this->assertSame(array_keys($code), array_keys($r['code']));
        $this->assertTrue($code === $r['code']);
        $this->assertTrue($large === $r['files']['code/large.bin']);
        $this->assertSame($p->config(), $r['config']['config']);
        foreach ($r['config']['tables'] as $t => $y) {
            $this->assertCount($y['rows'], $r['rows'][$t] ?? [], $t);
        }
        foreach ($x->files() as $i => [$f, $name]) {
            $this->assertMatchesRegularExpression(
                '/^siteporter-[a-z]+-backup-20270101-\d{6}-' . substr($id, 0, 7) . '(\.part\d\d\.zip|-installer\.php\.txt)$/',
                $name
            );
            if (substr($name, -4) === '.zip') {
                $this->assertSame(hash_file('sha256', $f), $x->state()['parts'][$i]['sha256']);
                $this->assertLessThan(10485760 + 5500000, filesize($f));
                $this->assertStringNotContainsString('secret', (string) file_get_contents($f));
            }
        }
        package::delete($p, $id);
        $this->assertDirectoryDoesNotExist(package::dir($p, $id));
    }

    /**
     * A step cut short leaves something more in the archive: the next one starts again from the last position saved.
     */
    public function test_interrupted(): void {
        $p = new test_platform();
        $code = [];
        for ($i = 0; $i < 12; $i++) {
            $code["file$i.bin"] = random_bytes(4000000);
        }
        $p->code = $this->folder($code);
        $keys = crypt::keys(self::PASSWORD);
        $key = base64_decode($keys['key']);
        $id = package::create($p, 'backup', $keys, 1 << 30);
        $d = package::dir($p, $id);
        $cuts = 0;
        for ($i = 0; $i < 1000; $i++) {
            $state = file_get_contents("$d/state.json");
            $x = new package($p, $id, $key);
            $done = $x->advance(0);
            unset($x);
            if (!$done && $i % 2 === 0 && !in_array(json_decode($state)->phase, ['database', 'sums'], true)) {
                file_put_contents("$d/state.json", $state);
                $f = glob("$d/part*.zip");
                if ($f) {
                    file_put_contents(end($f), 'garbage', FILE_APPEND);
                }
                $cuts++;
                continue;
            }
            if ($done) {
                break;
            }
        }
        $this->assertGreaterThan(4, $cuts);
        $r = $this->read(new package($p, $id), $key);
        ksort($code);
        ksort($r['code']);
        $this->assertTrue($code === $r['code']);
        package::delete($p, $id);
    }

    /**
     * Wrong key, other name, damage.
     */
    public function test_encryption(): void {
        $k = random_bytes(32);
        $x = crypt::close(['a' => 'b'], $k, 'p1', 'n1');
        $this->assertSame(['a' => 'b'], crypt::open($x, $k, 'p1', 'n1'));
        $this->assertFalse(crypt::open($x, random_bytes(32), 'p1', 'n1'));
        $this->assertFalse(crypt::open($x, $k, 'p2', 'n1'));
        $this->assertFalse(crypt::open($x, $k, 'p1', 'n2'));
        $x[strlen($x) - 1] = chr(ord($x[strlen($x) - 1]) ^ 1);
        $this->assertFalse(crypt::open($x, $k, 'p1', 'n1'));
    }

    /**
     * Identifiers cannot lead to other folders.
     */
    public function test_identifier(): void {
        $this->expectException(problem::class);
        package::dir(new test_platform(), '../../x');
    }
}
