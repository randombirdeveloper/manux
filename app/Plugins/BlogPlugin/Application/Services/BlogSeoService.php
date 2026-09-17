<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;

class BlogSeoService
{
    public function generateJsonLd(BlogPost $post, string $siteName = 'Forum', string $siteUrl = ''): array
    {
        $rev = $post->getLiveRevision() ?? $post->getCurrentRevision();
        $headline = $rev ? $rev->getTitle() : $post->getSlug();
        $description = $rev ? ($rev->getExcerpt() ?: mb_substr(strip_tags($rev->getContent()), 0, 160)) : '';
        $authorData = $post->getAuthorData();
        $authorName = $authorData['username'] ?? 'Author';

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $siteUrl . '/blog/yazi/' . $post->getSlug(),
            ],
            'headline' => $headline,
            'description' => $description,
            'author' => [
                '@type' => 'Person',
                'name' => $authorName,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteName,
            ],
            'datePublished' => $post->getPublishedAt() ?? $post->getCreatedAt(),
            'dateModified' => $post->getUpdatedAt(),
        ];

        if ($rev && $rev->getCoverImagePath()) {
            $schema['image'] = $rev->getCoverImagePath();
        }

        return $schema;
    }

    public function generateOpenGraph(BlogPost $post, string $siteName = 'Forum', string $siteUrl = ''): array
    {
        $rev = $post->getLiveRevision() ?? $post->getCurrentRevision();
        $title = $rev ? $rev->getTitle() : $post->getSlug();
        $description = $rev ? ($rev->getExcerpt() ?: mb_substr(strip_tags($rev->getContent()), 0, 160)) : '';

        $og = [
            'og:title' => $title,
            'og:description' => $description,
            'og:type' => 'article',
            'og:url' => $siteUrl . '/blog/yazi/' . $post->getSlug(),
            'og:site_name' => $siteName,
            'article:published_time' => $post->getPublishedAt() ?? $post->getCreatedAt(),
            'article:modified_time' => $post->getUpdatedAt(),
        ];

        if ($rev && $rev->getCoverImagePath()) {
            $og['og:image'] = $rev->getCoverImagePath();
        }

        return $og;
    }
}
