<?php

declare(strict_types=1);

namespace App\Seo;

class SeoManager
{
    private string $baseUrl;
    private string $siteName;

    public function __construct(string $baseUrl = 'https://forum.local', ?string $siteName = null)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->siteName = $siteName ?? (defined('APP_NAME') ? APP_NAME : 'Manux');
    }

    public function renderTags(string $title, string $description, string $path = '/', ?string $imageUrl = null): string
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        $fullTitle = "{$title} - {$this->siteName}";
        $escTitle = htmlspecialchars($fullTitle, ENT_QUOTES, 'UTF-8');
        $escDesc = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
        $imgTag = $imageUrl ? "<meta property=\"og:image\" content=\"{$imageUrl}\" />\n<meta name=\"twitter:image\" content=\"{$imageUrl}\" />\n" : '';

        return <<<HTML
<title>{$escTitle}</title>
<meta name="description" content="{$escDesc}" />
<link rel="canonical" href="{$url}" />
<meta property="og:type" content="website" />
<meta property="og:site_name" content="{$this->siteName}" />
<meta property="og:title" content="{$escTitle}" />
<meta property="og:description" content="{$escDesc}" />
<meta property="og:url" content="{$url}" />
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="{$escTitle}" />
<meta name="twitter:description" content="{$escDesc}" />
{$imgTag}
HTML;
    }

    public function renderSchemaJsonLd(string $title, string $description, string $authorName, string $datePublished): string
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'DiscussionForumPosting',
            'headline' => $title,
            'articleBody' => $description,
            'author' => [
                '@type' => 'Person',
                'name' => $authorName,
            ],
            'datePublished' => $datePublished,
            'publisher' => [
                '@type' => 'Organization',
                'name' => $this->siteName,
            ],
        ];

        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';
    }
}

