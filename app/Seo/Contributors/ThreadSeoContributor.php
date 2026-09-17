<?php

declare(strict_types=1);

namespace App\Seo\Contributors;

use App\Seo\Contracts\SeoMetadataContributorInterface;
use App\Seo\SeoMetadata;
use App\Seo\SeoPageContext;
use App\Seo\StructuredDataBuilder;

final class ThreadSeoContributor implements SeoMetadataContributorInterface
{
    private StructuredDataBuilder $structuredDataBuilder;

    public function __construct(?StructuredDataBuilder $structuredDataBuilder = null)
    {
        $this->structuredDataBuilder = $structuredDataBuilder ?? new StructuredDataBuilder();
    }

    public function priority(): int
    {
        return 100;
    }

    public function contribute(SeoPageContext $context, SeoMetadata $metadata): void
    {
        if ($context->contentType === 'thread' && $context->entity !== null) {
            $this->contributeThread($context, $metadata);
        } elseif ($context->contentType === 'category' && $context->entity !== null) {
            $this->contributeCategory($context, $metadata);
        }
    }

    private function contributeThread(SeoPageContext $context, SeoMetadata $metadata): void
    {
        $entity = $context->entity;
        $threadData = is_array($entity) ? $entity : (is_object($entity) ? get_object_vars($entity) : []);

        $title = (string)($threadData['title'] ?? '');
        if ($title !== '') {
            $metadata->title = $title;
        }

        $content = (string)($threadData['content'] ?? '');
        if ($content !== '') {
            $cleanText = strip_tags($content);
            $metadata->description = mb_substr($cleanText, 0, 160);
        }

        $metadata->ogType = 'article';

        if ($title !== '') {
            $posts = isset($threadData['posts']) && is_array($threadData['posts']) ? $threadData['posts'] : [];
            $replyCount = isset($threadData['reply_count']) ? (int)$threadData['reply_count'] : null;
            $metadata->structuredData = $this->structuredDataBuilder->buildThreadPosting(
                $threadData,
                $posts,
                $context->baseUrl,
                $replyCount
            );
        }
    }

    private function contributeCategory(SeoPageContext $context, SeoMetadata $metadata): void
    {
        $entity = $context->entity;
        $catData = is_array($entity) ? $entity : (is_object($entity) ? get_object_vars($entity) : []);

        $name = (string)($catData['name'] ?? '');
        if ($name !== '') {
            $metadata->title = $name;
        }

        $description = (string)($catData['description'] ?? '');
        if ($description !== '') {
            $metadata->description = mb_substr(strip_tags($description), 0, 160);
        }

        $metadata->ogType = 'website';

        if ($name !== '') {
            $threads = isset($catData['threads']) && is_array($catData['threads']) ? $catData['threads'] : [];
            $metadata->structuredData = $this->structuredDataBuilder->buildCategoryCollection(
                $catData,
                $threads,
                $context->baseUrl
            );
        }
    }
}
