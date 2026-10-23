<?php

declare(strict_types=1);

namespace App\Seo;

use App\Seo\Contracts\IndexabilityPolicyInterface;
use App\Seo\Contracts\SeoMetadataContributorInterface;
use App\Seo\Contracts\SeoMetadataResolverInterface;

final class SeoMetadataResolver implements SeoMetadataResolverInterface
{
    private IndexabilityPolicyInterface $indexabilityPolicy;
    private CanonicalUrlBuilder $canonicalBuilder;
    private HreflangBuilder $hreflangBuilder;

    private array $contributors = [];

    private string $defaultLocale;
    private array $supportedLocales;

    public function __construct(
        IndexabilityPolicyInterface $indexabilityPolicy,
        CanonicalUrlBuilder $canonicalBuilder,
        HreflangBuilder $hreflangBuilder,
        string $defaultLocale = 'tr',
        array $supportedLocales = []
    ) {
        $this->indexabilityPolicy = $indexabilityPolicy;
        $this->canonicalBuilder = $canonicalBuilder;
        $this->hreflangBuilder = $hreflangBuilder;
        $this->defaultLocale = $defaultLocale;
        $this->supportedLocales = !empty($supportedLocales) ? $supportedLocales : supported_locales();
    }

    public function addContributor(SeoMetadataContributorInterface $contributor): void
    {
        $this->contributors[] = $contributor;
        usort($this->contributors, static function (SeoMetadataContributorInterface $a, SeoMetadataContributorInterface $b): int {
            return $a->priority() <=> $b->priority();
        });
    }

    public function resolve(SeoPageContext $context): SeoMetadata
    {
        $metadata = new SeoMetadata();
        $metadata->locale = $context->locale;
        $metadata->pageNumber = $context->page;

        foreach ($this->contributors as $contributor) {
            $contributor->contribute($context, $metadata);
        }

        if (!$metadata->hasCanonical()) {
            $metadata->canonicalUrl = $this->canonicalBuilder->build($context);
        }

        if ($context->isPaginated() && $metadata->prevPageUrl === null) {
            $prevPage = max(1, ($context->page ?? 2) - 1);
            $prevQuery = $context->queryParams;
            $prevQuery['page'] = (string)$prevPage;
            $prevContext = new SeoPageContext(
                $context->tenantId,
                $context->routeName,
                $context->locale,
                $prevPage,
                $prevQuery,
                $context->visibility,
                $context->contentType,
                $context->entity,
                $context->revision,
                $context->baseUrl,
                $context->requestPath
            );
            $metadata->prevPageUrl = $this->canonicalBuilder->build($prevContext);
        }

        if (empty($metadata->hreflangLinks)) {
            $metadata->hreflangLinks = $this->hreflangBuilder->build($context);
            $metadata->xDefaultUrl = $this->hreflangBuilder->xDefaultUrl($context);
        }

        if (!$this->indexabilityPolicy->isIndexable($context)) {
            $metadata->robots = 'noindex,follow';
        }

        if ($metadata->ogType === null) {
            $metadata->ogType = $this->resolveOgType($context);
        }

        $this->applyPageSuffix($context, $metadata);

        return $metadata;
    }

    private function resolveOgType(SeoPageContext $context): string
    {
        return match ($context->contentType) {
            'thread' => 'article',
            'profile' => 'profile',
            default => 'website',
        };
    }

    private function applyPageSuffix(SeoPageContext $context, SeoMetadata $metadata): void
    {
        if (!$context->isPaginated() || !$metadata->hasTitle()) {
            return;
        }

        $pageLabel = $this->resolvePageLabel($context->locale);
        $metadata->title .= ' - ' . $pageLabel . ' ' . $context->page;
    }

    private function resolvePageLabel(string $locale): string
    {
        if (function_exists('__')) {
            $translated = __('seo.page_label');
            if ($translated !== 'seo.page_label') {
                return $translated;
            }
        }

        return match ($locale) {
            'tr' => 'Sayfa',
            'de' => 'Seite',
            default => 'Page',
        };
    }

    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    public function getSupportedLocales(): array
    {
        return $this->supportedLocales;
    }
}
