<?php

declare(strict_types=1);

namespace App\Shared\Application\Transaction;

interface TransactionManagerInterface
{
    public function run(callable $operation): mixed;
    public function transactional(callable $operation): mixed;
}
