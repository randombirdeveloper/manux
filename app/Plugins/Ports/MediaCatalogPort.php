<?php

declare(strict_types=1);

namespace App\Plugins\Ports;

interface MediaCatalogPort
{
    public function findById(int $mediaId): ?array;

    public function search(string $query, ?string $type = null, int $limit = 20): array;

    public function getSeriesSummary(int $mediaId): ?array;
}
