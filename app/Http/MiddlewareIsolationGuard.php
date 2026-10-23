<?php

declare(strict_types=1);

namespace App\Http;

use App\Core\Isolation\CoreIsolationBoundary;
use App\Enums\IsolationLayer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

final class MiddlewareIsolationGuard implements MiddlewareInterface
{
    private const array CORE_CRITICAL_MIDDLEWARES = [
        'App\\Http\\Middlewares\\CsrfMiddleware',
        'App\\Http\\Middlewares\\AdminAuthMiddleware',
        'App\\Http\\Middlewares\\WebAuthMiddleware',
        'App\\Http\\Middlewares\\ApiAuthMiddleware',
        'App\\Http\\Middlewares\\SessionMiddleware',
        'App\\Http\\Middlewares\\RateLimitMiddleware',
        'App\\Http\\Middlewares\\SecurityHeadersMiddleware',
        'App\\Http\\Middlewares\\MaintenanceModeMiddleware',
        'App\\Http\\Middlewares\\BanCheckMiddleware',
        'App\\Http\\Middlewares\\InstalledCheckMiddleware',
        'App\\Http\\Middlewares\\ContentSecurityPolicyMiddleware',
    ];

    public function __construct(
        private readonly MiddlewareInterface $inner,
        private readonly string $ownerId = 'plugin',
        private readonly ?string $serviceId = null
    ) {
    }

    public static function wrapIfIsolatable(
        MiddlewareInterface $middleware,
        ?string $ownerId = null,
        ?string $serviceId = null
    ): MiddlewareInterface {
        if ($middleware instanceof self) {
            return $middleware;
        }

        $resolvedServiceId = $serviceId ?? ($middleware instanceof LazyMiddleware ? $middleware->getServiceId() : $middleware::class);
        if (self::isCoreCritical($resolvedServiceId, $ownerId)) {
            return $middleware;
        }

        return new self($middleware, $ownerId ?? self::inferOwner($resolvedServiceId), $resolvedServiceId);
    }

    public static function isCoreCritical(string $classNameOrId, ?string $ownerId = null): bool
    {
        $normalized = ltrim($classNameOrId, '\\');
        if (in_array($normalized, self::CORE_CRITICAL_MIDDLEWARES, true)) {
            return true;
        }

        if ($ownerId !== null && $ownerId !== '' && $ownerId !== 'core') {
            return false;
        }

        if (str_starts_with($normalized, 'App\\Plugins\\') || str_starts_with($normalized, 'Plugins\\')) {
            return false;
        }

        return str_starts_with($normalized, 'App\\Http\\Middlewares\\');
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $label = $this->serviceId ?? $this->inner::class;
        if (CoreIsolationBoundary::isQuarantined($this->ownerId)) {
            return $handler->handle($request);
        }

        $downstreamCalled = false;
        $downstreamResponse = null;

        $trackingHandler = new class ($handler, $downstreamCalled, $downstreamResponse) implements RequestHandlerInterface {
            public function __construct(
                private RequestHandlerInterface $delegate,
                private bool &$called,
                private ?ResponseInterface &$response
            ) {
            }

            public function handle(ServerRequestInterface $req): ResponseInterface
            {
                $this->called = true;
                $this->response = $this->delegate->handle($req);
                return $this->response;
            }
        };

        try {
            return $this->inner->process($request, $trackingHandler);
        } catch (Throwable $e) {
            CoreIsolationBoundary::recordFault(
                IsolationLayer::Middleware,
                $this->ownerId !== '' ? $this->ownerId : $label,
                'middleware.process:' . $label,
                $e
            );

            if ($downstreamCalled && $downstreamResponse instanceof ResponseInterface) {
                return $downstreamResponse->withHeader('X-Isolated-Middleware-Fallback', $label);
            }

            return $handler->handle($request)->withHeader('X-Isolated-Middleware-Fallback', $label);
        }
    }

    public function getInner(): MiddlewareInterface
    {
        return $this->inner;
    }

    public function getOwnerId(): string
    {
        return $this->ownerId;
    }

    private static function inferOwner(string $className): string
    {
        $normalized = ltrim($className, '\\');
        if (preg_match('/^(?:App\\\\)?Plugins\\\\([^\\\\]+)\\\\/', $normalized, $matches) === 1) {
            return $matches[1];
        }
        return 'extension';
    }
}
