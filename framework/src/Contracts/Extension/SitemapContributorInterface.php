<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface SitemapContributorInterface
{
    public function sitemaps(): iterable;
}
