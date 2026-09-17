<?php

declare(strict_types=1);

namespace App\Seo\Contracts;

use App\Seo\SeoPageContext;

interface IndexabilityPolicyInterface
{
    public function isIndexable(SeoPageContext $context): bool;

    public function isSitemapEligible(SeoPageContext $context): bool;
}
