<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface SearchFallbackInterface
{
    public function search(string $indexName, string $query, int $limit): array;
}
