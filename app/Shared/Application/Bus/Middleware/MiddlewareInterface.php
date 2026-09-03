<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Middleware;

use App\Shared\Application\Bus\CommandInterface;

interface MiddlewareInterface
{
    public function handle(object $command, callable $next): mixed;
}
