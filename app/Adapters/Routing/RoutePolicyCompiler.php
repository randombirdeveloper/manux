<?php

declare(strict_types=1);

namespace App\Adapters\Routing;

use App\Domain\Enums\RouteAuthScheme;
use App\Domain\Enums\RouteScope;
use App\Http\Middlewares\AdminAuthMiddleware;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\ModerationAuthMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;
use App\Http\Middlewares\TenantContextMiddleware;
use App\Http\Middlewares\WebAuthMiddleware;
use App\Http\Routing\RoutePolicyRegistry;
use InvalidArgumentException;

final class RoutePolicyCompiler
{
    private const VALID_AUTH = [
        'public', 'guest', 'user', 'moderator', 'admin', 'api', 'api.public', 'authenticated'
    ];

    private const VALID_TENANT = [
        'required', 'optional', 'none', 'disabled'
    ];

    private const VALID_CSRF = [
        'enabled', 'disabled'
    ];

    private RoutePolicyRegistry $policyRegistry;

    public function __construct(?RoutePolicyRegistry $policyRegistry = null)
    {
        $this->policyRegistry = $policyRegistry ?? new RoutePolicyRegistry();
    }

    public function compile(array $metadata, array $explicitMiddlewares = []): array
    {
        $scope = (string)($metadata['scope'] ?? 'web');
        $auth = (string)($metadata['authentication'] ?? 'public');
        $csrf = (string)($metadata['csrf'] ?? ($scope === 'api' ? 'disabled' : 'enabled'));
        $rateLimit = isset($metadata['rateLimitProfile']) ? (string)$metadata['rateLimitProfile'] : null;
        $permission = isset($metadata['permission']) && is_string($metadata['permission']) && $metadata['permission'] !== ''
            ? $metadata['permission']
            : null;
        $tenant = (string)($metadata['tenant'] ?? 'optional');

        $remainingExplicit = [];
        foreach ($explicitMiddlewares as $m) {
            if (!is_string($m) || $m === '') {
                continue;
            }

            if (in_array($m, [AdminAuthMiddleware::class, 'admin'], true)) {
                $routeName = (string)($metadata['name'] ?? '');
                $isPublicAdminAuth = in_array($routeName, ['admin.login', 'admin.login.post', 'admin.password.request', 'admin.password.email'], true);
                if ($auth === 'public' && !$isPublicAdminAuth) {
                    $auth = 'admin';
                }
                continue;
            }

            if (in_array($m, [ModerationAuthMiddleware::class, 'moderator'], true)) {
                if ($auth === 'public') {
                    $auth = 'moderator';
                }
                continue;
            }

            if (in_array($m, [ApiAuthMiddleware::class, 'api.auth'], true)) {
                if ($auth === 'public') {
                    $auth = 'api';
                }
                continue;
            }

            if (in_array($m, [WebAuthMiddleware::class, 'auth'], true)) {
                if ($auth === 'public') {
                    $auth = 'user';
                }
                continue;
            }

            if (str_starts_with($m, 'permission:')) {
                $pSlug = substr($m, 11);
                if ($permission === null && $pSlug !== '') {
                    $permission = $pSlug;
                }
                continue;
            }

            $remainingExplicit[] = $m;
        }

        if (!in_array($auth, self::VALID_AUTH, true)) {
            throw new InvalidArgumentException("Invalid route authentication scheme: '{$auth}'");
        }

        if (!in_array($tenant, self::VALID_TENANT, true)) {
            throw new InvalidArgumentException("Invalid route tenant policy: '{$tenant}'");
        }

        if (!in_array($csrf, self::VALID_CSRF, true)) {
            throw new InvalidArgumentException("Invalid route CSRF setting: '{$csrf}'");
        }

        $compiled = [];

        foreach ($this->policyRegistry->getAuthMiddlewares($auth, $scope) as $m) {
            $compiled[] = $m;
        }

        if ($tenant !== 'none' && $tenant !== 'disabled') {
            $compiled[] = TenantContextMiddleware::class;
        }

        if ($permission !== null) {
            $compiled[] = 'permission:' . $permission;
        }

        foreach ($this->policyRegistry->getCsrfMiddleware($csrf, $scope) as $m) {
            $compiled[] = $m;
        }

        foreach ($this->policyRegistry->getRateLimitMiddleware($rateLimit) as $m) {
            $compiled[] = $m;
        }

        foreach ($remainingExplicit as $m) {
            $compiled[] = $m;
        }

        return array_values(array_unique($compiled));
    }
}
