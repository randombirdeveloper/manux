<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Infrastructure\Monitoring\LoggingTelemetryAdapter;
use App\Infrastructure\Monitoring\TelemetryEvent;
use PHPUnit\Framework\TestCase;

final class TelemetryEventTest extends TestCase
{
    public function testTelemetrySanitizesSensitiveKeys(): void
    {
        $event = new TelemetryEvent(
            'user.login',
            [
                'user_id' => 123,
                'email' => 'user@example.com',
                'password' => 'secret123',
                'device' => 'desktop',
            ],
            'tenant_alpha'
        );

        self::assertSame('user.login', $event->getEventName());
        self::assertSame('tenant_alpha', $event->getTenantId());

        $payload = $event->getPayload();
        self::assertArrayHasKey('user_id', $payload);
        self::assertArrayHasKey('device', $payload);
        self::assertArrayNotHasKey('email', $payload);
        self::assertArrayNotHasKey('password', $payload);
    }

    public function testLoggingTelemetryAdapterBuffersEvents(): void
    {
        $adapter = new LoggingTelemetryAdapter();
        $event = new TelemetryEvent('page.view', ['route' => 'home'], 'default');

        $adapter->record($event);
        self::assertSame(1, $adapter->getBufferedCount());

        $adapter->flush();
        self::assertSame(0, $adapter->getBufferedCount());
    }
}
