<?php

declare(strict_types=1);

namespace App\Seo;

final class SeoMetadataRenderer
{
    public function render(SeoMetadata $metadata): string
    {
        $html = '';

        $html .= $this->renderTitle($metadata);
        $html .= $this->renderDescription($metadata);
        $html .= $this->renderCanonical($metadata);
        $html .= $this->renderRobots($metadata);
        $html .= $this->renderKeywords($metadata);
        $html .= $this->renderOpenGraph($metadata);
        $html .= $this->renderTwitter($metadata);
        $html .= $this->renderHreflang($metadata);
        $html .= $this->renderPagination($metadata);
        $html .= $this->renderStructuredData($metadata);

        return $html;
    }

    private function renderTitle(SeoMetadata $metadata): string
    {
        if (!$metadata->hasTitle()) {
            return '';
        }

        return '<title>' . $this->escape($metadata->title) . '</title>' . "\n";
    }

    private function renderDescription(SeoMetadata $metadata): string
    {
        if (!$metadata->hasDescription()) {
            return '';
        }

        return '<meta name="description" content="' . $this->escape($metadata->description) . '">' . "\n";
    }

    private function renderCanonical(SeoMetadata $metadata): string
    {
        if (!$metadata->hasCanonical()) {
            return '';
        }

        return '<link rel="canonical" href="' . $this->escape($metadata->canonicalUrl) . '">' . "\n";
    }

    private function renderRobots(SeoMetadata $metadata): string
    {
        return '<meta name="robots" content="' . $this->escape($metadata->robots) . '">' . "\n";
    }

    private function renderKeywords(SeoMetadata $metadata): string
    {
        if ($metadata->keywords === null || $metadata->keywords === '') {
            return '';
        }

        return '<meta name="keywords" content="' . $this->escape($metadata->keywords) . '">' . "\n";
    }

    private function renderOpenGraph(SeoMetadata $metadata): string
    {
        $html = '';

        if ($metadata->ogType !== null) {
            $html .= '<meta property="og:type" content="' . $this->escape($metadata->ogType) . '">' . "\n";
        }

        if ($metadata->ogSiteName !== null) {
            $html .= '<meta property="og:site_name" content="' . $this->escape($metadata->ogSiteName) . '">' . "\n";
        }

        if ($metadata->hasTitle()) {
            $html .= '<meta property="og:title" content="' . $this->escape($metadata->title) . '">' . "\n";
        }

        if ($metadata->hasDescription()) {
            $html .= '<meta property="og:description" content="' . $this->escape($metadata->description) . '">' . "\n";
        }

        if ($metadata->hasCanonical()) {
            $html .= '<meta property="og:url" content="' . $this->escape($metadata->canonicalUrl) . '">' . "\n";
        }

        if ($metadata->ogImage !== null && $metadata->ogImage !== '') {
            $html .= '<meta property="og:image" content="' . $this->escape($metadata->ogImage) . '">' . "\n";
            $html .= '<meta property="og:image:width" content="1200">' . "\n";
            $html .= '<meta property="og:image:height" content="630">' . "\n";
            if ($metadata->hasTitle()) {
                $html .= '<meta property="og:image:alt" content="' . $this->escape($metadata->title) . '">' . "\n";
            }
        }

        if ($metadata->locale !== null) {
            $ogLocale = $this->mapLocaleToOg($metadata->locale);
            $html .= '<meta property="og:locale" content="' . $this->escape($ogLocale) . '">' . "\n";
        }

        return $html;
    }

    private function renderTwitter(SeoMetadata $metadata): string
    {
        $html = '<meta name="twitter:card" content="summary_large_image">' . "\n";

        if ($metadata->hasTitle()) {
            $html .= '<meta name="twitter:title" content="' . $this->escape($metadata->title) . '">' . "\n";
        }

        if ($metadata->hasDescription()) {
            $html .= '<meta name="twitter:description" content="' . $this->escape($metadata->description) . '">' . "\n";
        }

        if ($metadata->ogImage !== null && $metadata->ogImage !== '') {
            $html .= '<meta name="twitter:image" content="' . $this->escape($metadata->ogImage) . '">' . "\n";
            if ($metadata->hasTitle()) {
                $html .= '<meta name="twitter:image:alt" content="' . $this->escape($metadata->title) . '">' . "\n";
            }
        }

        return $html;
    }

    private function renderHreflang(SeoMetadata $metadata): string
    {
        $html = '';

        foreach ($metadata->hreflangLinks as $locale => $url) {
            $html .= '<link rel="alternate" hreflang="' . $this->escape((string)$locale) . '" href="' . $this->escape($url) . '">' . "\n";
        }

        if ($metadata->xDefaultUrl !== null && $metadata->xDefaultUrl !== '') {
            $html .= '<link rel="alternate" hreflang="x-default" href="' . $this->escape($metadata->xDefaultUrl) . '">' . "\n";
        }

        return $html;
    }

    private function renderPagination(SeoMetadata $metadata): string
    {
        $html = '';

        if ($metadata->prevPageUrl !== null && $metadata->prevPageUrl !== '') {
            $html .= '<link rel="prev" href="' . $this->escape($metadata->prevPageUrl) . '">' . "\n";
        }

        if ($metadata->nextPageUrl !== null && $metadata->nextPageUrl !== '') {
            $html .= '<link rel="next" href="' . $this->escape($metadata->nextPageUrl) . '">' . "\n";
        }

        return $html;
    }

    private function renderStructuredData(SeoMetadata $metadata): string
    {
        if ($metadata->structuredData === null || empty($metadata->structuredData)) {
            return '';
        }

        if (isset($metadata->structuredData[0]) && is_array($metadata->structuredData[0])) {
            $html = '';
            foreach ($metadata->structuredData as $schema) {
                if (is_array($schema) && !empty($schema)) {
                    $json = json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                    $safeJson = str_replace('</script>', '<\/script>', $json);
                    $safeJson = str_replace('<' . '!--', '<\!--', $safeJson);
                    $html .= '<script type="application/ld+json">' . $safeJson . '</script>' . "\n";
                }
            }
            return $html;
        }

        $json = json_encode($metadata->structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $safeJson = str_replace('</script>', '<\/script>', $json);
        $safeJson = str_replace('<' . '!--', '<\!--', $safeJson);

        return '<script type="application/ld+json">' . $safeJson . '</script>' . "\n";
    }

    private function escape(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        return sanitize($value);
    }

    private function mapLocaleToOg(string $locale): string
    {
        return match ($locale) {
            'tr' => 'tr_TR',
            'en' => 'en_US',
            'de' => 'de_DE',
            'fr' => 'fr_FR',
            'es' => 'es_ES',
            default => $locale . '_' . strtoupper($locale),
        };
    }
}
