<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;
use InvalidArgumentException;

enum OutboxStatus: int
{
    use IntStatusEnumTrait;

    case PENDING = 0;
    case PROCESSED = 1;
    case FAILED = 2;
    case PROCESSING = 3;
    case DEAD_LETTER = 4;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'outbox.status.pending',
            self::PROCESSED => 'outbox.status.processed',
            self::FAILED => 'outbox.status.failed',
            self::PROCESSING => 'outbox.status.processing',
            self::DEAD_LETTER => 'outbox.status.dead_letter',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'pending' => self::PENDING,
            'processed' => self::PROCESSED,
            'failed' => self::FAILED,
            'processing' => self::PROCESSING,
            'dead_letter', 'quarantine' => self::DEAD_LETTER,
            default => throw new InvalidArgumentException("Unknown outbox status: {$value}"),
        };
    }
}
