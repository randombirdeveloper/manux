<?php

declare(strict_types=1);

namespace Tests\Unit\Monitoring;

use App\Monitoring\Tracing\OtlpExporter;
use App\Monitoring\Tracing\PiiScrubber;
use App\Monitoring\Tracing\Span;
use App\Monitoring\Tracing\Tracer;
use PHPUnit\Framework\TestCase;

final class OpenTelemetryTracingTest extends TestCase
{
    public function testPiiScrubberSanitizesSensitiveFields(): void
    {
        $raw = [
            'username' => 'alice',
            'password' => 'superSecret123!',
            'token' => 'jwt.token.here',
            'nested' => [
                'authorization' => 'Bearer eyJhbGciOi...',
                'email' => 'john.doe@example.org',
                'credit_card' => '4532 1234 5678 9010',
                'payment_note' => 'Card 4532 1234 5678 9010 used',
                'safe_field' => 'hello',
            ],
        ];

        $scrubbed = PiiScrubber::scrub($raw);

        self::assertSame('alice', $scrubbed['username']);
        self::assertSame('[REDACTED]', $scrubbed['password']);
        self::assertSame('[REDACTED]', $scrubbed['token']);
        self::assertSame('[REDACTED]', $scrubbed['nested']['authorization']);
        self::assertSame('[REDACTED]', $scrubbed['nested']['credit_card']);
        self::assertSame('Card [REDACTED_CARD] used', $scrubbed['nested']['payment_note']);
        self::assertStringContainsString('@', $scrubbed['nested']['email']);
        self::assertStringContainsString('***', $scrubbed['nested']['email']);
        self::assertStringNotContainsString('john.doe', $scrubbed['nested']['email']);
        self::assertSame('hello', $scrubbed['nested']['safe_field']);
    }

    public function testSpanCreationAndHierarchy(): void
    {
        $tracer = new Tracer(1.0);
        $rootSpan = $tracer->startActiveSpan('http_request', ['http.method' => 'GET', 'http.url' => '/api/v1/threads'], 'SERVER');

        self::assertSame('http_request', $rootSpan->getName());
        self::assertSame('SERVER', $rootSpan->getKind());
        self::assertNull($rootSpan->getParentSpanId());

        $childSpan = $tracer->startActiveSpan('db_query', ['db.statement' => 'SELECT * FROM users WHERE id = 1']);
        self::assertSame($rootSpan->getSpanId(), $childSpan->getParentSpanId());
        self::assertSame($rootSpan->getTraceId(), $childSpan->getTraceId());

        $childSpan->addEvent('cache_miss', ['key' => 'user_1']);
        $tracer->endSpan($childSpan, 'OK');

        $rootSpan->setStatus('OK');
        $tracer->endSpan($rootSpan);

        $completed = $tracer->getCompletedSpans();
        self::assertCount(2, $completed);
    }

    public function testTraceparentExtractionAndInjection(): void
    {
        $tracer = new Tracer(1.0);
        $header = '00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01';

        $extracted = $tracer->extractTraceparent($header);
        self::assertNotNull($extracted);
        self::assertSame('4bf92f3577b34da6a3ce929d0e0e4736', $extracted['trace_id']);
        self::assertSame('00f067aa0ba902b7', $extracted['parent_span_id']);

        $injected = $tracer->injectTraceparent();
        self::assertStringStartsWith('00-', $injected);
        self::assertStringEndsWith('-01', $injected);
    }

    public function testOtlpPayloadFormatting(): void
    {
        $span = new Span(
            'render_view',
            '4bf92f3577b34da6a3ce929d0e0e4736',
            '00f067aa0ba902b7',
            null,
            'INTERNAL',
            null,
            ['template' => 'home.blade.php', 'user_id' => 42]
        );
        $span->end();

        $exporter = new OtlpExporter(null, [], 'forum-web');
        $payload = $exporter->formatOtlpPayload([$span]);

        self::assertArrayHasKey('resourceSpans', $payload);
        self::assertSame('forum-web', $payload['resourceSpans'][0]['resource']['attributes'][0]['value']['stringValue']);
        self::assertCount(1, $payload['resourceSpans'][0]['scopeSpans'][0]['spans']);
        self::assertSame('render_view', $payload['resourceSpans'][0]['scopeSpans'][0]['spans'][0]['name']);
    }
}
