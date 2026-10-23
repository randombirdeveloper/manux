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

        if ($metadata->description === null || $metadata->description === '') {
            $description = trim((string)Config::get('seo.default_description', ''));
            if ($description === '' && function_exists('__')) {
                $translated = trim((string)__('theme.home.featured_community_desc'));
                if ($translated !== '' && $translated !== 'theme.home.featured_community_desc') {
                    $description = $translated;
                }
            }
            if ($description === '') {
                $description = $siteName . ' - Topluluk tartışmaları, rehberler, teknoloji ve güncel konular.';
            }
            $metadata->description = $description;
        }

        if (($context->routeName === 'forum.index' || $context->routeName === 'home' || $context->requestPath === '/') && $metadata->structuredData === null) {
            $searchUrl = (function_exists('route') ? route('search.results') : ($context->baseUrl . '/search')) . '?q={search_term_string}';
            $metadata->structuredData = $this->structuredDataBuilder->buildWebSite($siteName, $context->baseUrl, $searchUrl);
        }
    }
}
