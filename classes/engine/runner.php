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

use SitePorter\Engine\destination\destination;

/**
 * Carries out transfers and backups: starts the plans when it is their time, goes on with what is under way, sends the
 * files to the destinations and deletes the backups that are too many.
 *
 * It works for a few seconds at a time, from the scheduled task or from the open page, never both at once.
 *
 * A run is: kind, plan, started, finished, state (running, ok, partial, failed), phase (create, send, end), package, name,
 * bytes, here, key, copies, error. Its copies, by destination, are: state (waiting, done, failed), cursor, remote, tries,
 * error, retry.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class runner {
    /** Attempts before giving up with a destination. */
    const TRIES = 5;

    /** Seconds after which work still under way is given up. */
    const TOOLONG = 172800;

    /** @var platform */
    private $p;

    /** @var journal */
    public $journal;

    /** @var resource|null */
    private $lock = null;

    /**
     * Constructor.
     *
     * @param platform $platform
     */
    public function __construct(platform $platform) {
        $this->p = $platform;
        $this->journal = new journal($platform);
    }

    /**
     * Takes the only right to work. False if someone else has it.
     */
    public function lock(): bool {
        $d = $this->p->work_dir();
        $h = @fopen("$d/lock", 'c');
        if (!$h) {
            throw new problem('write', 'lock');
        }
        if (!flock($h, LOCK_EX | LOCK_NB)) {
            fclose($h);
            return false;
        }
        $this->lock = $h;
        return true;
    }

    /**
     * Gives it back.
     */
    public function unlock(): void {
        if ($this->lock) {
            flock($this->lock, LOCK_UN);
            fclose($this->lock);
            $this->lock = null;
        }
    }

    /**
     * Chooses the password of the backups. Only the key derived from it is kept, encrypted: backups start with nobody
     * in front of them.
     *
     * @param string $password
     */
    public function set_password(string $password): void {
        $this->setting('keys', $this->p->seal(json_encode(crypt::keys($password))));
    }

    /**
     * Salt, key and hash of the password of the backups, or null.
     */
    public function keys(): ?array {
        $x = $this->setting('keys');
        return $x ? json_decode($this->p->unseal($x), true) : null;
    }

    /**
     * Reads or writes a setting.
     *
     * @param string $name
     * @param mixed $value
     * @return mixed
     */
    public function setting(string $name, $value = null) {
        $l = $this->p->all('setting');
        $r = reset($l) ?: [];
        if ($value !== null) {
            $r[$name] = $value;
            $this->p->put('setting', $r);
        }
        return $r[$name] ?? null;
    }

    /**
     * Largest size of an archive, in bytes.
     */
    public function part_size(): int {
        return ((int) ($this->setting('partsize') ?: 1024)) * 1048576;
    }

    /**
     * Puts a new run in the queue.
     *
     * @param string $kind "transfer" or "backup".
     * @param array|null $plan
     * @param array|null $keys For transfers: what crypt::keys() gave.
     */
    public function start(string $kind, ?array $plan = null, ?array $keys = null): int {
        $this->journal->add($kind, $plan['name'] ?? '');
        return $this->p->put('run', [
            'kind' => $kind, 'plan' => $plan['id'] ?? 0, 'planname' => $plan['name'] ?? '', 'started' => $this->p->now(), 'finished' => 0,
            'state' => 'running', 'phase' => 'create', 'package' => '', 'name' => '', 'bytes' => 0, 'here' => false,
            'key' => $keys ? $this->p->seal(json_encode($keys)) : '', 'copies' => [], 'error' => null,
        ]);
    }

    /**
     * True if there is something to do now. Cheap: it is asked every minute.
     */
    public function busy(): bool {
        foreach ($this->p->all('run') as $r) {
            if ($r['state'] === 'running') {
                return true;
            }
        }
        foreach ($this->p->all('plan') as $x) {
            if ($x['active'] && $x['next'] && $x['next'] <= $this->p->now()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Starts what is due and goes on with what is under way.
     *
     * @param float $seconds
     */
    public function tick(float $seconds): void {
        if (!$this->lock()) {
            return;
        }
        $end = microtime(true) + $seconds;
        try {
            foreach ($this->p->all('plan') as $plan) {
                if ($plan['active'] && $plan['next'] && $plan['next'] <= $this->p->now()) {
                    // After a long stop only one backup starts.
                    $plan['next'] = schedule::next($plan, $this->p->now(), $this->p->timezone());
                    $this->p->put('plan', $plan);
                    $this->start('backup', $plan);
                }
            }
            $runs = $this->p->all('run');
            ksort($runs);
            foreach ($runs as $r) {
                if ($r['state'] === 'running') {
                    $this->advance($r, $end);
                    if (microtime(true) >= $end) {
                        break;
                    }
                }
            }
        } finally {
            $this->unlock();
        }
    }

    /**
     * Destinations still to be reached.
     *
     * @param array $r Run.
     * @return int[]
     */
    private static function waiting(array $r): array {
        return array_keys(array_filter($r['copies'], function ($c) {
            return $c['state'] === 'waiting';
        }));
    }

    /**
     * Goes on with a run.
     *
     * @param array $r
     * @param float $end
     */
    private function advance(array $r, float $end): void {
        if ($r['started'] < $this->p->now() - self::TOOLONG) {
            if ($r['phase'] === 'create') {
                $this->fail($r, $this->p->t('err_toolong'));
                return;
            }
            foreach (self::waiting($r) as $d) {
                $r['copies'][$d]['state'] = 'failed';
                $r['copies'][$d]['error'] = $r['copies'][$d]['error'] ?: $this->p->t('err_toolong');
            }
            $this->p->put('run', $r);
        }
        if ($r['phase'] === 'create') {
            try {
                if (!$this->build($r, $end)) {
                    return;
                }
            } catch (\Throwable $x) {
                $this->fail($r, $this->p->explain($x));
                return;
            }
        }
        foreach (self::waiting($r) as $d) {
            if ($r['copies'][$d]['retry'] <= $this->p->now()) {
                $this->send($r, $d, $end);
                if (microtime(true) >= $end) {
                    break;
                }
            }
        }
        if (!self::waiting($r)) {
            $this->finish($r);
        }
    }

    /**
     * Works on the package. True when it is ready.
     *
     * @param array $r
     * @param float $end
     */
    private function build(array &$r, float $end): bool {
        $keys = $r['key'] !== '' ? json_decode($this->p->unseal($r['key']), true) : $this->keys();
        if (!$keys) {
            throw new problem('nopassword');
        }
        if ($r['package'] === '') {
            $this->check_space();
            $r['package'] = package::create($this->p, $r['kind'], $keys, $this->part_size());
            $r['here'] = true;
            $this->p->put('run', $r);
        }
        $x = new package($this->p, $r['package'], base64_decode($keys['key']));
        if (!$x->advance($end)) {
            return false;
        }
        $s = $x->state();
        $r = ['name' => $s['name'], 'bytes' => $x->bytes(), 'phase' => 'send', 'key' => '',
            'missing' => $s['missingcount'], 'missingfiles' => $s['missing']] + $r;
        $plan = $r['plan'] ? $this->p->get('plan', $r['plan']) : null;
        foreach ($plan['destinations'] ?? [] as $d) {
            if ($this->p->get('destination', $d)) {
                $r['copies'][$d] = ['state' => 'waiting', 'cursor' => [], 'remote' => [], 'tries' => 0, 'error' => null, 'retry' => 0];
            }
        }
        $this->p->put('run', $r);
        $this->journal->add('ready', $this->about($r));
        return true;
    }

    /**
     * Name, size and duration of a package, for log and emails.
     *
     * @param array $r
     */
    private function about(array $r): array {
        $s = max(0, ($r['finished'] ?: $this->p->now()) - $r['started']);
        return ['name' => $r['name'], 'size' => max(1, (int) round($r['bytes'] / 1048576)) . ' MB',
            'time' => sprintf('%d:%02d:%02d', $s / 3600, $s / 60 % 60, $s % 60), 'date' => $this->p->date($r['started'])];
    }

    /**
     * Stops at once if there is clearly no room.
     */
    private function check_space(): void {
        $last = 0;
        foreach ($this->p->all('run') as $r) {
            $last = $r['bytes'] ?: $last;
        }
        $free = function_exists('disk_free_space') ? @disk_free_space($this->p->work_dir()) : false;
        if ($free !== false && $free < max(1e8, $last * 1.2)) {
            throw new problem('space');
        }
    }

    /**
     * Sends the files to a destination, one piece after another.
     *
     * @param array $r
     * @param int $d
     * @param float $end
     */
    private function send(array &$r, int $d, float $end): void {
        $c = &$r['copies'][$d];
        $to = null;
        $files = [];
        try {
            $record = $this->p->get('destination', $d);
            if (!$record) {
                $c['tries'] = self::TRIES;
                throw new problem('nodestination');
            }
            $files = (new package($this->p, $r['package']))->files();
            $to = destination::of($this->p, $record);
            while (isset($files[count($c['remote'])])) {
                [$path, $name] = $files[count($c['remote'])];
                if (!is_file($path)) {
                    throw new problem('gone');
                }
                $c['cursor'] = $to->piece($path, $name, $c['cursor']);
                if (isset($c['cursor']['done'])) {
                    $c['remote'][] = $c['cursor']['done'];
                    $c['cursor'] = [];
                }
                $this->p->put('run', $r);
                if (microtime(true) >= $end && isset($files[count($c['remote'])])) {
                    return;
                }
            }
            $c = ['state' => 'done', 'error' => null, 'retry' => 0] + $c;
            $to->result(null);
            $this->journal->add('sent', ['name' => $r['name'], 'to' => $record['name']]);
        } catch (\Throwable $x) {
            $m = $this->p->explain($x);
            if ($to && isset($files[count($c['remote'])])) {
                try {
                    $to->cancel($files[count($c['remote'])][1], $c['cursor']);
                } catch (\Throwable $y) {
                    $c['cursor'] = [];
                }
            }
            $c['cursor'] = [];
            $c['error'] = $m;
            $c['tries']++;
            $c['retry'] = $this->p->now() + 300 * $c['tries'];
            $this->journal->add('notsent', ['name' => $r['name'], 'to' => $this->name($d), 'why' => $m, 'n' => min($c['tries'], self::TRIES), 'of' => self::TRIES], true);
            if ($c['tries'] >= self::TRIES) {
                $c['state'] = 'failed';
                try {
                    while ($to && $c['remote']) {
                        $to->delete(end($c['remote'])); // Half a backup is of no use.
                        array_pop($c['remote']);
                    }
                } catch (\Throwable $y) {
                    $c['cursor'] = [];
                }
            }
            if ($to) {
                $to->result($m);
            }
        }
        $this->p->put('run', $r);
    }

    /**
     * Name of a destination.
     *
     * @param int $d
     */
    private function name(int $d): string {
        return $this->p->get('destination', $d)['name'] ?? "#$d";
    }

    /**
     * Closes a run.
     *
     * @param array $r
     */
    private function finish(array $r): void {
        $bad = [];
        foreach ($r['copies'] as $d => $c) {
            if ($c['state'] === 'failed') {
                $bad[] = $this->name($d) . ' (' . $c['error'] . ')';
            }
        }
        $r = ['state' => $bad ? 'partial' : 'ok', 'finished' => $this->p->now(), 'phase' => 'end'] + $r;
        $plan = $r['plan'] ? $this->p->get('plan', $r['plan']) : null;
        if (!$bad && $plan && !$plan['here'] && $r['copies']) {
            $this->drop($r); // It leaves this server only when it has arrived everywhere.
        }
        $a = $this->about($r);
        $text = [$this->p->t($r['kind'] === 'backup' ? 'mail_done' : 'mail_transferdone', $a)];
        foreach ($r['copies'] as $d => $c) {
            if ($c['state'] === 'done') {
                $text[] = $this->p->t('mail_arrived', $this->name($d));
            }
        }
        if ($bad) {
            $text[] = $this->p->t('mail_partial', implode(', ', $bad));
            $this->journal->add('partial', ['name' => $r['name'], 'list' => implode(', ', $bad)], true);
        }
        if (!empty($r['missing'])) {
            $text[] = $this->p->t('mail_missing', $r['missing']);
            $this->journal->add('missing', ['name' => $r['name'], 'n' => $r['missing']], true);
        }
        if ($r['here']) {
            $text[] = $this->p->t('mail_here');
        }
        $this->p->put('run', $r);
        $this->journal->report(implode("\n\n", $text), $bad || !empty($r['missing']));
        if ($plan) {
            $this->prune($plan);
        }
    }

    /**
     * Gives up on a run.
     *
     * @param array $r
     * @param string $why
     */
    private function fail(array $r, string $why): void {
        $this->drop($r);
        $this->p->put('run', ['state' => 'failed', 'phase' => 'end', 'error' => $why, 'finished' => $this->p->now(), 'key' => ''] + $r);
        $a = ['date' => $this->p->date($r['started']), 'why' => $why];
        $this->journal->add($r['kind'] . 'failed', $why, true);
        $this->journal->report($this->p->t($r['kind'] === 'backup' ? 'mail_failed' : 'mail_transferfailed', $a), true);
    }

    /**
     * Deletes the files from this server.
     *
     * @param array $r
     */
    private function drop(array &$r): void {
        if ($r['package'] !== '') {
            package::delete($this->p, $r['package']);
        }
        $r['here'] = false;
    }

    /**
     * Deletes the backups of a plan that are too many, counting in each place those that are really there: a destination
     * that has not worked for a month does not lose its last good copies. The latest one always stays.
     *
     * @param array $plan
     */
    public function prune(array $plan): void {
        if ($plan['keep'] === 'all' || !$plan['howmany']) {
            return;
        }
        $limit = $this->p->now() - $plan['howmany'] * 86400;
        $runs = array_filter($this->p->all('run'), function ($r) use ($plan) {
            return $r['plan'] === $plan['id'] && in_array($r['state'], ['ok', 'partial'], true);
        });
        krsort($runs);
        $places = [0];
        foreach ($runs as $r) {
            $places = array_merge($places, array_keys($r['copies']));
        }
        foreach (array_unique($places) as $place) {
            $i = 0;
            foreach ($runs as $id => $r) {
                if (!($place ? ($r['copies'][$place]['state'] ?? '') === 'done' : $r['here'])) {
                    continue;
                }
                if ($i++ > 0 && ($plan['keep'] === 'last' ? $i > $plan['howmany'] : $r['started'] < $limit)) {
                    if ($place) {
                        $ok = $this->remove_copy($runs[$id], $place);
                    } else {
                        $this->drop($runs[$id]);
                        $ok = true;
                    }
                    if ($ok) {
                        $this->journal->add('pruned', ['name' => $r['name'], 'from' => $place ? $this->name($place) : $this->p->t('here')]);
                    }
                    $this->settle($runs[$id]);
                }
            }
        }
    }

    /**
     * Saves a run after something has been deleted, or forgets it if nothing is left of it. True if it is forgotten.
     *
     * @param array $r
     */
    private function settle(array $r): bool {
        if (!$r['here'] && !array_filter(array_column($r['copies'], 'remote'))) {
            $this->p->forget('run', $r['id']);
            return true;
        }
        $this->p->put('run', $r);
        return false;
    }

    /**
     * Deletes a copy from a destination. If it fails the copy stays in the list, and the next backup tries again: false.
     *
     * @param array $r
     * @param int $d
     */
    private function remove_copy(array &$r, int $d): bool {
        $c = &$r['copies'][$d];
        try {
            $record = $this->p->get('destination', $d);
            if ($record) {
                $to = destination::of($this->p, $record);
                while ($c['remote']) {
                    $to->delete(end($c['remote']));
                    array_pop($c['remote']);
                }
            }
            unset($r['copies'][$d]);
            return true;
        } catch (\Throwable $x) {
            $why = $this->p->explain($x);
            $c['error'] = $this->p->t('err_notdeleted', $why);
            $this->journal->add('notdeleted', ['name' => $r['name'], 'from' => $this->name($d), 'why' => $why], true);
            return false;
        }
    }

    /**
     * Deletes a run from every place, by hand. False if somewhere it could not.
     *
     * @param int $id
     */
    public function delete(int $id): bool {
        $r = $this->p->get('run', $id);
        if (!$r) {
            return true;
        }
        foreach (array_keys($r['copies']) as $d) {
            $c = $r['copies'][$d];
            if ($c['cursor']) {
                try {
                    $files = (new package($this->p, $r['package']))->files();
                    destination::of($this->p, $this->p->get('destination', $d))->cancel($files[count($c['remote'])][1], $c['cursor']);
                } catch (\Throwable $x) {
                    $c['cursor'] = [];
                }
            }
            $r['copies'][$d]['cursor'] = [];
            $r['copies'][$d]['state'] = $c['state'] === 'waiting' ? 'failed' : $c['state'];
            $this->remove_copy($r, $d);
        }
        $this->drop($r);
        $this->journal->add('deleted', $r['name'] ?: $this->p->date($r['started']));
        return $this->settle(['state' => 'partial', 'phase' => 'end'] + $r);
    }

    /**
     * How far a run has come.
     *
     * @param array $r
     */
    public function percent(array $r): int {
        if ($r['state'] !== 'running') {
            return 100;
        }
        if ($r['phase'] !== 'create') {
            $left = count(self::waiting($r));
            return 70 + (int) (30 * (count($r['copies']) - $left) / max(1, count($r['copies'])));
        }
        if ($r['package'] === '') {
            return 0;
        }
        return (int) ((new package($this->p, $r['package']))->percent() * 0.7);
    }
}
