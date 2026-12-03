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

namespace repository_openverse\local;

/**
 * Tests for turning an Openverse result into a file picker item.
 *
 * @package    repository_openverse
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \repository_openverse\local\item
 */
final class item_test extends \advanced_testcase {
    /**
     * The results in the search fixture.
     *
     * @return array
     */
    private function results(): array {
        return json_decode(file_get_contents(__DIR__ . '/../fixtures/search.json'), true)['results'];
    }

    /**
     * A CC BY 2.0 photo: Moodle has no 2.0 licence, so the licence is unknown and the exact licence goes with the author.
     */
    public function test_older_cc_version_keeps_exact_licence_in_author(): void {
        $item = item::from_result($this->results()[0]);
        $this->assertSame('Chaparrastique Volcano Eruption Captured by Satellite.jpg', $item['title']);
        $this->assertSame('Chaparrastique Volcano Eruption Captured by Satellite', $item['shorttitle']);
        $this->assertSame('9b2e4a0c-65e2-4123-9664-76c940c801fa', $item['source']);
        $this->assertSame('unknown', $item['license']);
        $this->assertSame('NASA Goddard Photo and Video (CC BY 2.0)', $item['author']);
        $this->assertSame(
            'https://api.openverse.org/v1/images/9b2e4a0c-65e2-4123-9664-76c940c801fa/thumb/',
            $item['thumbnail']
        );
        $this->assertSame('1024 x 576', $item['dimensions']);
        $this->assertArrayNotHasKey('size', $item);
    }

    /**
     * A CC BY-SA 4.0 image maps to Moodle's own licence, and the author is just the creator.
     */
    public function test_cc_four_maps_to_core_licence(): void {
        $item = item::from_result($this->results()[1]);
        $this->assertSame('Lava field, Hawaii.png', $item['title']);
        $this->assertSame('cc-sa-4.0', $item['license']);
        $this->assertSame('Ana Kealoha', $item['author']);
        $this->assertSame(204800, $item['size']);
    }

    /**
     * Every CC 4.0 licence has its core shortname.
     */
    public function test_all_cc_four_licences(): void {
        $map = ['by' => 'cc-4.0', 'by-sa' => 'cc-sa-4.0', 'by-nc' => 'cc-nc-4.0', 'by-nd' => 'cc-nd-4.0',
            'by-nc-sa' => 'cc-nc-sa-4.0', 'by-nc-nd' => 'cc-nc-nd-4.0'];
        foreach ($map as $openverse => $moodle) {
            $this->assertSame($moodle, item::licence($openverse, '4.0'), $openverse);
            $this->assertSame('unknown', item::licence($openverse, '3.0'), $openverse);
        }
        $this->assertSame('public', item::licence('cc0', '1.0'));
        $this->assertSame('public', item::licence('pdm', '1.0'));
        $this->assertSame('unknown', item::licence('sampling+', '1.0'));
    }

    /**
     * Public domain with no creator and no extension anywhere: skipped, since the file picker filters by extension.
     */
    public function test_no_extension_is_skipped(): void {
        $this->assertNull(item::from_result($this->results()[2]));
    }

    /**
     * No title and no creator: a name from the id, and the author says the creator is unknown rather than staying empty.
     */
    public function test_missing_title_and_creator(): void {
        $item = item::from_result($this->results()[3]);
        $this->assertSame('openverse-c0c0c0c0.jpg', $item['title']);
        $this->assertSame('public', $item['license']);
        $this->assertSame(get_string('unknowncreator', 'repository_openverse'), $item['author']);
        $this->assertArrayNotHasKey('dimensions', $item);
    }

    /**
     * File names go through Moodle's clean_filename (slashes removed), and an extension already in the title is not doubled.
     */
    public function test_file_names(): void {
        $base = $this->results()[1];
        $this->assertSame('Map of Etna?.png', item::from_result(['title' => 'Map/ of Etna?'] + $base)['title']);
        $this->assertSame('etna.png', item::from_result(['title' => 'etna.PNG'] + $base)['title']);
        $this->assertSame('etna.jpg', item::from_result(['title' => 'etna', 'filetype' => 'jpeg'] + $base)['title']);
        $this->assertNull(item::from_result(['filetype' => 'exe', 'url' => 'https://x.org/a.exe'] + $base));
    }

    /**
     * The extension can come from the URL path, ignoring the query string.
     */
    public function test_extension_from_url(): void {
        $base = $this->results()[3];
        $this->assertSame('openverse-c0c0c0c0.jpg', item::from_result(['filetype' => null] + $base)['title']);
        $this->assertSame(
            'openverse-c0c0c0c0.gif',
            item::from_result(['filetype' => null, 'url' => 'https://a.org/b.GIF?x=1'] + $base)['title']
        );
    }
}
