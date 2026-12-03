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

namespace repository_openverse;

use GuzzleHttp\Psr7\Response;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/repository/lib.php');
require_once($CFG->dirroot . '/repository/openverse/lib.php');

/**
 * Tests for the Openverse repository.
 *
 * @package    repository_openverse
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \repository_openverse
 */
final class repository_test extends \advanced_testcase {
    /**
     * The repository instance made at install, as a teacher would get it.
     *
     * @return \repository_openverse
     */
    private function repo(): \repository_openverse {
        $this->resetAfterTest();
        $this->setAdminUser();
        $instances = \repository::get_instances(['type' => 'openverse']);
        $this->assertCount(1, $instances, 'Installing the plugin makes one instance');
        return reset($instances);
    }

    /**
     * The search fixture as a response.
     *
     * @return Response
     */
    private function search_response(): Response {
        return new Response(200, [], file_get_contents(__DIR__ . '/fixtures/search.json'));
    }

    /**
     * A search lists the usable images, says how many pages there are, and shows the Openverse notice.
     */
    public function test_search_listing(): void {
        $repo = $this->repo();
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append($this->search_response());

        $listing = $repo->search('volcano', 1);

        $this->assertCount(3, $listing['list'], 'The result with no file extension is left out');
        $this->assertSame(12, $listing['pages']);
        $this->assertSame(1, $listing['page']);
        $this->assertSame(get_string('notendorsed', 'repository_openverse'), $listing['message']);
        $this->assertTrue($listing['nologin']);
        $this->assertSame('Lava field, Hawaii.png', $listing['list'][1]['title']);
    }

    /**
     * The search uses the site's licence filter unless the person picked a known one in the search form.
     */
    public function test_licence_filter(): void {
        $repo = $this->repo();
        set_config('licencefilter', 'commercial', 'openverse');
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append($this->search_response());
        $mock->append($this->search_response());
        $mock->append($this->search_response());

        $repo->search('volcano', 1);
        $_POST['openverse_licence'] = 'commercial,modification';
        $repo->search('volcano', 1);
        $_POST['openverse_licence'] = 'anything else';
        $repo->search('volcano', 1);
        unset($_POST['openverse_licence']);

        $types = array_map(function ($entry) {
            parse_str($entry['request']->getUri()->getQuery(), $query);
            return $query['license_type'] ?? '';
        }, $history);
        $this->assertSame(
            ['commercial', 'commercial,modification', 'commercial'],
            $types,
            'An unknown value falls back to the site default'
        );
    }

    /**
     * The search form has the keyword, the licence filter set to the site default, and the notice.
     */
    public function test_search_form(): void {
        $repo = $this->repo();
        set_config('licencefilter', 'modification', 'openverse');
        $repo->options['ajax'] = true;

        $form = $repo->print_login();

        $names = array_map(fn($f) => $f->name ?? $f['name'], $form['login']);
        $this->assertSame(['openverse_keyword', 'openverse_licence'], $names);
        $licence = (object) $form['login'][1];
        $this->assertSame('select', $licence->type);
        // The file picker selects the first option, so the site default comes first.
        $this->assertSame('modification', $licence->options[0]->value);
        $this->assertCount(4, $licence->options);
        $this->assertSame(get_string('notendorsed', 'repository_openverse'), $form['message']);
    }

    /**
     * When Openverse refuses a search, the file picker gets the search form back with the reason, not an error dialog.
     */
    public function test_rate_limited_search_returns_the_form(): void {
        $repo = $this->repo();
        $repo->options['ajax'] = true;
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append(new Response(429, [], '{"detail":"Request was throttled."}'));

        $listing = $repo->search('volcano', 1);

        $this->assertSame(get_string('ratelimited', 'repository_openverse'), $listing['message']);
        $this->assertCount(2, $listing['login']);
        $this->assertArrayNotHasKey('list', $listing);
    }

    /**
     * Picking an image downloads it from the address Openverse gives for that id, never from an address in the request.
     */
    public function test_get_file_by_id(): void {
        $repo = $this->repo();
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $result = json_decode(file_get_contents(__DIR__ . '/fixtures/search.json'), true)['results'][1];
        $mock->append(new Response(200, [], json_encode($result)));
        $mock->append(new Response(200, ['Content-Type' => 'image/png'], 'PNGDATA'));

        $file = $repo->get_file('0a1b2c3d-1111-4222-8333-444455556666', 'lava.png');

        $this->assertSame('PNGDATA', file_get_contents($file['path']));
        $this->assertSame(
            'https://upload.wikimedia.org/wikipedia/commons/a/ab/Lava_field.png',
            (string) $history[1]['request']->getUri()
        );
    }

    /**
     * A URL posted as the source is refused.
     */
    public function test_get_file_refuses_urls(): void {
        $repo = $this->repo();
        $history = [];
        $this->get_mocked_http_client($history);

        try {
            $repo->get_file('http://169.254.169.254/latest/meta-data/', 'x.jpg');
            $this->fail('A URL was accepted');
        } catch (\repository_exception $e) {
            $this->assertSame('invalidid', $e->errorcode);
        }
        $this->assertCount(0, $history);
    }

    /**
     * A failed image download leaves no file behind and says so.
     */
    public function test_get_file_download_error(): void {
        $repo = $this->repo();
        ['mock' => $mock] = $this->get_mocked_http_client();
        $result = json_decode(file_get_contents(__DIR__ . '/fixtures/search.json'), true)['results'][1];
        $mock->append(new Response(200, [], json_encode($result)));
        $mock->append(new Response(404, [], 'gone'));

        $this->expectException(\moodle_exception::class);
        $repo->get_file('0a1b2c3d-1111-4222-8333-444455556666', 'lava.png');
    }

    /**
     * The file's source points to the image's page on openverse.org; images only, copied into Moodle.
     */
    public function test_source_and_types(): void {
        $repo = $this->repo();
        $this->assertSame(
            'https://openverse.org/image/0a1b2c3d-1111-4222-8333-444455556666',
            $repo->get_file_source_info('0a1b2c3d-1111-4222-8333-444455556666')
        );
        $this->assertSame(FILE_INTERNAL, $repo->supported_returntypes());
        $this->assertSame(['web_image'], $repo->supported_filetypes());
        $this->assertFalse($repo->contains_private_data());
        $this->assertFalse($repo->global_search());
    }
}
