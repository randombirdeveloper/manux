<?php

declare(strict_types=1);

namespace App\Http;

use App\Application\Contracts\LoginSecurityInterface;
use App\Core\Config;
use App\Core\Container;
use App\Http\Middlewares\CorsMiddleware;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\DebugToolbarMiddleware;
use App\Http\Middlewares\DemoModeMiddleware;
use App\Http\Middlewares\ErrorHandlingMiddleware;
use App\Http\Middlewares\HtmxMiddleware;
use App\Http\Middlewares\HttpCacheMiddleware;
use App\Http\Middlewares\IdempotencyMiddleware;
use App\Http\Middlewares\LocaleMiddleware;
use App\Http\Middlewares\MaintenanceMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;
use App\Http\Middlewares\RememberLoginMiddleware;
use App\Http\Middlewares\RequestIdMiddleware;
use App\Http\Middlewares\RouteAliasMiddleware;
use App\Http\Middlewares\SecurityHeadersMiddleware;
use App\Http\Middlewares\SecuritySessionMiddleware;
use App\Http\Middlewares\SeoContextMiddleware;
use App\Http\Middlewares\TenantContextMiddleware;
use App\Http\Middlewares\TracingMiddleware;
use Psr\Http\Server\MiddlewareInterface;
use Psr\SimpleCache\CacheInterface;

final class PipelineFactory
{
    private Container $container;

    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
    }

    public function create(?array $middlewareClasses = null): Pipeline
    {
        $pipeline = new Pipeline();
        $classes = $middlewareClasses ?? (array)Config::get('middleware.global', $this->defaultMiddlewareStack());

        $hasExplicitSession = in_array(SecuritySessionMiddleware::class, $classes, true);
        foreach ($classes as $class) {
            if (!$hasExplicitSession && $class === SecurityHeadersMiddleware::class) {
                if ($this->container->has(LoginSecurityInterface::class)) {
                    $pipeline->pipe(new SecuritySessionMiddleware($this->container->get(LoginSecurityInterface::class)));
                }
                if ($this->container->has(RememberLoginMiddleware::class)) {
                    $pipeline->pipe($this->container->get(RememberLoginMiddleware::class));
                }
            }

            $resolved = $this->resolveMiddleware($class);
            if ($resolved instanceof MiddlewareInterface) {
                $pipeline->pipe($resolved);
            }
        }

        return $pipeline;
    }

    private function resolveMiddleware(string $class): ?MiddlewareInterface
    {
        if ($this->container->has($class)) {
            $instance = $this->container->get($class);
            if ($instance instanceof MiddlewareInterface) {
                return $instance;
            }
        }

        $instance = match ($class) {
            ErrorHandlingMiddleware::class => new ErrorHandlingMiddleware($this->container),
            CorsMiddleware::class => new CorsMiddleware(),
            DebugToolbarMiddleware::class => new DebugToolbarMiddleware(),
            RequestIdMiddleware::class => new RequestIdMiddleware(),
            TracingMiddleware::class => new TracingMiddleware(),
            TenantContextMiddleware::class => new TenantContextMiddleware(),
            LocaleMiddleware::class => new LocaleMiddleware(),
            RouteAliasMiddleware::class => new RouteAliasMiddleware(),
            HttpCacheMiddleware::class => new HttpCacheMiddleware(),
            HtmxMiddleware::class => new HtmxMiddleware(),
            SecurityHeadersMiddleware::class => new SecurityHeadersMiddleware(),
            SecuritySessionMiddleware::class => $this->container->has(LoginSecurityInterface::class)
                ? new SecuritySessionMiddleware($this->container->get(LoginSecurityInterface::class))
                : ($this->container->has(SecuritySessionMiddleware::class) ? $this->container->get(SecuritySessionMiddleware::class) : null),
            RememberLoginMiddleware::class => $this->container->has(RememberLoginMiddleware::class)
                ? $this->container->get(RememberLoginMiddleware::class)
                : null,
            DemoModeMiddleware::class => new DemoModeMiddleware(),
            MaintenanceMiddleware::class => new MaintenanceMiddleware(),
            CsrfMiddleware::class => new CsrfMiddleware(),
            SeoContextMiddleware::class => new SeoContextMiddleware($this->container->has(\App\Seo\SeoContextFactory::class) ? $this->container->get(\App\Seo\SeoContextFactory::class) : null),
            RateLimiterMiddleware::class => new RateLimiterMiddleware(
                $this->container->has(\App\Cache\Cache::class) ? $this->container->get(\App\Cache\Cache::class) : null,
                (int)Config::get('security.rate_limit.max_attempts', 60),
                (int)Config::get('security.rate_limit.decay_seconds', 60),
                'global'
            ),
            IdempotencyMiddleware::class => $this->createIdempotencyMiddleware(),
            default => class_exists($class) ? new $class() : null,
        };

        return $instance instanceof MiddlewareInterface ? $instance : null;
    }

    private function createIdempotencyMiddleware(): IdempotencyMiddleware
    {
        $cache = $this->container->has(CacheInterface::class)
            ? $this->container->get(CacheInterface::class)
            : new \App\Cache\Cache();

        $this->container->instance(CacheInterface::class, $cache);
        return new IdempotencyMiddleware($cache);
    }

    private function defaultMiddlewareStack(): array
    {
        return [
            ErrorHandlingMiddleware::class,
            CorsMiddleware::class,
            DebugToolbarMiddleware::class,
            RequestIdMiddleware::class,
            TracingMiddleware::class,
            TenantContextMiddleware::class,
            LocaleMiddleware::class,
            RouteAliasMiddleware::class,
            HttpCacheMiddleware::class,
            HtmxMiddleware::class,
            SecurityHeadersMiddleware::class,
            SecuritySessionMiddleware::class,
            RememberLoginMiddleware::class,
            DemoModeMiddleware::class,
            MaintenanceMiddleware::class,
            CsrfMiddleware::class,
            SeoContextMiddleware::class,
            RateLimiterMiddleware::class,
            IdempotencyMiddleware::class,
        ];
    }
}
