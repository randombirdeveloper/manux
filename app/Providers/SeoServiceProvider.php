<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Config;
use App\Core\ServiceProvider;
use App\Seo\CanonicalUrlBuilder;
use App\Seo\Contracts\IndexabilityPolicyInterface;
use App\Seo\Contracts\SeoMetadataResolverInterface;
use App\Seo\HreflangBuilder;
use App\Seo\IndexabilityPolicy;
use App\Seo\SeoMetadataRenderer;
use App\Seo\SeoMetadataResolver;
use App\Seo\SitemapBuilder;
use App\Seo\SitemapPublisher;

class SeoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(IndexabilityPolicyInterface::class, IndexabilityPolicy::class);

        $this->container->singleton(CanonicalUrlBuilder::class, function () {
            $defaultLocale = (string)Config::get('app.locale', 'tr');
            $supportedLocales = supported_locales();
            return new CanonicalUrlBuilder($defaultLocale, $supportedLocales);
        });

        $this->container->singleton(HreflangBuilder::class, function () {
            $canonical = $this->container->get(CanonicalUrlBuilder::class);
            $defaultLocale = (string)Config::get('app.locale', 'tr');
            $supportedLocales = supported_locales();
            return new HreflangBuilder($canonical, $defaultLocale, $supportedLocales);
        });

        $this->container->singleton(SeoMetadataResolverInterface::class, function () {
            $policy = $this->container->get(IndexabilityPolicyInterface::class);
            $canonical = $this->container->get(CanonicalUrlBuilder::class);
            $hreflang = $this->container->get(HreflangBuilder::class);
            $defaultLocale = (string)Config::get('app.locale', 'tr');
            $supportedLocales = supported_locales();
            $resolver = new SeoMetadataResolver($policy, $canonical, $hreflang, $defaultLocale, $supportedLocales);
            $resolver->addContributor(new \App\Seo\Contributors\SiteSeoContributor());
            $resolver->addContributor(new \App\Seo\Contributors\ThreadSeoContributor());
            $resolver->addContributor(new \App\Seo\Contributors\FaqPageSeoContributor());
            return $resolver;
        });

        $this->container->singleton(SeoMetadataRenderer::class, SeoMetadataRenderer::class);
        $this->container->singleton(SitemapBuilder::class, SitemapBuilder::class);
        $this->container->singleton(SitemapPublisher::class, SitemapPublisher::class);

        $this->container->singleton(\App\Seo\SeoContextFactory::class, function () {
            $resolver = $this->container->get(SeoMetadataResolverInterface::class);
            $defaultLocale = (string)Config::get('app.locale', 'tr');
            $baseUrl = (string)Config::get('app.url', 'http://localhost:8080');
            return new \App\Seo\SeoContextFactory($resolver, $defaultLocale, $baseUrl);
        });
    }
}
