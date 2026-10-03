<?php

declare(strict_types=1);

namespace App\Seo;

final class CanonicalUrlBuilder
{
    private const TRACKING_PARAMS = [
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'ref',
        'fbclid',
        'gclid',
        'mc_cid',
        'mc_eid',
    ];

    private const PRESERVED_PARAMS = [
        'page',
    ];

    private string $defaultLocale;
    private array $supportedLocales;

    public function __construct(string $defaultLocale = 'tr', array $supportedLocales = [])
    {
        $this->defaultLocale = $defaultLocale;
        $this->supportedLocales = !empty($supportedLocales) ? $supportedLocales : supported_locales();
    }

    public function build(SeoPageContext $context): string
    {
        $baseUrl = rtrim($context->baseUrl, '/');
        $path = $this->buildLocalizedPath($context);
        $query = $this->buildCanonicalQuery($context);

        $url = $baseUrl . $path;
        if ($query !== '') {
            $url .= '?' . $query;
        }

        return $url;
    }

    public function buildForLocale(SeoPageContext $context, string $locale): string
    {
        $baseUrl = rtrim($context->baseUrl, '/');
        $path = $this->buildPathForLocale($context, $locale);
        $query = $this->buildCanonicalQuery($context);

        $url = $baseUrl . $path;
        if ($query !== '') {
            $url .= '?' . $query;
        }

        return $url;
    }

    private function buildLocalizedPath(SeoPageContext $context): string
    {
        return $this->buildPathForLocale($context, $context->locale);
    }

    private function buildPathForLocale(SeoPageContext $context, string $locale): string
    {
        $rawPath = parse_url($context->requestPath, PHP_URL_PATH);
        $cleanPath = is_string($rawPath) && $rawPath !== '' ? $rawPath : $context->requestPath;
        $path = $this->stripLocalePrefix($cleanPath);

        if ($locale !== $this->defaultLocale) {
            $path = '/' . $locale . $path;
        }

        return $path ?: '/';
    }

    private function stripLocalePrefix(string $path): string
    {
        foreach ($this->supportedLocales as $locale) {
            $prefix = '/' . $locale;
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return substr($path, strlen($prefix)) ?: '/';
            }
        }
        return $path;
    }

    private function buildCanonicalQuery(SeoPageContext $context): string
    {
        $filtered = [];

        foreach ($context->queryParams as $key => $value) {
            if (in_array($key, self::TRACKING_PARAMS, true)) {
                continue;
            }

            if ($key === 'lang' || $key === 'locale') {
                continue;
            }

            if ($key === 'page' && ((int)$value) <= 1) {
                continue;
            }

            if (in_array($key, self::PRESERVED_PARAMS, true)) {
                $filtered[$key] = $value;
            }
        }

        ksort($filtered);
        return http_build_query($filtered);
    }
}
