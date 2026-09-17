<?php

declare(strict_types=1);

namespace Framework\Contracts;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

interface ErrorHandlerInterface
{
    public function handle(Throwable $e, ?ServerRequestInterface $request = null): ResponseInterface;
}
