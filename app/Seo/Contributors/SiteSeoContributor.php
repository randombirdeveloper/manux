<?php

declare(strict_types=1);

namespace App\Seo\Contributors;

use App\Core\Config;
use App\Seo\Contracts\SeoMetadataContributorInterface;
use App\Seo\SeoMetadata;
use App\Seo\SeoPageContext;

final class SiteSeoContributor implements SeoMetadataContributorInterface
{
    public function priority(): int
    {
        return 10;
    }

    public function contribute(SeoPageContext $context, SeoMetadata $metadata): void
    {
        $siteName = (string)Config::get('app.name', 'Manux Forum');

        if ($metadata->ogSiteName === null) {
            $metadata->ogSiteName = $siteName;
        }

        if ($metadata->title === null) {
            $metadata->title = $siteName;
        }

        if ($metadata->description === null) {
            $description = (string)Config::get('seo.default_description', '');
            if ($description !== '') {
                $metadata->description = $description;
            }
        }
    }
}
