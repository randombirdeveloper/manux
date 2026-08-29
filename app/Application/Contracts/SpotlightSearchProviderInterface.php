<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface SpotlightSearchProviderInterface
{
    public function search(string $query): array;
}
