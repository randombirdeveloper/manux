<?php

declare(strict_types=1);

namespace App\View\ViewModels\Seo;

final class SeoPageViewModel
{
    public function __construct(
        public readonly string $title = '',
        public readonly string $description = '',
        public readonly string $canonicalUrl = '',
        public readonly string $robots = 'index,follow',
        public readonly array $keywords = [],
        public readonly ?string $ogTitle = null,
        public readonly ?string $ogDescription = null,
        public readonly ?string $ogImage = null,
        public readonly string $ogType = 'website',
        public readonly ?string $ogUrl = null,
        public readonly string $twitterCard = 'summary_large_image',
        public readonly ?string $twitterTitle = null,
        public readonly ?string $twitterDescription = null,
        public readonly ?string $twitterImage = null,
        public readonly array $jsonLd = [],
        public readonly array $alternateLocales = []
    ) {
    }

    public function getResolvedOgTitle(): string
    {
        return $this->ogTitle ?? $this->title;
    }

    public function getResolvedOgDescription(): string
    {
        return $this->ogDescription ?? $this->description;
    }

    public function getResolvedTwitterTitle(): string
    {
        return $this->twitterTitle ?? $this->getResolvedOgTitle();
    }

    public function getResolvedTwitterDescription(): string
    {
        return $this->twitterDescription ?? $this->getResolvedOgDescription();
    }

    public function renderMetaTags(): string
    {
        $tags = [];
        if ($this->description !== '') {
            $tags[] = '<meta name="description" content="' . htmlspecialchars($this->description, ENT_QUOTES, 'UTF-8') . '">';
        }
        if ($this->robots !== '') {
            $tags[] = '<meta name="robots" content="' . htmlspecialchars($this->robots, ENT_QUOTES, 'UTF-8') . '">';
        }
        if (!empty($this->keywords)) {
            $tags[] = '<meta name="keywords" content="' . htmlspecialchars(implode(', ', $this->keywords), ENT_QUOTES, 'UTF-8') . '">';
        }
        if ($this->canonicalUrl !== '') {
            $tags[] = '<link rel="canonical" href="' . htmlspecialchars($this->canonicalUrl, ENT_QUOTES, 'UTF-8') . '">';
        }

        $ogTitle = $this->getResolvedOgTitle();
        if ($ogTitle !== '') {
            $tags[] = '<meta property="og:title" content="' . htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8') . '">';
        }
        $ogDesc = $this->getResolvedOgDescription();
        if ($ogDesc !== '') {
            $tags[] = '<meta property="og:description" content="' . htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8') . '">';
        }
        if ($this->ogType !== '') {
            $tags[] = '<meta property="og:type" content="' . htmlspecialchars($this->ogType, ENT_QUOTES, 'UTF-8') . '">';
        }
        $ogUrl = $this->ogUrl ?? $this->canonicalUrl;
        if ($ogUrl !== '') {
            $tags[] = '<meta property="og:url" content="' . htmlspecialchars($ogUrl, ENT_QUOTES, 'UTF-8') . '">';
        }
        if ($this->ogImage !== null && $this->ogImage !== '') {
            $tags[] = '<meta property="og:image" content="' . htmlspecialchars($this->ogImage, ENT_QUOTES, 'UTF-8') . '">';
        }

        $tags[] = '<meta name="twitter:card" content="' . htmlspecialchars($this->twitterCard, ENT_QUOTES, 'UTF-8') . '">';
        $twTitle = $this->getResolvedTwitterTitle();
        if ($twTitle !== '') {
            $tags[] = '<meta name="twitter:title" content="' . htmlspecialchars($twTitle, ENT_QUOTES, 'UTF-8') . '">';
        }
        $twDesc = $this->getResolvedTwitterDescription();
        if ($twDesc !== '') {
            $tags[] = '<meta name="twitter:description" content="' . htmlspecialchars($twDesc, ENT_QUOTES, 'UTF-8') . '">';
        }
        $twImage = $this->twitterImage ?? $this->ogImage;
        if ($twImage !== null && $twImage !== '') {
            $tags[] = '<meta name="twitter:image" content="' . htmlspecialchars($twImage, ENT_QUOTES, 'UTF-8') . '">';
        }

        foreach ($this->alternateLocales as $locale => $url) {
            $tags[] = '<link rel="alternate" hreflang="' . htmlspecialchars((string)$locale, ENT_QUOTES, 'UTF-8') . '" href="' . htmlspecialchars((string)$url, ENT_QUOTES, 'UTF-8') . '">';
        }

        if (!empty($this->jsonLd)) {
            $json = json_encode($this->jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($json !== false) {
                $tags[] = '<script type="application/ld+json">' . $json . '</script>';
            }
        }

        return implode("\n    ", $tags);
    }
}
