<?php

declare(strict_types=1);

namespace App\Seo\Contracts;

use App\Seo\SeoMetadata;
use App\Seo\SeoPageContext;

interface SeoMetadataContributorInterface
{
    public function contribute(SeoPageContext $context, SeoMetadata $metadata): void;

    public function priority(): int;
}
