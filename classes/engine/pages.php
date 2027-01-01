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

use SitePorter\Engine\destination\cloud;
use SitePorter\Engine\destination\destination;

/**
 * The pages, the same on every platform. Permissions and token are checked before getting here.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pages {
    /** @var platform */
    private $p;

    /** @var web */
    private $w;

    /** @var runner */
    private $r;

    /**
     * Constructor.
     *
     * @param platform $platform
     * @param web $web
     */
    public function __construct(platform $platform, web $web) {
        $this->p = $platform;
        $this->w = $web;
        $this->r = new runner($platform);
    }

    /**
     * Carries out an action sent with a form.
     *
     * @param string $action
     * @param array $in
     * @return array Either "json", "location", or "ok" and "error" with a message and "to" with the next page.
     */
    public function action(string $action, array $in): array {
        $known = ['transfer', 'password', 'size', 'now', 'advance', 'delete', 'plan', 'planrun', 'plandelete',
            'destination', 'test', 'connect', 'destinationdelete', 'mail', 'mailtest', 'logclear'];
        if (!in_array($action, $known, true)) {
            return ['error' => $this->p->t('err_unexpected')];
        }
        try {
            return $this->{"do_$action"}($in);
        } catch (\Throwable $x) {
            return ['error' => $this->p->explain($x), 'to' => $this->back($action, $in)];
        }
    }

    /**
     * Where to go after an error.
     *
     * @param string $action
     * @param array $in
     */
    private function back(string $action, array $in): array {
        if ($action === 'plan') {
            return ['view' => 'plan', 'id' => (int) ($in['id'] ?? 0), 'again' => 1];
        }
        if ($action === 'destination') {
            return ['view' => 'destination', 'id' => (int) ($in['id'] ?? 0), 'type' => self::text($in, 'type'), 'again' => 1];
        }
        return [];
    }

    /**
     * A field as text.
     *
     * @param array $in
     * @param string $k
     */
    private static function text(array $in, string $k): string {
        return isset($in[$k]) && is_string($in[$k]) ? $in[$k] : '';
    }

    /**
     * A field as a list of numbers.
     *
     * @param array $in
     * @param string $k
     * @return int[]
     */
    private static function numbers(array $in, string $k): array {
        return array_values(array_unique(array_map('intval', array_filter((array) ($in[$k] ?? []), 'is_scalar'))));
    }

    /**
     * A new password, written twice.
     *
     * @param array $in
     */
    private static function new_password(array $in): string {
        $x = self::text($in, 'password');
        if (mb_strlen($x) < 12) {
            throw new problem('passwordshort');
        }
        if (strlen($x) > 72) {
            throw new problem('passwordlong');
        }
        if ($x !== self::text($in, 'password2')) {
            throw new problem('passworddifferent');
        }
        return $x;
    }

    /**
     * Stops if a package is already being created.
     */
    private function only_one(): void {
        foreach ($this->p->all('run') as $r) {
            if ($r['state'] === 'running' && $r['phase'] === 'create') {
                throw new problem('already');
            }
        }
    }

    /**
     * Starts the package for a transfer.
     *
     * @param array $in
     */
    private function do_transfer(array $in): array {
        $x = self::new_password($in);
        $this->only_one();
        $this->p->check();
        if (!empty($in['close']) && $this->w->can_close()) {
            $this->w->close();
        }
        $this->r->start('transfer', null, crypt::keys($x));
        return ['ok' => $this->p->t('ok_started'), 'to' => ['work' => 1]];
    }

    /**
     * Chooses the password of the backups.
     *
     * @param array $in
     */
    private function do_password(array $in): array {
        if (!$this->w->is_my_password(self::text($in, 'mine'))) {
            sleep(1);
            throw new problem('mypassword');
        }
        $x = self::new_password($in);
        $this->only_one();
        $this->r->set_password($x);
        $this->r->journal->add('password');
        return ['ok' => $this->p->t('ok_password')];
    }

    /**
     * Chooses the size of the archives.
     *
     * @param array $in
     */
    private function do_size(array $in): array {
        $n = (int) self::text($in, 'partsize');
        if ($n < 10 || $n > 3900) {
            throw new problem('partsize');
        }
        $this->r->setting('partsize', $n);
        return ['ok' => $this->p->t('ok_saved')];
    }

    /**
     * Starts a backup by hand.
     *
     * @param array $in
     */
    private function do_now(array $in): array {
        if (!$this->r->keys()) {
            throw new problem('nopassword');
        }
        $this->only_one();
        $this->p->check();
        $this->r->start('backup');
        return ['ok' => $this->p->t('ok_started'), 'to' => ['work' => 1]];
    }

    /**
     * The open page carries the work on, without waiting for the scheduled task.
     *
     * @param array $in
     */
    private function do_advance(array $in): array {
        $id = (int) ($in['id'] ?? 0);
        $r = $this->p->get('run', $id);
        if ($r && $r['state'] === 'running') {
            if (function_exists('ignore_user_abort')) {
                ignore_user_abort(true);
            }
            $max = (int) ini_get('max_execution_time');
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            $this->r->tick($max > 0 ? min(8, $max / 4) : 8);
            $r = $this->p->get('run', $id);
        }
        $waits = false;
        if ($r && $r['state'] === 'running' && $r['phase'] === 'send') {
            $waits = !array_filter($r['copies'], function ($c) {
                return $c['state'] === 'waiting' && !$c['retry'];
            });
        }
        return ['json' => ['percent' => $r ? $this->r->percent($r) : 100, 'done' => !$r || $r['state'] !== 'running' || $waits]];
    }

    /**
     * Deletes a package from every place.
     *
     * @param array $in
     */
    private function do_delete(array $in): array {
        for ($i = 0; !$this->r->lock(); $i++) {
            if ($i > 20) {
                throw new problem('busy');
            }
            usleep(500000);
        }
        try {
            $ok = $this->r->delete((int) ($in['id'] ?? 0));
        } finally {
            $this->r->unlock();
        }
        if (!$ok) {
            throw new problem('somewhere');
        }
        return ['ok' => $this->p->t('ok_deleted')];
    }

    /**
     * Saves a plan.
     *
     * @param array $in
     */
    private function do_plan(array $in): array {
        $this->w->keep('form', $in);
        $repeat = self::text($in, 'repeat');
        $keep = self::text($in, 'keep');
        $byweekday = in_array($repeat, ['weekly', 'monthweekday'], true);
        $plan = [
            'name' => mb_substr(trim(self::text($in, 'name')), 0, 80), 'active' => !empty($in['active']), 'repeat' => $repeat,
            'time' => self::text($in, 'time'), 'weekdays' => $byweekday ? self::numbers($in, 'weekdays') : [],
            'positions' => $repeat === 'monthweekday' ? self::numbers($in, 'positions') : [],
            'monthday' => $repeat === 'monthday' ? (int) self::text($in, 'monthday') : null,
            'destinations' => self::numbers($in, 'destinations'), 'here' => !empty($in['here']), 'keep' => $keep,
            'howmany' => $keep === 'last' ? (int) self::text($in, 'last') : ($keep === 'days' ? (int) self::text($in, 'days') : 0),
        ];
        if ($plan['name'] === '') {
            throw new problem('name');
        }
        if (!in_array($repeat, schedule::KINDS, true) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $plan['time'])) {
            throw new problem('time');
        }
        if ($byweekday && (!$plan['weekdays'] || array_diff($plan['weekdays'], range(1, 7)))) {
            throw new problem('weekdays');
        }
        if ($repeat === 'monthweekday' && (!$plan['positions'] || array_diff($plan['positions'], schedule::POSITIONS))) {
            throw new problem('positions');
        }
        if ($repeat === 'monthday' && ($plan['monthday'] < 1 || $plan['monthday'] > 31)) {
            throw new problem('monthday');
        }
        if (array_diff($plan['destinations'], array_keys($this->p->all('destination'))) || (!$plan['here'] && !$plan['destinations'])) {
            throw new problem('where');
        }
        if (!in_array($keep, ['last', 'days', 'all'], true) || ($keep !== 'all' && ($plan['howmany'] < 1 || $plan['howmany'] > 3650))) {
            throw new problem('howmany');
        }
        if ($plan['active'] && !$this->r->keys()) {
            throw new problem('nopassword');
        }
        $plan['next'] = $plan['active'] ? schedule::next($plan, $this->p->now(), $this->p->timezone()) : null;
        $id = (int) ($in['id'] ?? 0);
        $this->p->put('plan', ($id && $this->p->get('plan', $id) ? ['id' => $id] : []) + $plan);
        $this->w->take('form');
        $this->r->journal->add('plan', $plan['name']);
        return ['ok' => $this->p->t('ok_saved')];
    }

    /**
     * Starts a plan by hand.
     *
     * @param array $in
     */
    private function do_planrun(array $in): array {
        $plan = $this->p->get('plan', (int) ($in['id'] ?? 0));
        if (!$this->r->keys()) {
            throw new problem('nopassword');
        }
        $this->only_one();
        if ($plan) {
            $this->r->start('backup', $plan);
        }
        return ['ok' => $this->p->t('ok_started'), 'to' => ['work' => 1]];
    }

    /**
     * Deletes a plan.
     *
     * @param array $in
     */
    private function do_plandelete(array $in): array {
        $x = $this->p->get('plan', (int) ($in['id'] ?? 0));
        if ($x) {
            $this->p->forget('plan', $x['id']);
            $this->r->journal->add('plandeleted', $x['name']);
        }
        return ['ok' => $this->p->t('ok_plandeleted')];
    }

    /**
     * Saves a destination.
     *
     * @param array $in
     */
    private function do_destination(array $in): array {
        $id = (int) ($in['id'] ?? 0);
        $old = $id ? $this->p->get('destination', $id) : null;
        $type = $old['type'] ?? self::text($in, 'type');
        $fields = destination::FIELDS[$type] ?? null;
        if (!$fields) {
            throw new problem('unexpected');
        }
        $this->w->keep('form', array_diff_key($in, ['password' => 1, 'privatekey' => 1]));
        $name = mb_substr(trim(self::text($in, 'name')), 0, 80);
        if ($name === '') {
            throw new problem('name');
        }
        try {
            $before = $old ? destination::data($this->p, $old) : [];
        } catch (problem $x) {
            $before = [];
        }
        $d = [];
        $secrets = false;
        foreach ($fields as $k => [, $secret]) {
            $d[$k] = $secret ? str_replace("\r", '', self::text($in, $k)) : trim(self::text($in, $k));
            $secrets = $secrets || ($secret && $d[$k] !== '');
        }
        // A secret already saved is not sent to another server: if server or user change it has to be written again.
        $same = $before;
        foreach (['server', 'port', 'user', 'security'] as $k) {
            $same = $same && ($before[$k] ?? '') === ($d[$k] ?? '');
        }
        if (!$secrets && $same) {
            $d += ['password' => ''];
            foreach ($fields as $k => [, $secret]) {
                $d[$k] = $secret ? ($before[$k] ?? '') : $d[$k];
            }
        }
        foreach ($fields as $k => [$required]) {
            if ($required && $d[$k] === '') {
                throw new problem('required', $this->p->t("field_{$type}_$k"));
            }
        }
        $this->check_fields($type, $d);
        $cloud = destination::is_cloud($type);
        if (!$secrets && $same) {
            $d += $cloud ? $before : array_intersect_key($before, ['fingerprint' => 1]);
        }
        $record = ['name' => $name, 'type' => $type, 'data' => $this->p->seal(json_encode($d)), 'tested' => 0, 'error' => null];
        $id = $this->p->put('destination', ($old ? ['id' => $id] : []) + $record);
        $this->w->take('form');
        $this->r->journal->add('destination', $name);
        if ($cloud && empty($d['refresh'])) {
            return $this->do_connect(['id' => $id]);
        }
        return $this->do_test(['id' => $id]);
    }

    /**
     * Checks the fields of a destination.
     *
     * @param string $type
     * @param array $d
     */
    private function check_fields(string $type, array $d): void {
        if (isset($d['folder']) && preg_match('~(^|/)\.\.?(/|$)|//|[\x00-\x1f\\\\]~', $d['folder'])) {
            throw new problem('foldername');
        }
        if ($type === 'ftp' || $type === 'sftp') {
            if (!preg_match('/^[A-Za-z0-9._-]+$/D', $d['server'])) {
                throw new problem('servername');
            }
            if ($d['port'] !== '' && (!ctype_digit($d['port']) || (int) $d['port'] < 1 || (int) $d['port'] > 65535)) {
                throw new problem('port');
            }
        }
        if ($type === 'ftp' && !in_array($d['security'], ['explicit', 'implicit', 'none'], true)) {
            throw new problem('unexpected');
        }
        if ($type === 'sftp' && $d['password'] === '' && trim($d['privatekey']) === '') {
            throw new problem('passwordorkey');
        }
        if ($type === 's3') {
            if ($d['server'] !== '' && !preg_match('~^https://[A-Za-z0-9.-]+(:\d+)?/?$~D', $d['server'])) {
                throw new problem('s3server');
            }
            if (!preg_match('/^[a-z0-9-]+$/D', $d['region'])) {
                throw new problem('s3region');
            }
            if (!preg_match('/^[a-z0-9][a-z0-9.-]{1,62}$/D', $d['bucket'])) {
                throw new problem('s3bucket');
            }
        }
    }

    /**
     * Tests a destination.
     *
     * @param array $in
     */
    private function do_test(array $in): array {
        $d = $this->p->get('destination', (int) ($in['id'] ?? 0));
        if (!$d) {
            throw new problem('nodestination');
        }
        $to = destination::of($this->p, $d);
        try {
            $to->test();
            $to->result(null);
        } catch (\Throwable $x) {
            $m = $this->p->explain($x);
            $to->result($m);
            $this->r->journal->add('testfailed', ['name' => $d['name'], 'why' => $m], true);
            return ['error' => $d['name'] . ': ' . $m];
        }
        return ['ok' => $this->p->t('ok_tested', $d['name'])];
    }

    /**
     * Sends the person to the consent page of a cloud service.
     *
     * @param array $in
     */
    private function do_connect(array $in): array {
        $d = $this->p->get('destination', (int) ($in['id'] ?? 0));
        if (!$d || !destination::is_cloud($d['type'])) {
            throw new problem('nodestination');
        }
        $state = 'siteporter-' . bin2hex(random_bytes(20));
        $verifier = bin2hex(random_bytes(32));
        $this->w->keep('consent', ['state' => $state, 'verifier' => $verifier, 'id' => $d['id']]);
        $x = destination::of($this->p, $d);
        return ['location' => $x instanceof cloud ? $x->consent($state, $verifier) : $this->w->url()];
    }

    /**
     * The person comes back from the consent page.
     *
     * @param array $in
     */
    public function consent(array $in): array {
        try {
            $x = $this->w->take('consent');
            if (!$x || !hash_equals($x['state'], self::text($in, 'state'))) {
                throw new problem('consentexpired');
            }
            if (self::text($in, 'code') === '') {
                throw new problem('consentdenied');
            }
            $d = destination::of($this->p, $this->p->get('destination', $x['id']));
            if ($d instanceof cloud) {
                $d->exchange(self::text($in, 'code'), $x['verifier']);
            }
            return $this->do_test(['id' => $x['id']]);
        } catch (\Throwable $x) {
            return ['error' => $this->p->explain($x)];
        }
    }

    /**
     * Deletes a destination.
     *
     * @param array $in
     */
    private function do_destinationdelete(array $in): array {
        $id = (int) ($in['id'] ?? 0);
        foreach ($this->p->all('plan') as $x) {
            if (in_array($id, $x['destinations'], true)) {
                throw new problem('inuse', $x['name']);
            }
        }
        foreach ($this->p->all('run') as $r) {
            if ($r['state'] === 'running' && isset($r['copies'][$id])) {
                throw new problem('already');
            }
        }
        $x = $this->p->get('destination', $id);
        if ($x) {
            $this->p->forget('destination', $id);
            $this->r->journal->add('destinationdeleted', $x['name']);
        }
        return ['ok' => $this->p->t('ok_destinationdeleted')];
    }

    /**
     * Saves who receives the emails, and when.
     *
     * @param array $in
     */
    private function do_mail(array $in): array {
        $x = ['when' => self::text($in, 'when'), 'who' => self::text($in, 'who'),
            'others' => array_values(array_unique(preg_split('/[\s,;]+/', self::text($in, 'others'), -1, PREG_SPLIT_NO_EMPTY)))];
        if (!in_array($x['when'], journal::WHEN, true) || !in_array($x['who'], journal::WHO, true)) {
            throw new problem('unexpected');
        }
        foreach ($x['others'] as $y) {
            if (!filter_var($y, FILTER_VALIDATE_EMAIL)) {
                throw new problem('address', mb_substr($y, 0, 80));
            }
        }
        if (count($x['others']) > 20) {
            throw new problem('addresses');
        }
        if (!$x['others'] && $x['who'] !== 'admins') {
            throw new problem('noaddress');
        }
        $this->r->setting('mail', $x);
        $this->r->journal->add('mail');
        return ['ok' => $this->p->t('ok_saved')];
    }

    /**
     * Sends an email to try out the settings.
     *
     * @param array $in
     */
    private function do_mailtest(array $in): array {
        return $this->r->journal->send($this->p->t('mail_test')) ? ['ok' => $this->p->t('ok_mailtest')] : ['error' => $this->p->t('err_mail')];
    }

    /**
     * Empties the log.
     *
     * @param array $in
     */
    private function do_logclear(array $in): array {
        $this->r->journal->clear();
        return ['ok' => $this->p->t('ok_logclear'), 'to' => ['view' => 'log']];
    }

    /**
     * Sends a file of a package.
     *
     * @param int $id
     * @param int $n
     */
    public function download(int $id, int $n): void {
        $r = $this->p->get('run', $id);
        if (!$r || $r['state'] === 'running' || !$r['here']) {
            throw new problem('gone');
        }
        $f = (new package($this->p, $r['package']))->files()[$n] ?? null;
        if (!$f || !is_file($f[0])) {
            throw new problem('gone');
        }
        $this->r->journal->add('downloaded', $f[1]);
        $this->w->download($f[0], preg_replace('/\.txt$/', '', $f[1]));
    }

    /**
     * Shows a page.
     *
     * @param array $in
     */
    public function show(array $in): string {
        $view = self::text($in, 'view');
        $again = !empty($in['again']) ? $this->w->take('form') : null;
        if ($view === 'log') {
            return $this->log_page(!empty($in['errors']));
        }
        if ($view === 'plan') {
            return $this->plan_form((int) ($in['id'] ?? 0), $again);
        }
        if ($view === 'destination' && ((int) ($in['id'] ?? 0) || isset(destination::TYPES[self::text($in, 'type')]))) {
            return $this->destination_form((int) ($in['id'] ?? 0), self::text($in, 'type'), $again);
        }
        return $this->main(!empty($in['work']));
    }

    /**
     * Escapes.
     *
     * @param mixed $x
     */
    private static function e($x): string {
        return htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Translated and escaped.
     *
     * @param string $k
     * @param mixed $a
     */
    private function t(string $k, $a = null): string {
        return self::e($this->p->t($k, $a));
    }

    /**
     * Form that sends an action.
     *
     * @param string $action
     * @param string $inside
     * @param array $hidden
     * @param string $extra Attributes.
     */
    private function form(string $action, string $inside, array $hidden = [], string $extra = ''): string {
        $x = '';
        foreach ($hidden + ['action2' => $action] as $k => $v) {
            $x .= '<input type="hidden" name="' . $k . '" value="' . self::e($v) . '">';
        }
        return '<form method="post" action="' . self::e($this->w->url()) . "\" $extra>" . $this->w->token() . "$x$inside</form>";
    }

    /**
     * Button, alone in its form.
     *
     * @param string $action
     * @param string $label
     * @param array $hidden
     * @param string $css
     * @param string $confirm
     */
    private function button(string $action, string $label, array $hidden = [], string $css = 'button', string $confirm = ''): string {
        $b = '<button type="submit" class="' . $this->w->css($css) . '">' . $this->t($label) . '</button>';
        return $this->form($action, $b, $hidden, 'class="siteporter-inline"' . ($confirm ? ' data-confirm="' . $this->t($confirm) . '"' : ''));
    }

    /**
     * A field with its label.
     *
     * @param string $name
     * @param string $label Already escaped.
     * @param mixed $value
     * @param string $type
     * @param string $extra Attributes.
     * @param string $help Already escaped.
     */
    private function input(string $name, string $label, $value = '', string $type = 'text', string $extra = '', string $help = ''): string {
        $id = "siteporter-$name";
        return "<p><label for=\"$id\">$label</label><input id=\"$id\" name=\"$name\" type=\"$type\" value=\"" . self::e($value) . '" class="'
            . $this->w->css('input') . "\" $extra>" . ($help !== '' ? "<small>$help</small>" : '') . '</p>';
    }

    /**
     * A choice.
     *
     * @param string $type "radio" or "checkbox".
     * @param string $name
     * @param mixed $value
     * @param string $label Already escaped.
     * @param bool $on
     */
    private function choice(string $type, string $name, $value, string $label, bool $on): string {
        return "<label class=\"siteporter-choice\"><input type=\"$type\" name=\"$name\" value=\"" . self::e($value) . '"'
            . ($on ? ' checked' : '') . "> $label</label>";
    }

    /**
     * Two fields for a new password.
     *
     * @param string $prefix
     */
    private function password_fields(string $prefix): string {
        $a = 'required minlength="12" autocomplete="new-password"';
        return str_replace(
            ['siteporter-password2', 'siteporter-password"'],
            ["siteporter-$prefix-2", "siteporter-$prefix-1\""],
            $this->input('password', $this->t($prefix === 'backup' ? 'backuppassword' : 'newpassword'), '', 'password', $a)
                . $this->input('password2', $this->t('newpassword2'), '', 'password', $a)
        );
    }

    /**
     * Main page.
     *
     * @param bool $work Whether the page carries the work on.
     */
    private function main(bool $work): string {
        $o = '<div class="siteporter"' . ($work ? ' data-work="1"' : '') . '>';
        try {
            $this->p->check();
        } catch (problem $x) {
            return $o . '<div class="' . $this->w->css('error') . '">' . self::e($this->p->explain($x)) . '</div></div>';
        }
        $runs = $this->p->all('run');
        krsort($runs);
        $o .= '<h3>' . $this->t('transfer') . '</h3><p>' . $this->t('transfer_help') . '</p>';
        $x = $this->password_fields('transfer') . '<p><small>' . $this->t('transferpassword_help') . '</small></p>';
        if ($this->w->can_close()) {
            $x .= '<p>' . $this->choice('checkbox', 'close', 1, $this->t('close'), false) . '<small>' . $this->t('close_help') . '</small></p>';
        }
        $x .= '<p><button type="submit" class="' . $this->w->css('primary') . '">' . $this->t('prepare') . '</button></p>';
        $o .= '<details><summary>' . $this->t('newtransfer') . '</summary>' . $this->form('transfer', $x) . '</details>';
        $o .= $this->runs(array_filter($runs, function ($r) {
            return $r['kind'] === 'transfer';
        }), false);
        $o .= '<h3>' . $this->t('backups') . '</h3><p>' . $this->t('backups_help') . '</p>';
        try {
            $has = (bool) $this->r->keys();
        } catch (problem $x) {
            $has = false;
            $o .= '<div class="' . $this->w->css('error') . '">' . self::e($this->p->explain($x)) . '</div>';
        }
        $x = $this->input('mine', $this->t('mypassword'), '', 'password', 'required autocomplete="current-password"') . $this->password_fields('backup')
            . '<p><small>' . $this->t('backuppassword_help') . '</small></p><p><button type="submit" class="' . $this->w->css('button') . '">'
            . $this->t('save') . '</button></p>';
        $o .= '<details' . ($has ? '' : ' open') . '><summary>' . $this->t($has ? 'changepassword' : 'choosepassword') . '</summary>'
            . $this->form('password', $x) . '</details>';
        $o .= $has ? '<p>' . $this->button('now', 'backupnow', [], 'primary') . '</p>' : '';
        $o .= $this->runs(array_filter($runs, function ($r) {
            return $r['kind'] === 'backup';
        }), true);
        $o .= $this->plans() . $this->destinations();
        $x = $this->input('partsize', $this->t('partsize'), $this->r->part_size() / 1048576, 'number', 'min="10" max="3900" required', $this->t('partsize_help'))
            . '<p><button type="submit" class="' . $this->w->css('button') . '">' . $this->t('save') . '</button></p>';
        return $o . '<h3>' . $this->t('settings') . '</h3>' . $this->mail_form()
            . '<details><summary>' . $this->t('partsize') . '</summary>' . $this->form('size', $x) . '</details><h3>' . $this->t('log') . '</h3>'
            . $this->log_table(array_slice($this->r->journal->entries(), 0, 5)) . '<p><a class="' . $this->w->css('button') . '" href="'
            . self::e($this->w->url(['view' => 'log'])) . '">' . $this->t('wholelog') . '</a></p></div>';
    }

    /**
     * Choices about the emails.
     */
    private function mail_form(): string {
        $c = $this->r->journal->choices();
        $i = '<p>' . $this->t('mail_help', implode(', ', $this->p->admin_emails()) ?: '-') . '</p><fieldset><legend>' . $this->t('mailwhen') . '</legend>';
        foreach (['always', 'errors', 'never'] as $k) {
            $i .= $this->choice('radio', 'when', $k, $this->t("mailwhen_$k"), $c['when'] === $k);
        }
        $i .= '</fieldset><fieldset><legend>' . $this->t('mailwho') . '</legend>';
        foreach (journal::WHO as $k) {
            $i .= $this->choice('radio', 'who', $k, $this->t("mailwho_$k"), $c['who'] === $k);
        }
        $i .= '</fieldset>' . $this->input('others', $this->t('mailothers'), implode(', ', $c['others']), 'text', 'autocomplete="off"', $this->t('mailothers_help'))
            . '<p><button type="submit" class="' . $this->w->css('button') . '">' . $this->t('save') . '</button></p>';
        return '<details><summary>' . $this->t('mail') . ': ' . $this->t('mailwhen_' . $c['when']) . '</summary>' . $this->form('mail', $i)
            . '<p>' . $this->button('mailtest', 'mailtest') . '</p></details>';
    }

    /**
     * Entries of the log.
     *
     * @param array[] $entries
     */
    private function log_table(array $entries): string {
        if (!$entries) {
            return '<p>' . $this->t('logempty') . '</p>';
        }
        $o = '<div class="siteporter-scroll"><table class="' . $this->w->css('table') . '"><thead><tr><th>' . $this->t('time') . '</th><th>' . $this->t('state')
            . '</th><th>' . $this->t('what') . '</th></tr></thead><tbody>';
        foreach ($entries as [$time, $text, $error]) {
            $o .= '<tr><td>' . self::e($this->p->date($time)) . '</td><td>' . ($error ? '<strong>' . $this->t('error') . '</strong>' : 'OK')
                . '</td><td>' . self::e($text) . '</td></tr>';
        }
        return "$o</tbody></table></div>";
    }

    /**
     * Page with the whole log.
     *
     * @param bool $errors
     */
    private function log_page(bool $errors): string {
        $link = '<a class="' . $this->w->css('button') . '" href="';
        return '<div class="siteporter"><h3>' . $this->t('log') . '</h3><p>' . $this->t('log_help', journal::KEEP)
            . "</p><p>$link" . self::e($this->w->url()) . '">' . $this->t('back')
            . "</a> $link" . self::e($this->w->url(['view' => 'log'] + ($errors ? [] : ['errors' => 1]))) . '">' . $this->t($errors ? 'logall' : 'logerrors') . '</a> '
            . $this->button('logclear', 'logclear', [], 'danger', 'confirmlog') . '</p>' . $this->log_table($this->r->journal->entries($errors)) . '</div>';
    }

    /**
     * Table of packages.
     *
     * @param array[] $runs
     * @param bool $backups
     */
    private function runs(array $runs, bool $backups): string {
        if (!$runs) {
            return $backups ? '<p>' . $this->t('nobackups') . '</p>' : '';
        }
        $o = '<div class="siteporter-scroll"><table class="' . $this->w->css('table') . '"><thead><tr><th>' . $this->t('created') . '</th><th>'
            . $this->t('state') . '</th><th>' . $this->t('files') . '</th><th></th></tr></thead><tbody>';
        foreach (array_slice($runs, 0, 200, true) as $id => $r) {
            $o .= '<tr><td>' . self::e($this->p->date($r['started']))
                . ($backups ? '<br><small>' . ($r['plan'] ? self::e($r['planname']) : $this->t('byhand')) . '</small>' : '') . '</td><td>';
            if ($r['state'] === 'running') {
                $n = $this->r->percent($r);
                $o .= "<div data-siteporter-run=\"$id\"><progress max=\"100\" value=\"$n\"></progress> <span role=\"status\">" . $this->t('running')
                    . '</span> <button type="button" class="' . $this->w->css('button') . '">' . $this->t('goon') . '</button></div>';
            } else {
                $o .= $this->t('state_' . $r['state']);
            }
            $o .= $r['error'] ? '<br><small>' . self::e($r['error']) . '</small>' : '';
            if (!empty($r['missing'])) {
                $o .= '<details><summary>' . $this->t('missing', $r['missing']) . '</summary><small>' . implode('<br>', array_map([self::class, 'e'], $r['missingfiles']))
                    . '</small></details>';
            }
            foreach ($r['copies'] as $d => $c) {
                $name = $this->p->get('destination', $d)['name'] ?? '#' . $d;
                $o .= '<br><small>' . self::e($name) . ': ' . $this->t('copy_' . $c['state']) . ($c['error'] ? ' (' . self::e($c['error']) . ')' : '') . '</small>';
            }
            $o .= '</td><td>';
            if ($r['here'] && $r['state'] !== 'running') {
                try {
                    foreach ((new package($this->p, $r['package']))->files() as $i => [$path, $name]) {
                        $url = self::e($this->w->url(['download' => $id, 'n' => $i]));
                        $o .= "<a href=\"$url\">" . self::e(preg_replace('/\.txt$/', '', $name)) . '</a> <small>' . self::size((int) @filesize($path)) . '</small><br>';
                    }
                } catch (problem $x) {
                    $o .= $this->t('err_gone');
                }
            }
            $o .= '</td><td>' . $this->button('delete', 'delete', ['id' => $id], 'danger', 'confirmdelete') . '</td></tr>';
        }
        return "$o</tbody></table></div>";
    }

    /**
     * Size in words.
     *
     * @param int $n
     */
    private static function size(int $n): string {
        return $n > 1048576 ? round($n / 1048576) . ' MB' : max(1, round($n / 1024)) . ' KB';
    }

    /**
     * Table of the plans.
     */
    private function plans(): string {
        $o = '<h3>' . $this->t('plans') . '</h3>';
        $plans = $this->p->all('plan');
        if ($plans) {
            $o .= '<div class="siteporter-scroll"><table class="' . $this->w->css('table') . '"><thead><tr><th>' . $this->t('name') . '</th><th>' . $this->t('when') . '</th><th>'
                . $this->t('next') . '</th><th></th></tr></thead><tbody>';
            foreach ($plans as $id => $x) {
                $names = array_map(function ($d) {
                    return $this->p->get('destination', $d)['name'] ?? '';
                }, $x['destinations']);
                $names = array_merge($x['here'] ? [$this->p->t('here')] : [], $names);
                $o .= '<tr><td><a href="' . self::e($this->w->url(['view' => 'plan', 'id' => $id])) . '">' . self::e($x['name']) . '</a></td><td>'
                    . self::e(schedule::describe($x, $this->p)) . '<br><small>' . $this->t('keep_' . $x['keep'], $x['howmany']) . '. ' . self::e(implode(', ', $names))
                    . '</small></td><td>' . ($x['next'] ? self::e($this->p->date($x['next'])) : $this->t('suspended')) . '</td><td>'
                    . $this->button('planrun', 'runnow', ['id' => $id]) . ' ' . $this->button('plandelete', 'delete', ['id' => $id], 'danger', 'confirmplan') . '</td></tr>';
            }
            $o .= '</tbody></table></div>';
        }
        return $o . '<p><a class="' . $this->w->css('button') . '" href="' . self::e($this->w->url(['view' => 'plan'])) . '">' . $this->t('newplan') . '</a></p>';
    }

    /**
     * Table of the destinations.
     */
    private function destinations(): string {
        $o = '<h3>' . $this->t('destinations') . '</h3><p>' . $this->t('destinations_help') . '</p>';
        $all = $this->p->all('destination');
        if ($all) {
            $o .= '<div class="siteporter-scroll"><table class="' . $this->w->css('table') . '"><thead><tr><th>' . $this->t('name') . '</th><th>' . $this->t('state')
                . '</th><th></th></tr></thead><tbody>';
            foreach ($all as $id => $d) {
                $state = $d['tested'] ? $this->t('works', $this->p->date($d['tested'])) : $this->t('untested');
                $cloud = destination::is_cloud($d['type']);
                $o .= '<tr><td><a href="' . self::e($this->w->url(['view' => 'destination', 'id' => $id])) . '">' . self::e($d['name'])
                . '</a><br><small>' . $this->t('type_' . $d['type'])
                    . '</small></td><td>' . ($d['error'] ? self::e($d['error']) : $state) . '</td><td>' . $this->button('test', 'test', ['id' => $id]) . ' '
                    . ($cloud ? $this->button('connect', 'connect', ['id' => $id]) . ' ' : '')
                . $this->button('destinationdelete', 'delete', ['id' => $id], 'danger', 'confirmdestination')
                    . '</td></tr>';
            }
            $o .= '</tbody></table></div>';
        }
        $o .= '<p>' . $this->t('newdestination') . ' ';
        foreach (array_keys(destination::TYPES) as $t) {
            $o .= '<a class="' . $this->w->css('button') . '" href="' . self::e($this->w->url(['view' => 'destination', 'type' => $t])) . '">' . $this->t("type_$t") . '</a> ';
        }
        return "$o</p>";
    }

    /**
     * Form of a plan.
     *
     * @param int $id
     * @param array|null $again What was just written, after an error.
     */
    private function plan_form(int $id, ?array $again): string {
        $x = ($id ? $this->p->get('plan', $id) : null) ?? [
            'name' => '', 'active' => true, 'repeat' => 'daily', 'time' => '02:30', 'weekdays' => [], 'positions' => [], 'monthday' => null,
            'destinations' => [], 'here' => true, 'keep' => 'last', 'howmany' => 7,
        ];
        $last = $x['keep'] === 'last' ? $x['howmany'] : 7;
        $days = $x['keep'] === 'days' ? $x['howmany'] : 30;
        if ($again) {
            $last = self::text($again, 'last');
            $days = self::text($again, 'days');
            foreach (['name', 'repeat', 'time', 'monthday', 'keep'] as $k) {
                $x[$k] = self::text($again, $k);
            }
            foreach (['weekdays', 'positions', 'destinations'] as $k) {
                $x[$k] = self::numbers($again, $k);
            }
            $x['active'] = !empty($again['active']);
            $x['here'] = !empty($again['here']);
        }
        $i = $this->input('name', $this->t('name'), $x['name'], 'text', 'required maxlength="80"');
        $i .= '<fieldset><legend>' . $this->t('repeat') . '</legend>';
        foreach (schedule::KINDS as $k) {
            $i .= $this->choice('radio', 'repeat', $k, $this->t("repeat_$k"), $x['repeat'] === $k);
        }
        $i .= '</fieldset><fieldset data-if="monthweekday"><legend>' . $this->t('which') . '</legend>';
        foreach (schedule::POSITIONS as $n) {
            $i .= $this->choice('checkbox', 'positions[]', $n, $this->t('position' . ($n < 0 ? 'last' : $n)), in_array($n, $x['positions'], true));
        }
        $i .= '</fieldset><fieldset data-if="weekly monthweekday"><legend>' . $this->t('weekdays') . '</legend>';
        for ($n = 1; $n < 8; $n++) {
            $i .= $this->choice('checkbox', 'weekdays[]', $n, $this->t("day$n"), in_array($n, $x['weekdays'], true));
        }
        $i .= '</fieldset><fieldset data-if="monthday">'
            . $this->input('monthday', $this->t('monthday'), $x['monthday'], 'number', 'min="1" max="31"', $this->t('monthday_help')) . '</fieldset>'
            . $this->input('time', $this->t('time'), $x['time'], 'time', 'required') . '<fieldset><legend>' . $this->t('where') . '</legend>'
            . $this->choice('checkbox', 'here', 1, $this->t('here'), $x['here']);
        foreach ($this->p->all('destination') as $d => $y) {
            $i .= $this->choice('checkbox', 'destinations[]', $d, self::e($y['name']), in_array($d, $x['destinations'], true));
        }
        $i .= '</fieldset><fieldset><legend>' . $this->t('keep') . '</legend>';
        foreach (['last' => $last, 'days' => $days] as $k => $v) {
            $n = "<input type=\"number\" name=\"$k\" value=\"" . self::e($v) . '" min="1" max="3650" aria-label="' . $this->t("keep_choice_$k", '') . '">';
            $i .= $this->choice('radio', 'keep', $k, str_replace('#', $n, $this->t("keep_choice_$k", '#')), $x['keep'] === $k);
        }
        $i .= $this->choice('radio', 'keep', 'all', $this->t('keep_all'), $x['keep'] === 'all') . '<small>' . $this->t('keep_help') . '</small></fieldset>'
            . '<p>' . $this->choice('checkbox', 'active', 1, $this->t('active'), $x['active']) . '</p>';
        return $this->edit($id ? 'editplan' : 'newplan', $this->form('plan', $i . $this->save_button(), ['id' => $id]));
    }

    /**
     * Button of the forms.
     */
    private function save_button(): string {
        return '<p><button type="submit" class="' . $this->w->css('primary') . '">' . $this->t('save') . '</button> <a class="' . $this->w->css('button') . '" href="'
            . self::e($this->w->url()) . '">' . $this->t('cancel') . '</a></p>';
    }

    /**
     * Frame of the forms.
     *
     * @param string $title
     * @param string $form
     */
    private function edit(string $title, string $form): string {
        return '<div class="siteporter"><h3>' . $this->t($title) . "</h3>$form</div>";
    }

    /**
     * Form of a destination. Secrets are never shown.
     *
     * @param int $id
     * @param string $type
     * @param array|null $again
     */
    private function destination_form(int $id, string $type, ?array $again): string {
        $x = $id ? $this->p->get('destination', $id) : null;
        $type = $x['type'] ?? $type;
        try {
            $d = $x ? destination::data($this->p, $x) : [];
        } catch (problem $y) {
            $d = [];
        }
        $name = $again ? self::text($again, 'name') : ($x['name'] ?? '');
        $i = '<p>' . $this->t("type_{$type}_help", $this->p->oauth_url()) . '</p>'
            . $this->input('name', $this->t('name'), $name, 'text', 'required maxlength="80"', $this->t('destinationname_help'));
        foreach (destination::FIELDS[$type] as $k => [$required, $secret]) {
            $label = $this->t("field_{$type}_$k");
            $v = $secret ? '' : ($again ? self::text($again, $k) : ($d[$k] ?? ''));
            $kept = $secret && !empty($d[$k]) ? $this->t('secretkept') : '';
            if ($k === 'security') {
                $i .= "<p><label for=\"siteporter-security\">$label</label><select id=\"siteporter-security\" name=\"security\" class=\"" . $this->w->css('select') . '">';
                foreach (['explicit', 'implicit', 'none'] as $o) {
                    $i .= "<option value=\"$o\"" . ($v === $o ? ' selected' : '') . '>' . $this->t("security_$o") . '</option>';
                }
                $i .= '</select></p>';
            } else if ($k === 'privatekey') {
                $i .= "<p><label for=\"siteporter-key\">$label</label><textarea id=\"siteporter-key\" name=\"privatekey\" rows=\"5\" class=\"" . $this->w->css('input')
                    . "\" autocomplete=\"off\" spellcheck=\"false\"></textarea><small>$kept</small></p>";
            } else {
                $extra = ($required && !$kept ? 'required ' : '') . 'autocomplete="' . ($secret ? 'new-password' : 'off') . '"';
                $help = $kept;
                if (in_array("$type-$k", ['ftp-port', 'sftp-port', 's3-server', 's3-region', 's3-bucket', 'ftp-folder', 'sftp-folder'], true)) {
                    $help = $this->t("field_{$type}_{$k}_help");
                }
                $i .= $this->input($k, $label, $v, $secret ? 'password' : 'text', $extra, $help);
            }
        }
        return $this->edit("type_$type", $this->form('destination', $i . $this->save_button(), ['id' => $id, 'type' => $type]));
    }
}
