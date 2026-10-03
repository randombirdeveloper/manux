<?php

declare(strict_types=1);

namespace App\Seo;

use App\Tenancy\TenantContext;

final class SeoContextFactory
{
    private SeoMetadataResolver $resolver;
    private string $defaultLocale;
    private string $baseUrl;

    public function __construct(
        ?SeoMetadataResolver $resolver = null,
        string $defaultLocale = 'tr',
        string $baseUrl = ''
    ) {
        $this->defaultLocale = $defaultLocale;
        $this->baseUrl = $baseUrl !== '' ? $baseUrl : (string)config('app.url', 'http://localhost:8080');

        if ($resolver !== null) {
            $this->resolver = $resolver;
        } else {
            $indexPolicy = new IndexabilityPolicy();
            $canonicalBuilder = new CanonicalUrlBuilder($this->defaultLocale);
            $hreflangBuilder = new HreflangBuilder($canonicalBuilder, $this->defaultLocale);
            $this->resolver = new SeoMetadataResolver(
                $indexPolicy,
                $canonicalBuilder,
                $hreflangBuilder,
                $this->defaultLocale
            );
            $this->resolver->addContributor(new Contributors\SiteSeoContributor());
            $this->resolver->addContributor(new Contributors\ThreadSeoContributor());
        }
    }

    public function createContext(
        string $routeName,
        mixed $entity = null,
        array $queryParams = [],
        ?int $page = 1,
        ?string $locale = null,
        ?int $tenantId = null,
        ?string $contentType = null,
        ?string $visibility = 'public',
        ?string $requestPath = null
    ): SeoPageContext {
        $currentLocale = $locale ?? (function_exists('app_locale') ? app_locale() : $this->defaultLocale);
        $tenantIdStr = TenantContext::getTenantId();
        $activeTenant = $tenantId ?? ($tenantIdStr === 'default' ? 1 : (is_numeric($tenantIdStr) ? (int)$tenantIdStr : 1));
        $path = $requestPath ?? ($routeName === 'forum.index' ? '/' : '/' . str_replace('.', '/', $routeName));

        return new SeoPageContext(
            $activeTenant,
            $routeName,
            $currentLocale,
            $page,
            $queryParams,
            $visibility ?? 'public',
            $contentType,
            $entity,
            null,
            $this->baseUrl,
            $path
        );
    }

    public function createAndResolve(
        string $routeName,
        mixed $entity = null,
        array $queryParams = [],
        ?int $page = 1,
        ?string $locale = null,
        ?int $tenantId = null,
        ?string $contentType = null,
        ?string $visibility = 'public',
        ?string $requestPath = null
    ): SeoMetadata {
        $context = $this->createContext(
            $routeName,
            $entity,
            $queryParams,
            $page,
            $locale,
            $tenantId,
            $contentType,
            $visibility,
            $requestPath
        );

        return $this->resolver->resolve($context);
    }
}
