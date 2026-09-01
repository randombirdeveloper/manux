<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface InstantSearchProviderInterface
{
    public function search(string $query): array;
}
