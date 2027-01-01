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
 * Tests of the work: plans, destinations, retention, emails and log.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \SitePorter\Engine\runner
 */
#[\PHPUnit\Framework\Attributes\CoversClass(runner::class)]
final class runner_test extends TestCase {
    /** @var test_platform */
    private $p;

    /** @var runner */
    private $r;

    /** @var string[] Files of the simulated Dropbox. */
    private $remote = [];

    /** @var bool */
    private $broken = false;

    /** @var string */
    private $code;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->p = new test_platform();
        $this->code = sys_get_temp_dir() . '/siteporter' . bin2hex(random_bytes(6));
        mkdir($this->code);
        file_put_contents("$this->code/index.php", '<?php');
        $this->p->code = $this->code;
        $this->r = new runner($this->p);
        http::$fake = function ($method, $url, $headers, $body) {
            return $this->dropbox($url, $headers, $body);
        };
    }

    protected function tearDown(): void {
        http::$fake = null;
        foreach ($this->p->all('run') as $x) {
            if ($x['package']) {
                package::delete($this->p, $x['package']);
            }
        }
        unlink("$this->code/index.php");
        rmdir($this->code);
        parent::tearDown();
    }

    /**
     * A very small Dropbox.
     *
     * @param string $url
     * @param array $headers
     * @param string|null $body
     */
    private function dropbox(string $url, array $headers, ?string $body): array {
        if (strpos($url, 'oauth2/token')) {
            return [200, [], '{"access_token":"t","expires_in":14400}'];
        }
        if ($this->broken) {
            return [507, [], '{"error_summary":"insufficient_space"}'];
        }
        $a = json_decode($headers['Dropbox-API-Arg'] ?? (string) $body, true);
        if (strpos($url, 'upload_session/start')) {
            $this->remote['session'] = (string) $body;
            return [200, [], '{"session_id":"s"}'];
        }
        if (strpos($url, 'upload_session/append')) {
            $this->remote['session'] .= $body;
            return [200, [], 'null'];
        }
        if (strpos($url, 'upload_session/finish')) {
            $x = $this->remote['session'] . $body;
            unset($this->remote['session']);
            $this->remote[$a['commit']['path']] = $x;
            return [200, [], json_encode(['size' => strlen($x), 'path_lower' => $a['commit']['path'], 'path_display' => $a['commit']['path'], 'id' => $a['commit']['path']])];
        }
        if (strpos($url, 'delete')) {
            unset($this->remote[$a['path']]);
            return [200, [], '{}'];
        }
        return [404, [], $url];
    }

    /**
     * Creates a destination and a plan.
     *
     * @param array $plan
     */
    private function plan(array $plan = []): array {
        $this->r->set_password('a long password');
        $d = $this->p->put('destination', ['name' => 'Cloud', 'type' => 'dropbox', 'tested' => 0, 'error' => null,
            'data' => $this->p->seal(json_encode(['user' => 'u', 'password' => 'p', 'refresh' => 'r']))]);
        $id = $this->p->put('plan', $plan + ['name' => 'Nightly', 'active' => true, 'repeat' => 'daily', 'time' => '02:30', 'weekdays' => [],
            'positions' => [], 'monthday' => null, 'destinations' => [$d], 'here' => true, 'keep' => 'last', 'howmany' => 2, 'next' => $this->p->time]);
        return $this->p->get('plan', $id);
    }

    /**
     * Works until there is nothing left to do now.
     */
    private function work(): void {
        for ($i = 0; $i < 30; $i++) {
            $this->r->tick(20);
        }
    }

    /**
     * One more day.
     */
    private function day(): void {
        $this->p->time += 86400;
        $this->work();
    }

    /**
     * A plan starts once, arrives everywhere, and the old ones go away.
     */
    public function test_plan_and_retention(): void {
        $this->plan();
        $this->assertTrue($this->r->busy());
        $this->work();
        $this->assertFalse($this->r->busy());
        $runs = $this->p->all('run');
        $this->assertCount(1, $runs);
        $x = reset($runs);
        $this->assertSame('ok', $x['state']);
        $this->assertSame('', $x['key']);
        $this->assertCount(2, $this->remote);
        foreach ((new package($this->p, $x['package']))->files() as [$f, $n]) {
            $this->assertSame(file_get_contents($f), $this->remote["/$n"]);
        }
        $this->day();
        $this->day();
        $this->assertCount(2, $this->p->all('run'));
        $this->assertCount(4, $this->remote);
        $this->assertArrayNotHasKey($x['id'], $this->p->all('run'));
        $this->assertDirectoryDoesNotExist(package::dir($this->p, $x['package']));
        $this->assertSame([], $this->p->mails);
    }

    /**
     * A destination that does not work keeps its last good copies, and the administrators know it.
     */
    public function test_broken_destination(): void {
        $this->plan(['here' => false]);
        $this->work();
        $runs = $this->p->all('run');
        $first = reset($runs);
        $this->assertFalse($first['here']);
        $good = array_keys($this->remote);
        $this->broken = true;
        for ($i = 0; $i < 3; $i++) {
            $this->day();
            for ($j = 1; $j <= runner::TRIES; $j++) {
                $this->p->time += 300 * $j;
                $this->work();
            }
        }
        $this->assertSame($good, array_keys($this->remote));
        $this->assertArrayHasKey($first['id'], $this->p->all('run'));
        $runs = $this->p->all('run');
        $x = end($runs);
        $this->assertSame('partial', $x['state']);
        $this->assertTrue($x['here'], 'What did not arrive stays on this server');
        $this->assertCount(3, $this->p->mails);
        $this->assertStringContainsString('Cloud', $this->p->mails[0][2]);
        $this->assertNotEmpty($this->r->journal->entries(true));
    }

    /**
     * Retention by age never deletes the latest one.
     */
    public function test_retention_by_days(): void {
        $plan = $this->plan(['keep' => 'days', 'howmany' => 3, 'destinations' => []]);
        $this->work();
        for ($i = 0; $i < 5; $i++) {
            $this->day();
        }
        $this->assertCount(4, $this->p->all('run'));
        $this->p->time += 90 * 86400;
        $this->r->prune($plan);
        $this->assertCount(1, $this->p->all('run'));
    }

    /**
     * After a long stop only one backup starts.
     */
    public function test_long_stop(): void {
        $this->plan(['destinations' => []]);
        $this->work();
        $this->p->time += 30 * 86400;
        $this->work();
        $this->assertCount(2, $this->p->all('run'));
    }

    /**
     * Who receives the emails, and when.
     */
    public function test_emails(): void {
        $j = $this->r->journal;
        $this->assertSame(['when' => 'errors', 'who' => 'admins', 'others' => []], $j->choices());
        $j->report('good', false);
        $this->assertSame([], $this->p->mails);
        $j->report('bad', true);
        $this->assertSame(['admin@example.org'], array_column($this->p->mails, 0));
        $this->r->setting('mail', ['when' => 'always', 'who' => 'both', 'others' => ['x@example.org', 'admin@example.org']]);
        $this->p->mails = [];
        $j->report('good', false);
        $this->assertSame(['admin@example.org', 'x@example.org'], array_column($this->p->mails, 0));
        $this->r->setting('mail', ['when' => 'always', 'who' => 'others', 'others' => ['x@example.org']]);
        $this->p->mails = [];
        $j->report('good', false);
        $this->assertSame(['x@example.org'], array_column($this->p->mails, 0));
        $this->r->setting('mail', ['when' => 'never', 'who' => 'both', 'others' => ['x@example.org']]);
        $this->p->mails = [];
        $j->report('bad', true);
        $this->assertSame([], $this->p->mails);
        $this->p->mailworks = false;
        $this->assertFalse($j->send('test'));
        $this->assertStringContainsString('x@example.org', $j->entries(true)[0][1]);
    }

    /**
     * The log does not grow for ever.
     */
    public function test_log_length(): void {
        for ($i = 0; $i < journal::KEEP + 5; $i++) {
            $this->r->journal->add('plan', "n$i");
        }
        $l = $this->r->journal->entries();
        $this->assertCount(journal::KEEP, $l);
        $this->assertStringContainsString('n' . (journal::KEEP + 4), $l[0][1]);
    }

    /**
     * Only one works at a time, and deleting works everywhere.
     */
    public function test_lock_and_delete(): void {
        $this->plan();
        $other = new runner($this->p);
        $this->assertTrue($other->lock());
        $this->work();
        $this->assertSame([], $this->p->all('run'));
        $other->unlock();
        $this->work();
        $runs = $this->p->all('run');
        $this->assertTrue($this->r->delete(key($runs)));
        $this->assertSame([], $this->p->all('run'));
        $this->assertSame([], $this->remote);
    }
}
