<?php

declare(strict_types=1);

namespace App\Seo\Contributors;

use App\Core\Config;
use App\Seo\Contracts\SeoMetadataContributorInterface;
use App\Seo\SeoMetadata;
use App\Seo\SeoPageContext;
use App\Seo\StructuredDataBuilder;

final class SiteSeoContributor implements SeoMetadataContributorInterface
{
    private StructuredDataBuilder $structuredDataBuilder;

    public function __construct(?StructuredDataBuilder $structuredDataBuilder = null)
    {
        $this->structuredDataBuilder = $structuredDataBuilder ?? new StructuredDataBuilder();
    }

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

        if ($context->routeName === 'forum.index' && $metadata->structuredData === null) {
            $searchUrl = route('search.results') . '?q={search_term_string}';
            $metadata->structuredData = $this->structuredDataBuilder->buildWebSite($siteName, $context->baseUrl, $searchUrl);
        }
    }
}
