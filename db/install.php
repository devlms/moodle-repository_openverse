<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Installation: make the repository available, as Moodle does for Wikimedia.
 *
 * @package    repository_openverse
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Create the one instance of the Openverse repository, visible.
 *
 * @return bool
 */
function xmldb_repository_openverse_install() {
    global $CFG;
    require_once($CFG->dirroot . '/repository/lib.php');
    $type = new repository_type('openverse', [], true);
    return (bool) $type->create(true);
}
