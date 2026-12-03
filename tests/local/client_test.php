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

use GuzzleHttp\Psr7\Response;

/**
 * Tests for the Openverse API client.
 *
 * @package    repository_openverse
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \repository_openverse\local\client
 */
final class client_test extends \advanced_testcase {
    /**
     * A search asks for one page of 20 safe images, with the licence filter, and returns the decoded body.
     */
    public function test_search_request(): void {
        $this->resetAfterTest();
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append(new Response(
            200,
            ['Content-Type' => 'application/json'],
            file_get_contents(__DIR__ . '/../fixtures/search.json')
        ));

        $data = (new client())->search('volcano eruption', 3, 'commercial,modification');

        $this->assertSame(12, $data['page_count']);
        $this->assertCount(4, $data['results']);
        $this->assertCount(1, $history);
        $request = $history[0]['request'];
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('api.openverse.org', $request->getUri()->getHost());
        $this->assertSame('/v1/images/', $request->getUri()->getPath());
        parse_str($request->getUri()->getQuery(), $query);
        $this->assertSame(['q' => 'volcano eruption', 'page' => '3', 'page_size' => '20', 'mature' => 'false',
            'license_type' => 'commercial,modification'], $query);
        $this->assertFalse($request->hasHeader('Authorization'));
    }

    /**
     * No licence filter means no license_type parameter, and a query is cut to the API's 200 characters.
     */
    public function test_search_without_filter(): void {
        $this->resetAfterTest();
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append(new Response(200, [], '{"page_count":0,"results":[]}'));

        (new client())->search(str_repeat('é', 250), 1, '');

        parse_str($history[0]['request']->getUri()->getQuery(), $query);
        $this->assertArrayNotHasKey('license_type', $query);
        $this->assertSame(200, \core_text::strlen($query['q']));
    }

    /**
     * Too many requests gets its own message, so people know to wait rather than retry.
     */
    public function test_rate_limited(): void {
        $this->resetAfterTest();
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append(new Response(429, [], '{"detail":"Request was throttled."}'));

        $this->expectException(\repository_exception::class);
        $this->expectExceptionMessage(get_string('ratelimited', 'repository_openverse'));
        (new client())->search('cat', 1, '');
    }

    /**
     * Other errors from the API are reported as such, not as an empty result.
     */
    public function test_server_error(): void {
        $this->resetAfterTest();
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append(new Response(503, [], 'Service Unavailable'));

        $this->expectException(\repository_exception::class);
        $this->expectExceptionMessage(get_string('apierror', 'repository_openverse', 503));
        (new client())->search('cat', 1, '');
    }

    /**
     * With client credentials, the client gets a token once and sends it as a bearer token.
     */
    public function test_registered_client_uses_a_cached_token(): void {
        $this->resetAfterTest();
        set_config('clientid', 'devlms-test-id', 'openverse');
        set_config('clientsecret', 'devlms-test-secret', 'openverse');
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append(new Response(200, [], '{"access_token":"tok-1","expires_in":36000,"token_type":"Bearer"}'));
        $mock->append(new Response(200, [], '{"page_count":0,"results":[]}'));
        $mock->append(new Response(200, [], '{"page_count":0,"results":[]}'));

        (new client())->search('cat', 1, '');
        (new client())->search('dog', 1, '');

        $this->assertCount(3, $history);
        $token = $history[0]['request'];
        $this->assertSame('POST', $token->getMethod());
        $this->assertSame('/v1/auth_tokens/token/', $token->getUri()->getPath());
        parse_str((string) $token->getBody(), $form);
        $this->assertSame(['grant_type' => 'client_credentials', 'client_id' => 'devlms-test-id',
            'client_secret' => 'devlms-test-secret'], $form);
        $this->assertSame('Bearer tok-1', $history[1]['request']->getHeaderLine('Authorization'));
        $this->assertSame('Bearer tok-1', $history[2]['request']->getHeaderLine('Authorization'));
    }

    /**
     * Image details are fetched by id, and anything that is not an Openverse id is refused before any request.
     */
    public function test_image_by_id(): void {
        $this->resetAfterTest();
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $result = json_decode(file_get_contents(__DIR__ . '/../fixtures/search.json'), true)['results'][1];
        $mock->append(new Response(200, [], json_encode($result)));

        $image = (new client())->image('0a1b2c3d-1111-4222-8333-444455556666');

        $this->assertSame('Lava field, Hawaii', $image['title']);
        $this->assertSame('/v1/images/0a1b2c3d-1111-4222-8333-444455556666/', $history[0]['request']->getUri()->getPath());

        foreach (['https://evil.example/x.jpg', '../../admin', '0a1b2c3d-1111-4222-8333-44445555666', ''] as $bad) {
            try {
                (new client())->image($bad);
                $this->fail("Accepted $bad");
            } catch (\repository_exception $e) {
                $this->assertSame('invalidid', $e->errorcode);
            }
        }
        $this->assertCount(1, $history);
    }
}
