<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Config;
use App\Core\Container;
use App\Core\ServiceProvider;
use App\Seo\CanonicalUrlBuilder;
use App\Seo\Contracts\IndexabilityPolicyInterface;
use App\Seo\Contracts\SeoMetadataContributorInterface;
use App\Seo\Contracts\SeoMetadataResolverInterface;
use App\Seo\HreflangBuilder;
use App\Seo\IndexabilityPolicy;
use App\Seo\SeoContextFactory;
use App\Seo\SeoMetadataRenderer;
use App\Seo\SeoMetadataResolver;
use App\Seo\SitemapBuilder;
use App\Seo\SitemapPublisher;
use Framework\Contracts\Extension\CompiledRuntimeSnapshot;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\SeoContribution;
use Framework\Contracts\Extension\SeoContributorInterface;
use Framework\Engine\ContributionAggregator;

class SeoServiceProvider extends ServiceProvider
{
    public function register(?RegistrationContext $context = null): void
    {
        if ($context instanceof Container) {
            $this->container = $context;
        }
        $this->container->singleton(IndexabilityPolicyInterface::class, IndexabilityPolicy::class);

        $this->container->singleton(CanonicalUrlBuilder::class, function () {
            $defaultLocale = (string)Config::get('app.locale', 'tr');
            $supportedLocales = function_exists('supported_locales') ? supported_locales() : ['tr', 'en', 'de'];
            return new CanonicalUrlBuilder($defaultLocale, $supportedLocales);
        });

        $this->container->singleton(HreflangBuilder::class, function () {
            $canonical = $this->container->get(CanonicalUrlBuilder::class);
            $defaultLocale = (string)Config::get('app.locale', 'tr');
            $supportedLocales = function_exists('supported_locales') ? supported_locales() : ['tr', 'en', 'de'];
            return new HreflangBuilder($canonical, $defaultLocale, $supportedLocales);
        });

        $this->container->singleton(SeoMetadataResolverInterface::class, function () {
            $policy = $this->container->get(IndexabilityPolicyInterface::class);
            $canonical = $this->container->get(CanonicalUrlBuilder::class);
            $hreflang = $this->container->get(HreflangBuilder::class);
            $defaultLocale = (string)Config::get('app.locale', 'tr');
            $supportedLocales = function_exists('supported_locales') ? supported_locales() : ['tr', 'en', 'de'];
            $resolver = new SeoMetadataResolver($policy, $canonical, $hreflang, $defaultLocale, $supportedLocales);

            $seoEntries = [];
            if ($this->container->has(CompiledRuntimeSnapshot::class)) {
                $snapshot = $this->container->get(CompiledRuntimeSnapshot::class);
                if ($snapshot instanceof CompiledRuntimeSnapshot) {
                    $seoEntries = $snapshot->getSeo();
                }
            } elseif ($this->container->has(ContributionAggregator::class)) {
                $aggregator = $this->container->get(ContributionAggregator::class);
                if ($aggregator instanceof ContributionAggregator) {
                    $seoEntries = $aggregator->getSeo();
                }
            }

            $hasSiteContributor = false;
            $hasThreadContributor = false;

            foreach ($seoEntries as $ownerContributions) {
                if (is_array($ownerContributions)) {
                    foreach ($ownerContributions as $item) {
                        if ($item instanceof SeoContribution) {
                            $provider = $item->getStructuredDataProvider();
                            if ($provider !== null && class_exists($provider)) {
                                $instance = new $provider();
                                if ($instance instanceof SeoMetadataContributorInterface) {
                                    if ($instance instanceof \App\Seo\Contributors\SiteSeoContributor) {
                                        $hasSiteContributor = true;
                                    }
                                    if ($instance instanceof \App\Seo\Contributors\ThreadSeoContributor) {
                                        $hasThreadContributor = true;
                                    }
                                    $resolver->addContributor($instance);
                                }
                            }
                        } elseif ($item instanceof SeoMetadataContributorInterface) {
                            if ($item instanceof \App\Seo\Contributors\SiteSeoContributor) {
                                $hasSiteContributor = true;
                            }
                            if ($item instanceof \App\Seo\Contributors\ThreadSeoContributor) {
                                $hasThreadContributor = true;
                            }
                            $resolver->addContributor($item);
                        }
                    }
                } elseif ($ownerContributions instanceof SeoMetadataContributorInterface) {
                    if ($ownerContributions instanceof \App\Seo\Contributors\SiteSeoContributor) {
                        $hasSiteContributor = true;
                    }
                    if ($ownerContributions instanceof \App\Seo\Contributors\ThreadSeoContributor) {
                        $hasThreadContributor = true;
                    }
                    $resolver->addContributor($ownerContributions);
                }
            }

            if (!$hasSiteContributor) {
                $resolver->addContributor(new \App\Seo\Contributors\SiteSeoContributor());
            }
            if (!$hasThreadContributor) {
                $resolver->addContributor(new \App\Seo\Contributors\ThreadSeoContributor());
            }

            return $resolver;
        });

        $this->container->singleton(SeoMetadataRenderer::class, SeoMetadataRenderer::class);
        $this->container->singleton(SitemapBuilder::class, SitemapBuilder::class);
        $this->container->singleton(SitemapPublisher::class, SitemapPublisher::class);

        $this->container->singleton(SeoContextFactory::class, function () {
            $resolver = $this->container->get(SeoMetadataResolverInterface::class);
            $defaultLocale = (string)Config::get('app.locale', 'tr');
            $baseUrl = (string)Config::get('app.url', 'http://localhost:8080');
            return new SeoContextFactory($resolver, $defaultLocale, $baseUrl);
        });
    }
}
