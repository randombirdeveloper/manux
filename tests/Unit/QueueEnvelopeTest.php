<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Queue\QueueEnvelope;
use PHPUnit\Framework\TestCase;

final class QueueEnvelopeTest extends TestCase
{
    public function testEnvelopeCreationAndSerialization(): void
    {
        $envelope = QueueEnvelope::create(
            'App\\Queue\\Jobs\\SendEmailNotificationJob',
            ['to' => 'user@example.com'],
            'tenant_alpha',
            3
        );

        self::assertSame('App\\Queue\\Jobs\\SendEmailNotificationJob', $envelope->getJobType());
        self::assertSame('tenant_alpha', $envelope->getTenantId());
        self::assertSame(0, $envelope->getAttempt());
        self::assertFalse($envelope->isExhausted());

        $incremented = $envelope->withIncrementedAttempt(30);
        self::assertSame(1, $incremented->getAttempt());
        self::assertNotNull($incremented->getLeaseUntil());

        $serialized = json_encode($incremented);
        self::assertIsString($serialized);

        $deserialized = QueueEnvelope::fromArray(json_decode($serialized, true));
        self::assertSame($incremented->getJobId(), $deserialized->getJobId());
        self::assertSame('tenant_alpha', $deserialized->getTenantId());
        self::assertSame(1, $deserialized->getAttempt());
    }
}
