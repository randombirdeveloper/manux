<?php

declare(strict_types=1);

namespace App\Http\Helpers;

use App\Exceptions\UnauthorizedException;

final class WebAuthHelper
{
    public static function resolveUserId(): int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId) && !(is_string($userId) && ctype_digit($userId))) {
            throw new UnauthorizedException(__('errors.unauthorized'));
        }

        $resolvedUserId = (int)$userId;
        if ($resolvedUserId < 1) {
            throw new UnauthorizedException(__('errors.unauthorized'));
        }

        return $resolvedUserId;
    }

    public static function getUserId(): ?int
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId) && !(is_string($userId) && ctype_digit($userId))) {
            return null;
        }

        $resolved = (int)$userId;
        return $resolved > 0 ? $resolved : null;
    }

    public static function isLoggedIn(): bool
    {
        return self::getUserId() !== null;
    }
}
