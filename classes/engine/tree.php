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
 * Lists the files of a folder.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tree {
    /**
     * Files below a folder, as relative paths. Links are followed, but never into a folder that is already open.
     *
     * @param string $root
     * @param callable $skip Gets a relative path and its full path, and says whether to leave it out.
     * @param string $at
     * @param string[] $open
     * @return iterable<string>
     */
    public static function files(string $root, callable $skip, string $at = '', array $open = []): iterable {
        $d = $at === '' ? $root : "$root/$at";
        $real = realpath($d);
        $l = @scandir($d);
        if ($l === false || $real === false) {
            throw new problem('read', $at === '' ? basename($root) : $at);
        }
        if (in_array($real, $open, true)) {
            return;
        }
        $open[] = $real;
        foreach ($l as $x) {
            if ($x === '.' || $x === '..' || $x === '.git') {
                continue;
            }
            $r = $at === '' ? $x : "$at/$x";
            if ($skip($r, "$root/$r")) {
                continue;
            }
            if (is_dir("$root/$r")) {
                yield from self::files($root, $skip, $r, $open);
            } else if (is_file("$root/$r")) {
                yield $r;
            }
        }
    }
}
