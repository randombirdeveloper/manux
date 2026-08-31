<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface SearchEngineInterface
{
    public function isEnabled(): bool;

    public function isHealthy(): bool;

    public function bulkIndex(string $indexName, array $documents): bool;

    public function search(string $indexName, string $query, int $limit = 20): array;

    public function delete(string $indexName, string $id): bool;

    public function deleteAll(string $indexName): bool;
}
