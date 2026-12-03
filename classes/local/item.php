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
 * Turns one Openverse image result into a file picker item, with Moodle's licence and the creator as author.
 *
 * @package    repository_openverse
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class item {
    /** @var string[] File types we take, by extension; all are web images Moodle can show. */
    public const EXTENSIONS = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'gif' => 'gif', 'webp' => 'webp'];

    /** @var string[] Openverse CC 4.0 licences and Moodle's core shortnames for them. */
    public const CC4 = ['by' => 'cc-4.0', 'by-sa' => 'cc-sa-4.0', 'by-nc' => 'cc-nc-4.0', 'by-nd' => 'cc-nd-4.0',
        'by-nc-sa' => 'cc-nc-sa-4.0', 'by-nc-nd' => 'cc-nc-nd-4.0'];

    /**
     * Build the file picker item, or null when the file type cannot be told (the picker filters by extension).
     *
     * @param array $result one entry of the API's results
     * @return array|null
     */
    public static function from_result(array $result): ?array {
        $extension = self::extension($result);
        if ($extension === null || empty($result['id'])) {
            return null;
        }

        $title = trim((string) ($result['title'] ?? ''));
        $name = $title === '' ? 'openverse-' . substr($result['id'], 0, 8) : $title;
        $name = clean_filename(preg_replace('/\.(' . implode('|', array_keys(self::EXTENSIONS)) . ')$/i', '', $name));

        $licence = self::licence((string) ($result['license'] ?? ''), (string) ($result['license_version'] ?? ''));
        $creator = trim((string) ($result['creator'] ?? ''));
        $author = $creator === '' ? get_string('unknowncreator', 'repository_openverse') : $creator;
        if ($licence === 'unknown' && !empty($result['license'])) {
            // Moodle has no matching licence: keep the exact one with the credit, where the person picking will see it.
            $author .= ' (' . self::licence_label($result['license'], (string) ($result['license_version'] ?? '')) . ')';
        }

        $item = [
            'title' => $name . '.' . $extension,
            'shorttitle' => $title === '' ? $name : $title,
            'source' => $result['id'],
            'thumbnail' => $result['thumbnail'] ?? '',
            'thumbnail_width' => 120,
            'thumbnail_height' => 90,
            'license' => $licence,
            'author' => $author,
        ];
        if (!empty($result['width']) && !empty($result['height'])) {
            $item['dimensions'] = (int) $result['width'] . ' x ' . (int) $result['height'];
        }
        if (!empty($result['filesize'])) {
            $item['size'] = (int) $result['filesize'];
        }
        return $item;
    }

    /**
     * Moodle's licence shortname for an Openverse licence: exact CC 4.0 matches, public domain, else unknown.
     *
     * Core only ships the 4.0 versions; calling a CC BY 2.0 work "CC BY 4.0" would be wrong.
     *
     * @param string $licence Openverse licence code, such as by-sa or cc0
     * @param string $version licence version, such as 4.0
     * @return string
     */
    public static function licence(string $licence, string $version): string {
        if ($licence === 'cc0' || $licence === 'pdm') {
            return 'public';
        }
        if ($version === '4.0' && isset(self::CC4[$licence])) {
            return self::CC4[$licence];
        }
        return 'unknown';
    }

    /**
     * A short human label, such as "CC BY-NC 2.0".
     *
     * @param string $licence
     * @param string $version
     * @return string
     */
    private static function licence_label(string $licence, string $version): string {
        return trim('CC ' . strtoupper($licence) . ' ' . $version);
    }

    /**
     * The file extension from the file type, or else from the URL path. Null when neither is a web image.
     *
     * @param array $result
     * @return string|null
     */
    private static function extension(array $result): ?string {
        $candidates = [strtolower((string) ($result['filetype'] ?? ''))];
        $path = (string) parse_url((string) ($result['url'] ?? ''), PHP_URL_PATH);
        $candidates[] = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        foreach ($candidates as $candidate) {
            if ($candidate !== '') {
                return self::EXTENSIONS[$candidate] ?? null;
            }
        }
        return null;
    }
}
