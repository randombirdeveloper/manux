<?php

declare(strict_types=1);

namespace App\Seo;

final class SeoMetadata
{
    public ?string $title = null;
    public ?string $description = null;
    public ?string $canonicalUrl = null;
    public string $robots = 'index,follow';
    public ?string $ogType = null;
    public ?string $ogImage = null;
    public ?string $ogSiteName = null;
    public array $hreflangLinks = [];
    public ?string $xDefaultUrl = null;
    public ?array $structuredData = null;
    public ?int $pageNumber = null;
    public ?string $prevPageUrl = null;
    public ?string $nextPageUrl = null;
    public ?string $locale = null;
    public ?string $keywords = null;

    public function hasTitle(): bool
    {
        return $this->title !== null && $this->title !== '';
    }

    public function hasDescription(): bool
    {
        return $this->description !== null && $this->description !== '';
    }

    public function hasCanonical(): bool
    {
        return $this->canonicalUrl !== null && $this->canonicalUrl !== '';
    }

    public function isIndexable(): bool
    {
        return !str_contains(strtolower($this->robots), 'noindex');
    }
}
