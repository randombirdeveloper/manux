<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Domain\Entities\OutboxMessage;
use App\Domain\Enums\OutboxStatus;

final class OutboxEntityStateMutator
{
    public static function isValidClaim(OutboxMessage $message, string $claimToken): bool
    {
        return $message->claim_token === $claimToken
            && $message->getStatus() === OutboxStatus::PROCESSING;
    }

    public static function applyClaimState(OutboxMessage $message, string $token, string $leaseExpiresAt): void
    {
        $message->setStatus(OutboxStatus::PROCESSING);
        $message->claim_token = $token;
        $message->lease_expires_at = $leaseExpiresAt;
    }

    public static function canClaimPending(
        OutboxMessage $message,
        string $now,
        int|string|null $tenantId,
        ?string $eventType
    ): bool {
        if ($message->id === null) {
            return false;
        }
        if ($tenantId !== null && (string)$message->tenant_id !== (string)$tenantId) {
            return false;
        }
        if ($eventType !== null && $eventType !== '' && $message->getEventType() !== $eventType) {
            return false;
        }
        if ($message->available_at !== null && $message->available_at > $now) {
            return false;
        }
        return true;
    }

    public static function markCompleted(OutboxMessage $message): void
    {
        $message->setStatus(OutboxStatus::PROCESSED);
        $message->processed_at = date('Y-m-d H:i:s');
        $message->claim_token = null;
        $message->lease_expires_at = null;
    }

    public static function markFailedState(
        OutboxMessage $message,
        string $errorText,
        string $errorClass,
        bool $isDeadLetter,
        ?string $availableAt
    ): void {
        $message->setStatus($isDeadLetter ? OutboxStatus::DEAD_LETTER : OutboxStatus::PENDING);
        $message->error = $errorText;
        $message->error_class = $errorClass;
        $message->available_at = $availableAt;
        $message->claim_token = null;
        $message->lease_expires_at = null;
    }

    public static function resetForRetry(OutboxMessage $message): void
    {
        $message->processed_at = null;
        $message->error = null;
        $message->error_class = null;
        $message->attempts = 0;
        $message->claim_token = null;
        $message->lease_expires_at = null;
        $message->available_at = null;
        $message->setStatus(OutboxStatus::PENDING);
    }

    public static function isPurgeableProcessed(object $message): bool
    {
        return $message instanceof OutboxMessage
            && (!empty($message->processed_at)
                || $message->getStatus() === OutboxStatus::PROCESSED
                || $message->status === 'processed'
                || $message->status === 1);
    }
}
