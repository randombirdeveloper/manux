<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\ProblemDetailsResponder;
use PHPUnit\Framework\TestCase;

final class ProblemDetailsResponderTest extends TestCase
{
    public function testProblemDetailsStructure(): void
    {
        $responder = new ProblemDetailsResponder();
        $response = $responder->respond(
            404,
            'errors.not_found_title',
            'errors.not_found_detail',
            '/api/v1/threads/999',
            ['thread_id' => 'not_found']
        );

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));

        $body = json_decode((string)$response->getBody(), true);
        self::assertSame('https://tools.ietf.org/html/rfc9457', $body['type']);
        self::assertSame(404, $body['status']);
        self::assertSame('/api/v1/threads/999', $body['instance']);
        self::assertArrayHasKey('errors', $body);
    }
}
