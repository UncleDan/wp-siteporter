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
 * An error to show to the person in front of the screen: a string key with its placeholders, never a credential.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class problem extends \RuntimeException {
    /** @var string */
    public $key;

    /** @var array|string|int|null Placeholders. */
    public $a;

    /**
     * Constructor.
     *
     * @param string $key String key, without the "err_" prefix.
     * @param array|string|int|null $a
     */
    public function __construct(string $key, $a = null) {
        $this->key = 'err_' . $key;
        $this->a = $a;
        parent::__construct($key . ($a === null ? '' : ' ' . json_encode($a, JSON_INVALID_UTF8_SUBSTITUTE)));
    }
}
