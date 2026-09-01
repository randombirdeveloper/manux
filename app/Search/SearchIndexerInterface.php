<?php

declare(strict_types=1);

namespace App\Search;

interface SearchIndexerInterface
{
    public function index(string $indexName, array $documents): bool;
    public function search(string $indexName, string $query, int $limit = 20): array;
    public function isHealthy(): bool;
}
