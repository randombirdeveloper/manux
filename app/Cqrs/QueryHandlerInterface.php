<?php

declare(strict_types=1);

namespace App\Cqrs;

interface QueryHandlerInterface
{
    public function handle(object $query): mixed;
}

