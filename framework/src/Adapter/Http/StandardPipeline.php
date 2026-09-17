<?php

declare(strict_types=1);

namespace Framework\Adapter\Http;

use Framework\Contracts\PipelineInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class StandardPipeline implements PipelineInterface
{
    private array $middlewares = [];
    private ?RequestHandlerInterface $fallbackHandler = null;

    public function pipe(MiddlewareInterface $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    public function setFallbackHandler(RequestHandlerInterface $handler): self
    {
        $this->fallbackHandler = $handler;
        return $this;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->createNextHandler(0)->handle($request);
    }

    private function createNextHandler(int $index): RequestHandlerInterface
    {
        if ($index >= count($this->middlewares)) {
            if ($this->fallbackHandler !== null) {
                return $this->fallbackHandler;
            }
            throw new \RuntimeException('No fallback handler configured for pipeline.');
        }

        $middleware = $this->middlewares[$index];
        $next = $this->createNextHandler($index + 1);

        return new class($middleware, $next) implements RequestHandlerInterface {
            private MiddlewareInterface $middleware;
            private RequestHandlerInterface $next;

            public function __construct(MiddlewareInterface $middleware, RequestHandlerInterface $next)
            {
                $this->middleware = $middleware;
                $this->next = $next;
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->middleware->process($request, $this->next);
            }
        };
    }
}
