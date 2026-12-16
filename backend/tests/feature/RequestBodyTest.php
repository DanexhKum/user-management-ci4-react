<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Broken or non-object bodies must be answered by our own 400 and never reach
 * CI4's error handler, whose development output includes every .env value.
 *
 * @internal
 */
final class RequestBodyTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function badBodyProvider(): iterable
    {
        yield 'POST broken JSON'  => ['post', 'users', '{"first_name": "Ada",', 'Invalid JSON body'];
        yield 'PUT broken JSON'   => ['put', 'users/1', '{oops', 'Invalid JSON body'];
        yield 'POST JSON array'   => ['post', 'users', '[1,2]', 'Request body must be a JSON object'];
        yield 'POST empty array'  => ['post', 'users', '[]', 'Request body must be a JSON object'];
        yield 'POST JSON string'  => ['post', 'users', '"hi"', 'Request body must be a JSON object'];
        yield 'POST JSON number'  => ['post', 'users', '123', 'Request body must be a JSON object'];
        yield 'POST JSON null'    => ['post', 'users', 'null', 'Request body must be a JSON object'];
    }

    #[DataProvider('badBodyProvider')]
    public function testBadBodyIsA400WithOnlyOurErrorMessage(string $method, string $path, string $body, string $message): void
    {
        $result = $this->withHeaders(['Content-Type' => 'application/json'])
            ->withBody($body)
            ->call($method, $path);

        $result->assertStatus(400);
        // Exact match: no "trace", "file", "request" or any other key can be present.
        $result->assertJSONExact(['error' => $message]);
        $this->assertStringNotContainsStringIgnoringCase('password', $result->getJSON());
        $this->assertStringNotContainsStringIgnoringCase('trace', $result->getJSON());
    }

    public function testUnknownRouteIsAJson404(): void
    {
        $result = $this->get('no-such-route');

        $result->assertStatus(404);
        $result->assertJSONExact(['error' => 'Not found']);
    }
}
