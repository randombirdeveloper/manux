<?php

declare(strict_types=1);

namespace App\Seo;

final class HreflangBuilder
{
    private CanonicalUrlBuilder $canonicalBuilder;
    private string $defaultLocale;
    private array $supportedLocales;

    public function __construct(
        CanonicalUrlBuilder $canonicalBuilder,
        string $defaultLocale = 'tr',
        array $supportedLocales = []
    ) {
        $this->canonicalBuilder = $canonicalBuilder;
        $this->defaultLocale = $defaultLocale;
        $this->supportedLocales = !empty($supportedLocales) ? $supportedLocales : supported_locales();
    }

    public function build(SeoPageContext $context): array
    {
        $links = [];

        foreach ($this->supportedLocales as $locale) {
            $links[$locale] = $this->canonicalBuilder->buildForLocale($context, $locale);
        }

        return $links;
    }

    public function xDefaultUrl(SeoPageContext $context): string
    {
        return $this->canonicalBuilder->buildForLocale($context, $this->defaultLocale);
    }

    public function renderHtml(SeoPageContext $context): string
    {
        $links = $this->build($context);
        $xDefault = $this->xDefaultUrl($context);

        $html = '';
        foreach ($links as $locale => $url) {
            $safeLocale = sanitize($locale);
            $safeUrl = sanitize($url);
            $html .= '<link rel="alternate" hreflang="' . $safeLocale . '" href="' . $safeUrl . '">' . "\n";
        }

        $safeXDefault = sanitize($xDefault);
        $html .= '<link rel="alternate" hreflang="x-default" href="' . $safeXDefault . '">' . "\n";

        return $html;
    }
}
