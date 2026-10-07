<?php

declare(strict_types=1);

namespace App\Http\Helpers;

use App\Exceptions\UnauthorizedException;

final class WebAuthHelper
{
    public static function resolveUserId(): int
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $userId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? null;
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
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $userId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? null;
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

    public static function getUserAvatar(?int $userId = null): string
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $sessionAvatar = $_SESSION['avatar'] ?? $_SESSION['user']['avatar'] ?? $_SESSION['avatar_url'] ?? $_SESSION['user']['avatar_url'] ?? $_SESSION['admin_avatar'] ?? null;
        if (is_string($sessionAvatar) && trim($sessionAvatar) !== '') {
            return \App\Core\UploadPathConfig::getAvatarUrl(trim($sessionAvatar));
        }

        $resolvedUserId = $userId ?? self::getUserId();
        if ($resolvedUserId === null || $resolvedUserId <= 0) {
            return '';
        }

        try {
            if (function_exists('app')) {
                $container = app();
                $repo = null;
                if ($container->has(\App\Domain\Repositories\UserRepositoryInterface::class)) {
                    $repo = $container->get(\App\Domain\Repositories\UserRepositoryInterface::class);
                } elseif ($container->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)) {
                    $repo = $container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class);
                }
                if ($repo !== null) {
                    $user = $repo->find($resolvedUserId);
                    if ($user !== null) {
                        $rawAvatar = (string)($user->avatar ?? $user->avatar_url ?? (is_array($user) ? ($user['avatar'] ?? $user['avatar_url'] ?? '') : ''));
                        if ($rawAvatar !== '') {
                            $_SESSION['avatar'] = $rawAvatar;
                            if (!isset($_SESSION['username']) || (string)$_SESSION['username'] === '') {
                                $_SESSION['username'] = $user->username ?? '';
                            }
                            return \App\Core\UploadPathConfig::getAvatarUrl($rawAvatar);
                        }
                    }
                }
            }
        } catch (\Throwable) {
            return '';
        }

        $_SESSION['avatar'] = '';
        return '';
    }

    public static function hasCapability(\App\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|\BackedEnum|string $capability, ?int $userId = null): bool
    {
        $resolvedUserId = $userId ?? self::getUserId();
        if ($resolvedUserId === null || $resolvedUserId <= 0) {
            return false;
        }

        try {
            if (function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)) {
                return app(\App\Application\Contracts\PrincipalAuthorizationInterface::class)->hasCapability($resolvedUserId, $capability);
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }
}
