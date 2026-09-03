<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface SearchQueryRecorderInterface
{
    public function record(string $indexName, string $query, int $resultCount): void;
}
