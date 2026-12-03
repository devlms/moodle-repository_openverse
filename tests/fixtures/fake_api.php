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
 * A stand-in for the Openverse API on Behat sites, serving the search fixture and one small image.
 *
 * Paths: /images/?q=... (q=ratelimit answers 429), /images/{id}/, /image.png.
 *
 * @package    repository_openverse
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Behat-only fixture called by the server, not by a person.
require(__DIR__ . '/../../../../config.php');

defined('BEHAT_SITE_RUNNING') || die('Only available on Behat test server');

$path = $_SERVER['PATH_INFO'] ?? '';
$self = $CFG->wwwroot . '/repository/openverse/tests/fixtures/fake_api.php';

if ($path === '/image.png') {
    header('Content-Type: image/png');
    readfile(__DIR__ . '/image.png');
    die();
}

$data = json_decode(file_get_contents(__DIR__ . '/search.json'), true);
foreach ($data['results'] as $i => $result) {
    $data['results'][$i]['thumbnail'] = $self . '/image.png';
    if (!empty($result['filetype']) || preg_match('~\.(jpe?g|png)(\?|$)~', $result['url'])) {
        $data['results'][$i]['url'] = $self . '/image.png';
    }
}

header('Content-Type: application/json');
if ($path === '/images/') {
    if (optional_param('q', '', PARAM_RAW) === 'ratelimit') {
        http_response_code(429);
        echo json_encode(['detail' => 'Request was throttled.']);
        die();
    }
    echo json_encode($data);
    die();
}
foreach ($data['results'] as $result) {
    if ($path === '/images/' . $result['id'] . '/') {
        echo json_encode($result);
        die();
    }
}
http_response_code(404);
echo json_encode(['detail' => 'Not found.']);
