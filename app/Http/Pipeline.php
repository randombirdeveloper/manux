<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class Pipeline implements RequestHandlerInterface
{
    private array $middlewares = [];
    private ?RequestHandlerInterface $fallbackHandler = null;
    private ?\Closure $compiledChain = null;
    private static bool $profilingEnabled = false;
    private static array $profiledTimings = [];

    public static function enableProfiling(bool $enable = true): void
    {
        self::$profilingEnabled = $enable;
    }

    public static function isProfilingEnabled(): bool
    {
        return self::$profilingEnabled;
    }

    public static function getProfiledTimings(): array
    {
        return self::$profiledTimings;
    }

    public static function resetProfiledTimings(): void
    {
        self::$profiledTimings = [];
    }

    public function pipe(MiddlewareInterface $middleware): self
    {
        $className = $middleware instanceof LazyMiddleware ? $middleware->getServiceId() : $middleware::class;
        if (str_starts_with($className, 'App\\Plugins\\') || str_starts_with($className, 'Plugins\\')) {
            $middleware = MiddlewareIsolationGuard::wrapIfIsolatable($middleware, null, $className);
        }
        $this->middlewares[] = $middleware;
        $this->compiledChain = null;
        return $this;
    }

    public function pipeIsolated(MiddlewareInterface $middleware, string $ownerId = 'plugin'): self
    {
        $this->middlewares[] = new MiddlewareIsolationGuard($middleware, $ownerId);
        $this->compiledChain = null;
        return $this;
    }

    public function when(bool $condition, MiddlewareInterface $middleware): self
    {
        if ($condition) {
            $this->pipe($middleware);
        }
        return $this;
    }

    public function setFallbackHandler(RequestHandlerInterface $handler): self
    {
        $this->fallbackHandler = $handler;
        $this->compiledChain = null;
        return $this;
    }

    public function compile(): \Closure
    {
        if ($this->compiledChain !== null) {
            return $this->compiledChain;
        }

        $fallback = $this->fallbackHandler;
        $initial = static function (ServerRequestInterface $req) use ($fallback): ResponseInterface {
            if ($fallback !== null) {
                return $fallback->handle($req);
            }
            return new Psr7Response(404, ['Content-Type' => 'text/html'], __('messages.error.not_found'));
        };

        $runner = $initial;
        $count = count($this->middlewares);
        for ($i = $count - 1; $i >= 0; $i--) {
            $middleware = $this->middlewares[$i];
            $nextRunner = $runner;

            $runner = static function (ServerRequestInterface $req) use ($middleware, $nextRunner): ResponseInterface {
                $handler = new class ($nextRunner) implements RequestHandlerInterface {
                    public function __construct(private \Closure $next)
                    {
                    }
                    public function handle(ServerRequestInterface $request): ResponseInterface
                    {
                        return ($this->next)($request);
                    }
                };

                if (Pipeline::isProfilingEnabled()) {
                    $start = microtime(true);
                    $response = $middleware->process($req, $handler);
                    $duration = (microtime(true) - $start) * 1000.0;
                    Pipeline::recordTiming($middleware::class, $duration);
                    return $response;
                }

                return $middleware->process($req, $handler);
            };
        }

        $this->compiledChain = $runner;
        return $runner;
    }

    public static function recordTiming(string $middlewareClass, float $durationMs): void
    {
        self::$profiledTimings[] = [
            'middleware' => $middlewareClass,
            'duration_ms' => round($durationMs, 2),
        ];
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $compiled = $this->compile();
        return $compiled($request);
    }

    public function handleAt(ServerRequestInterface $request, int $index): ResponseInterface
    {
        if (!isset($this->middlewares[$index])) {
            if ($this->fallbackHandler !== null) {
                return $this->fallbackHandler->handle($request);
            }
            return new Psr7Response(404, ['Content-Type' => 'text/html'], __('messages.error.not_found'));
        }

        $middleware = $this->middlewares[$index];

        $next = new class ($this, $index + 1) implements RequestHandlerInterface {
            public function __construct(private Pipeline $pipeline, private int $nextIndex)
            {
            }
            public function handle(ServerRequestInterface $req): ResponseInterface
            {
                return $this->pipeline->handleAt($req, $this->nextIndex);
            }
        };

        if (self::$profilingEnabled) {
            $start = microtime(true);
            $response = $middleware->process($request, $next);
            $duration = (microtime(true) - $start) * 1000.0;
            self::recordTiming($middleware::class, $duration);
            return $response;
        }

        return $middleware->process($request, $next);
    }
}
