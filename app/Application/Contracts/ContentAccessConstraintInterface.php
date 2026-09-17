<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface ContentAccessConstraintInterface
{
    public function canAccessThread(int $userId, int $threadId): bool;

    public function getAccessDenialReason(int $userId, int $threadId): ?string;

    public function isThreadAdult(int $threadId): bool;

    public function markThreadAdult(int $threadId, bool $isAdult, ?int $markedBy = null): void;
}

