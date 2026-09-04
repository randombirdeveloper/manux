<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface TransactionPortInterface
{
    public function transactional(callable $operation): mixed;
}
