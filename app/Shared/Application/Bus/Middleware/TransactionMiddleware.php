<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus\Middleware;

use App\Shared\Application\Bus\CommandInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class TransactionMiddleware implements MiddlewareInterface
{
    public function __construct(private TransactionManagerInterface $transactionManager)
    {
    }

    public function handle(object $command, callable $next): mixed
    {
        return $this->transactionManager->run(fn (): mixed => $next($command));
    }
}
