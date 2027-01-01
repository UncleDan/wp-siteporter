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
 * Libraries that travel with the plugin. If the site already has them, those of the site are used.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class libraries {
    /** Folder by namespace. */
    const FOLDERS = ['SitePorter\\phpseclib3\\' => 'phpseclib', 'SitePorter\\ConstantTime\\' => 'constanttime'];

    /** @var bool */
    private static $loaded = false;

    /**
     * Makes the classes available.
     */
    public static function load(): void {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;
        spl_autoload_register(function ($c) {
            foreach (self::FOLDERS as $n => $d) {
                if (strpos($c, $n) === 0) {
                    $f = dirname(__DIR__, 2) . "/lib/$d/" . str_replace('\\', '/', substr($c, strlen($n))) . '.php';
                    if (is_file($f)) {
                        require_once($f);
                    }
                }
            }
        });
    }
}
