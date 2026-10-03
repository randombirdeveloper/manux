<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface UrlRedirectRepositoryInterface
{
    public function findBySourcePath(string $tenantId, string $sourcePath): ?array;

    public function incrementHits(int $id): void;
}
