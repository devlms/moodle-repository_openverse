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
 * English strings for the Openverse repository.
 *
 * @package    repository_openverse
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['apierror'] = 'Openverse answered with an error (HTTP {$a}). Try again later.';
$string['cachedef_token'] = 'Openverse access token';
$string['clientid'] = 'Client ID';
$string['clientid_help'] = 'Optional. Openverse lets anyone search without registering, with a limit per server of 1,000 requests a day and 100 a minute, shared by everyone on this site. A registered application gets a higher limit: register it with the Openverse API, then paste its client ID and secret here.';
$string['clientsecret'] = 'Client secret';
$string['configplugin'] = 'Openverse repository settings';
$string['invalidid'] = 'That is not an Openverse image.';
$string['keyword'] = 'Search for';
$string['licence'] = 'Licence';
$string['licence_all'] = 'Any open licence';
$string['licence_both'] = 'Can be used commercially and changed';
$string['licence_commercial'] = 'Can be used commercially';
$string['licence_modification'] = 'Can be changed';
$string['licencefilter'] = 'Licence filter';
$string['licencefilter_help'] = 'The licence choice the search form starts with. People can change it for each search.';
$string['notendorsed'] = 'Images from Openverse. This plugin uses Openverse but is not endorsed or certified by Openverse. Check each image\'s licence before you use it.';
$string['openverse:view'] = 'Use the Openverse repository';
$string['pluginname'] = 'Openverse';
$string['privacy:metadata:openverse'] = 'To search, the words you type are sent to the Openverse API. Thumbnails load in your browser from Openverse.';
$string['privacy:metadata:openverse:ipaddress'] = 'Your browser\'s IP address, when it loads thumbnails.';
$string['privacy:metadata:openverse:searchtext'] = 'The words you search for.';
$string['ratelimited'] = 'Openverse has had too many requests from this site for now. Wait a minute and try again. If it keeps happening, ask the site administrator to register this site with Openverse.';
$string['unknowncreator'] = 'Unknown creator';
$string['unreachable'] = 'Openverse could not be reached. Try again later.';
