<?php

declare(strict_types=1);

namespace App\Seo\Contracts;

interface SitemapEntryProviderInterface
{
    public function entries(int $tenantId, int $offset, int $limit): iterable;

    public function count(int $tenantId): int;
}
