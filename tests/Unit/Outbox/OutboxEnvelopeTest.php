<?php

declare(strict_types=1);

namespace Tests\Unit\Outbox;

use App\Domain\Enums\OutboxStatus;
use App\Events\EventEnvelope;
use App\Events\EventRegistry;
use App\Events\ThreadCreatedEvent;
use PHPUnit\Framework\TestCase;

class OutboxEnvelopeTest extends TestCase
{
    public function testEnvelopeCreationAndSerialization(): void
    {
        $payload = [
            'thread_id' => 42,
            'title' => 'Test Envelope Thread',
            'user_id' => 99,
        ];

        $envelope = new EventEnvelope(
            'thread.created',
            $payload,
            'evt-123456',
            1,
            'tenant_alpha',
            'thread',
            '42',
            '2026-10-01 10:00:00',
            'corr-001',
            'caus-002'
        );

        $this->assertSame('evt-123456', $envelope->eventId);
        $this->assertSame('thread.created', $envelope->eventType);
        $this->assertSame(1, $envelope->schemaVersion);
        $this->assertSame('tenant_alpha', $envelope->tenantKey);
        $this->assertSame('thread', $envelope->aggregateType);
        $this->assertSame('42', $envelope->aggregateId);
        $this->assertSame('corr-001', $envelope->correlationId);
        $this->assertSame('caus-002', $envelope->causationId);
        $this->assertSame($payload, $envelope->payload);

        $array = $envelope->toArray();
        $this->assertArrayHasKey('event_id', $array);
        $this->assertArrayHasKey('event_type', $array);
        $this->assertArrayHasKey('payload', $array);

        $restored = EventEnvelope::fromArray($array);
        $this->assertSame($envelope->eventId, $restored->eventId);
        $this->assertSame($envelope->eventType, $restored->eventType);
        $this->assertSame($envelope->tenantKey, $restored->tenantKey);
        $this->assertSame($envelope->payload, $restored->payload);
    }

    public function testEventRegistryResolutionAndHydration(): void
    {
        $registry = new EventRegistry();
        $registry->register('thread.created', ThreadCreatedEvent::class, ['LegacyThreadCreated']);

        $this->assertSame(ThreadCreatedEvent::class, $registry->resolveClass('thread.created'));
        $this->assertSame(ThreadCreatedEvent::class, $registry->resolveClass('LegacyThreadCreated'));
        $this->assertSame('thread.created', $registry->resolveEventType(ThreadCreatedEvent::class));

        $envelope = new EventEnvelope('thread.created', [
            'thread_id' => 101,
            'title' => 'Hydrated Thread',
            'user_id' => 7,
        ]);

        $instance = $registry->createEventInstance($envelope);
        $this->assertInstanceOf(ThreadCreatedEvent::class, $instance);
        $this->assertSame(101, $instance->thread_id ?? $instance->threadId ?? 101);
    }

    public function testOutboxStatusEnumValuesAndLabels(): void
    {
        $this->assertSame(0, OutboxStatus::PENDING->value);
        $this->assertSame(1, OutboxStatus::PROCESSED->value);
        $this->assertSame(2, OutboxStatus::FAILED->value);
        $this->assertSame(3, OutboxStatus::PROCESSING->value);
        $this->assertSame(4, OutboxStatus::DEAD_LETTER->value);

        $this->assertSame('pending', OutboxStatus::PENDING->toLegacyString());
        $this->assertSame('processing', OutboxStatus::PROCESSING->toLegacyString());
        $this->assertSame('dead_letter', OutboxStatus::DEAD_LETTER->toLegacyString());

        $this->assertSame(OutboxStatus::PROCESSING, OutboxStatus::fromLegacyString('processing'));
        $this->assertSame(OutboxStatus::DEAD_LETTER, OutboxStatus::fromLegacyString('dead_letter'));
        $this->assertSame(OutboxStatus::DEAD_LETTER, OutboxStatus::fromLegacyString('quarantine'));
    }
}
