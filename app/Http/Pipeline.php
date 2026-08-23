<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class Pipeline implements RequestHandlerInterface
{
    /** @var MiddlewareInterface[] */
    private array $middlewares = [];
    private ?RequestHandlerInterface $fallbackHandler = null;
    private int $index = 0;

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
        return $this->handleAt($request, 0);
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
        
        $next = new class($this, $index + 1) implements RequestHandlerInterface {
            public function __construct(private Pipeline $pipeline, private int $nextIndex) {}
            public function handle(ServerRequestInterface $req): ResponseInterface {
                return $this->pipeline->handleAt($req, $this->nextIndex);
            }
        };

        return $middleware->process($request, $next);
    }

}
