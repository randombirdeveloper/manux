<?php

declare(strict_types=1);

namespace Framework\Contracts;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

interface PipelineInterface extends RequestHandlerInterface
{
    public function pipe(MiddlewareInterface $middleware): self;

    public function setFallbackHandler(RequestHandlerInterface $handler): self;

    public function handle(ServerRequestInterface $request): ResponseInterface;
}
