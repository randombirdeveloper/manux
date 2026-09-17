<?php

declare(strict_types=1);

namespace App\Seo;

final class SitemapEntry
{
    public function __construct(
        public readonly string $loc,
        public readonly ?string $lastmod = null,
        public readonly ?string $changefreq = null,
        public readonly ?float $priority = null,
    ) {
    }
}
