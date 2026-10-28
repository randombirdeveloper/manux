<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Cache\Cache;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\RateLimitExceededException;
use App\Security\ClientIpResolver;
use App\Security\ClientIpResolverInterface;
use App\Tenancy\TenantContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class RateLimiterMiddleware implements MiddlewareInterface
{
    private Cache $cache;
    private int $maxAttempts;
    private int $decaySeconds;
    private string $prefix;
    private ClientIpResolverInterface $ipResolver;

    public function __construct(
        ?Cache $cache = null,
        int $maxAttempts = 1000,
        int $decaySeconds = 60,
        string $prefix = 'global',
        ?ClientIpResolverInterface $ipResolver = null
    ) {
        $this->cache = $cache ?? new Cache();
        $this->maxAttempts = $maxAttempts;
        $this->decaySeconds = $decaySeconds;
        $this->prefix = $prefix;
        $this->ipResolver = $ipResolver ?? new ClientIpResolver();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        if (str_starts_with($path, '/assets/') || str_starts_with($path, '/themes/') || preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2|ttf|eot)$/i', $path)) {
            return $handler->handle($request);
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? (TenantContext::getCurrentTenant() ?? 'global'));
        $clientIp = $this->ipResolver->resolve($request);
        $userId = $request->getAttribute('user_id') ?? ($_SESSION['user_id'] ?? null);
        $isAuthenticated = is_numeric($userId) && (int)$userId > 0;
        $roleId = $isAuthenticated ? $request->getAttribute('role_id') : null;
        if ($isAuthenticated && $roleId === null && isset($_SESSION['role_id'])) {
            $roleId = (int)$_SESSION['role_id'];
        }
        $identifier = $isAuthenticated ? "user_{$userId}" : "ip_{$clientIp}";

        [$limit, $decay, $bucket] = $this->resolveLimitsForPath($path, $roleId !== null ? (int)$roleId : null, $isAuthenticated);
        $windowKey = 'rate_limit_sliding_' . $this->prefix . '_' . $bucket . '_' . $tenantId . '_' . md5($identifier);
        $now = microtime(true);
        $timestamps = $this->getSlidingWindowHits($windowKey, $now, $decay);

        if (count($timestamps) >= $limit) {
            $oldest = !empty($timestamps) ? min($timestamps) : $now;
            $retryAfter = max(1, (int)ceil($oldest + $decay - $now));
            $resetAt = (int)ceil($oldest + $decay);

            $headers = [
                'X-RateLimit-Limit' => (string)$limit,
                'X-RateLimit-Remaining' => '0',
                'X-RateLimit-Reset' => (string)$resetAt,
                'Retry-After' => (string)$retryAfter,
            ];

            $msg = __('rate_limit.exceeded', ['seconds' => (string)$retryAfter]);
            if ($msg === 'rate_limit.exceeded') {
                $msg = __('messages.too_many_requests');
            }

            $exception = new RateLimitExceededException($retryAfter, $msg, 0, null, $headers);
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();

            return $exceptionHandler->handle($exception, $request);
        }

        $timestamps[] = $now;
        $this->cache->set($windowKey, $timestamps, $decay * 2);

        $response = $handler->handle($request);

        $remaining = max(0, $limit - count($timestamps));
        $oldest = min($timestamps);
        $resetAt = (int)ceil($oldest + $decay);

        return $response
            ->withHeader('X-RateLimit-Limit', (string)$limit)
            ->withHeader('X-RateLimit-Remaining', (string)$remaining)
            ->withHeader('X-RateLimit-Reset', (string)$resetAt);
    }

    private function resolveLimitsForPath(string $path, ?int $roleId = null, bool $isAuthenticated = false): array
    {
        if ($isAuthenticated && $roleId !== null) {
            $role = \App\Domain\Enums\UserRole::tryFrom($roleId);
            if ($role !== null && $role->isStaff()) {
                return [max($this->maxAttempts, 5000), $this->decaySeconds, 'staff'];
            }
        }

        $authPrefixes = array_values(array_unique(array_filter([
            '/api/auth',
            '/api/v1/auth',
            '/auth/',
            route_path('login', [], 'en'),
            route_path('login', [], 'tr'),
            route_path('login', [], 'de'),
            route_path('register', [], 'en'),
            route_path('register', [], 'tr'),
            route_path('register', [], 'de'),
            '/password/',
            '/sifre-',
            route_path('admin.login', [], 'en'),
            route_path('admin.login', [], 'tr'),
            route_path('admin.login', [], 'de'),
            '/yonetim/giris',
        ])));
        foreach ($authPrefixes as $authPrefix) {
            if ($path === rtrim($authPrefix, '/') || str_starts_with($path, $authPrefix)) {
                return [min($this->maxAttempts, 10), 60, 'auth'];
            }
        }

        if ($isAuthenticated && $roleId !== null) {
            $role = \App\Domain\Enums\UserRole::tryFrom($roleId);
            if ($role === \App\Domain\Enums\UserRole::VIP) {
                return [max($this->maxAttempts, 300), $this->decaySeconds, 'vip'];
            }
        }

        if (str_starts_with($path, '/api/')) {
            return [min($this->maxAttempts, 120), $this->decaySeconds, 'api'];
        }

        if ($isAuthenticated) {
            return [max($this->maxAttempts, 120), $this->decaySeconds, 'web'];
        }

        return [$this->maxAttempts, $this->decaySeconds, 'web'];
    }

    private function getSlidingWindowHits(string $key, float $now, int $decaySeconds): array
    {
        $windowStart = $now - (float)$decaySeconds;
        $raw = $this->cache->get($key, []);
        $timestamps = is_array($raw) ? $raw : [];

        $valid = [];
        foreach ($timestamps as $ts) {
            if (is_numeric($ts) && (float)$ts > $windowStart) {
                $valid[] = (float)$ts;
            }
        }

        return $valid;
    }
}
