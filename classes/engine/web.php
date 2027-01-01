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
 * What the pages need from the platform.
 *
 * @package    SitePorter
 * @copyright  2027 Daniele Lolli (UncleDan)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface web {
    /**
     * Address of our page.
     *
     * @param array $params
     */
    public function url(array $params = []): string;

    /**
     * Hidden fields that protect a form.
     */
    public function token(): string;

    /**
     * Whether this is the password of the person in front of the screen.
     *
     * @param string $password
     */
    public function is_my_password(string $password): bool;

    /**
     * Keeps something for this person until the next take().
     *
     * @param string $name
     * @param array $x
     */
    public function keep(string $name, array $x): void;

    /**
     * Gives back what keep() stored, only once.
     *
     * @param string $name
     */
    public function take(string $name): ?array;

    /**
     * CSS classes of an element: "button", "primary", "danger", "table", "input", "select", "progress", "warning", "error".
     *
     * @param string $what
     */
    public function css(string $what): string;

    /**
     * Whether the site can be closed to visitors from here.
     */
    public function can_close(): bool;

    /**
     * Closes the site to visitors, until someone opens it again by hand.
     */
    public function close(): void;

    /**
     * Sends a file and ends.
     *
     * @param string $path
     * @param string $name
     */
    public function download(string $path, string $name): void;
}
