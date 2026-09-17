<?php

declare(strict_types=1);

namespace App\Seo\Contracts;

use App\Seo\SeoMetadata;
use App\Seo\SeoPageContext;

interface SeoMetadataResolverInterface
{
    public function resolve(SeoPageContext $context): SeoMetadata;
}
