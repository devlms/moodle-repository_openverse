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

use core\di;
use core\http_client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;

/**
 * The Openverse API: image search and image details, anonymous or as a registered client.
 *
 * Requests go through Moodle's HTTP client, so the site's proxy and blocked-host settings apply.
 *
 * @package    repository_openverse
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var string The API, unless a test site points elsewhere with the hidden apiurl setting. */
    public const API = 'https://api.openverse.org/v1';

    /** @var int Anonymous requests may not ask for more than 20 results a page. */
    public const PAGE_SIZE = 20;

    /** @var string An Openverse image id. */
    public const ID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    /**
     * Search images.
     *
     * @param string $query the words to search for
     * @param int $page from 1
     * @param string $licencetype '' or the API's license_type value (commercial, modification or both)
     * @return array the decoded response: page_count, results...
     */
    public function search(string $query, int $page, string $licencetype): array {
        $params = [
            'q' => \core_text::substr(trim($query), 0, 200),
            'page' => max(1, $page),
            'page_size' => self::PAGE_SIZE,
            'mature' => 'false',
        ];
        if ($licencetype !== '') {
            $params['license_type'] = $licencetype;
        }
        return $this->get('/images/', $params);
    }

    /**
     * One image's details, by id. Anything that is not an Openverse id is refused before any request.
     *
     * @param string $id
     * @return array
     */
    public function image(string $id): array {
        if (!preg_match(self::ID_PATTERN, $id)) {
            throw new \repository_exception('invalidid', 'repository_openverse');
        }
        return $this->get('/images/' . $id . '/', []);
    }

    /**
     * GET an API path and decode the JSON.
     *
     * @param string $path
     * @param array $params
     * @return array
     */
    private function get(string $path, array $params): array {
        $options = [
            RequestOptions::QUERY => $params,
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::TIMEOUT => 20,
            RequestOptions::HEADERS => ['Accept' => 'application/json'],
        ];
        $token = $this->token();
        if ($token !== null) {
            $options[RequestOptions::HEADERS]['Authorization'] = 'Bearer ' . $token;
        }
        try {
            $response = di::get(http_client::class)->get(self::base() . $path, $options);
        } catch (GuzzleException $e) {
            throw new \repository_exception('unreachable', 'repository_openverse', '', null, $e->getMessage());
        }
        return self::decode($response);
    }

    /**
     * The access token of a registered client, from the cache or newly fetched. Null when the site is anonymous.
     *
     * @return string|null
     */
    private function token(): ?string {
        $clientid = (string) get_config('openverse', 'clientid');
        $secret = (string) get_config('openverse', 'clientsecret');
        if ($clientid === '' || $secret === '') {
            return null;
        }
        $cache = \cache::make('repository_openverse', 'token');
        $key = sha1($clientid . "\0" . $secret);
        $cached = $cache->get($key);
        if (is_array($cached) && $cached['expires'] > time()) {
            return $cached['token'];
        }
        try {
            $response = di::get(http_client::class)->post(self::base() . '/auth_tokens/token/', [
                RequestOptions::FORM_PARAMS => [
                    'grant_type' => 'client_credentials',
                    'client_id' => $clientid,
                    'client_secret' => $secret,
                ],
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::TIMEOUT => 20,
            ]);
        } catch (GuzzleException $e) {
            throw new \repository_exception('unreachable', 'repository_openverse', '', null, $e->getMessage());
        }
        $data = self::decode($response);
        if (empty($data['access_token'])) {
            throw new \repository_exception('apierror', 'repository_openverse', '', $response->getStatusCode(), 'no access token');
        }
        // Renew a minute early so a token never runs out in the middle of a search.
        $cache->set($key, ['token' => $data['access_token'], 'expires' => time() + (int) ($data['expires_in'] ?? 3600) - 60]);
        return $data['access_token'];
    }

    /**
     * Decode a response, with clear errors for rate limits and failures.
     *
     * @param ResponseInterface $response
     * @return array
     */
    private static function decode(ResponseInterface $response): array {
        $status = $response->getStatusCode();
        if ($status === 429) {
            throw new \repository_exception('ratelimited', 'repository_openverse');
        }
        $data = json_decode((string) $response->getBody(), true);
        if ($status !== 200 || !is_array($data)) {
            throw new \repository_exception('apierror', 'repository_openverse', '', $status);
        }
        return $data;
    }

    /**
     * The API base URL, without a trailing slash.
     *
     * @return string
     */
    private static function base(): string {
        $url = (string) get_config('openverse', 'apiurl');
        return rtrim($url !== '' ? $url : self::API, '/');
    }
}
