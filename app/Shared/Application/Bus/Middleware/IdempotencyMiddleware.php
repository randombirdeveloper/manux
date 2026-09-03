<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Middleware;

use App\Shared\Application\Bus\CommandInterface;

final class IdempotencyMiddleware implements MiddlewareInterface
{
    private array $executedKeys = [];

    public function handle(object $command, callable $next): mixed
    {
        if (property_exists($command, 'idempotencyKey') && is_string($command->idempotencyKey) && $command->idempotencyKey !== '') {
            $key = $command->idempotencyKey;
            if (isset($this->executedKeys[$key])) {
                return $this->executedKeys[$key];
            }

            $result = $next($command);
            $this->executedKeys[$key] = $result;
            return $result;
        }

        return $next($command);
    }
}
