<?php

declare(strict_types=1);

namespace App\Security;

use App\Exceptions\ForbiddenException;

class IdorGuard
{
    /**
     * Enforce resource ownership or administrative privilege.
     * Throws ForbiddenException if access is unauthorized.
     */
    public static function checkOwnership(int $resourceOwnerId, int $currentUserId, bool $isAdmin = false, string $resourceName = 'Resource'): void
    {
        if ($currentUserId <= 0) {
            throw new ForbiddenException("Unauthorized access to {$resourceName}. Invalid user session.");
        }

        if ($resourceOwnerId !== $currentUserId && !$isAdmin) {
            throw new ForbiddenException("Forbidden IDOR access: User {$currentUserId} is not authorized to access {$resourceName} owned by user {$resourceOwnerId}.");
        }
    }

    /**
     * Validate that a user belongs to the requested conversation or tenant organization.
     */
    public static function checkParticipant(array $allowedUserIds, int $currentUserId, bool $isAdmin = false): void
    {
        if (!in_array($currentUserId, $allowedUserIds, true) && !$isAdmin) {
            throw new ForbiddenException("Forbidden IDOR access: User {$currentUserId} is not a participant.");
        }
    }
}
