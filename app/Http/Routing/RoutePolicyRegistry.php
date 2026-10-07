<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Domain\Enums\RouteAuthScheme;
use App\Domain\Enums\RouteScope;
use App\Http\Middlewares\AdminAuthMiddleware;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\ModerationAuthMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;
use App\Http\Middlewares\WebAuthMiddleware;

final class RoutePolicyRegistry
{
    private array $authMiddlewareMap = [
        'public' => [],
        'guest' => [WebAuthMiddleware::class],
        'user' => [WebAuthMiddleware::class],
        'moderator' => [WebAuthMiddleware::class, ModerationAuthMiddleware::class],
        'admin' => [AdminAuthMiddleware::class],
        'api' => [ApiAuthMiddleware::class],
        'api.public' => [],
    ];

    private array $rateLimitProfiles = [
        'default' => RateLimiterMiddleware::class,
        'auth' => RateLimiterMiddleware::class,
        'api' => RateLimiterMiddleware::class,
        'search' => RateLimiterMiddleware::class,
    ];

    public function getAuthMiddlewares(string $authentication, string $scope): array
    {
        if ($authentication === RouteAuthScheme::PUBLIC->value || $authentication === RouteAuthScheme::GUEST->value) {
            return $this->authMiddlewareMap[$authentication] ?? [];
        }

        if ($scope === RouteScope::API->value) {
            return $authentication === RouteAuthScheme::PUBLIC->value ? [] : [ApiAuthMiddleware::class];
        }

        return $this->authMiddlewareMap[$authentication] ?? [];
    }

    public function getCsrfMiddleware(string $csrf, string $scope): array
    {
        if ($csrf === 'disabled' || $scope === 'api') {
            return [];
        }
        return [CsrfMiddleware::class];
    }

    public function getRateLimitMiddleware(?string $profile): array
    {
        if ($profile === null || $profile === '' || $profile === 'none') {
            return [];
        }
        return [$this->rateLimitProfiles[$profile] ?? RateLimiterMiddleware::class];
    }
}
