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
        } elseif ($context->contentType === 'profile' && $context->entity !== null) {
            $this->contributeProfile($context, $metadata);
        }
    }

    private function contributeThread(SeoPageContext $context, SeoMetadata $metadata): void
    {
        $entity = $context->entity;
        $threadData = is_array($entity) ? $entity : (is_object($entity) ? get_object_vars($entity) : []);

        $title = localized_value((string)($threadData['title'] ?? ''), $context->locale);
        if ($title !== '') {
            $metadata->title = $title;
        }

        $content = localized_value((string)($threadData['content'] ?? ''), $context->locale);
        if ($content !== '') {
            $cleanText = (string)preg_replace('/\s+/u', ' ', trim(strip_tags($content)));
            $metadata->description = mb_substr($cleanText, 0, 160);
        }

        $metadata->ogType = 'article';

        if ($metadata->ogImage === null || $metadata->ogImage === '') {
            if (!empty($threadData['image'])) {
                $metadata->ogImage = (string)$threadData['image'];
            } elseif (!empty($threadData['id']) && function_exists('route')) {
                try {
                    $metadata->ogImage = route('og.thread', ['id' => (int)$threadData['id']]);
                } catch (\Throwable) {
                    $metadata->ogImage = null;
                }
            }
        }

        if ($title !== '') {
            $threadData['title'] = $title;
            $threadData['content'] = $content;
            $posts = isset($threadData['posts']) && is_array($threadData['posts']) ? $threadData['posts'] : [];
            $replyCount = isset($threadData['reply_count']) ? (int)$threadData['reply_count'] : null;
            $threadSchema = $this->structuredDataBuilder->buildThreadPosting(
                $threadData,
                $posts,
                $context->baseUrl,
                $replyCount
            );

            $breadcrumbs = [
                ['name' => (string)\App\Core\Config::get('app.name', 'Manux Forum'), 'url' => $context->baseUrl . '/'],
            ];
            if (!empty($threadData['category_name']) || !empty($threadData['category_id'])) {
                $catName = localized_value((string)($threadData['category_name'] ?? ''), $context->locale);
                $catId = (int)($threadData['category_id'] ?? 0);
                $catUrl = $catId > 0 ? route('categories.show', ['id' => $catId]) : route('categories.index');
                $breadcrumbs[] = ['name' => $catName !== '' ? $catName : 'Category', 'url' => $catUrl];
            }
            $threadUrl = function_exists('thread_url') ? thread_url($threadData) : route('threads.show', ['id' => (int)($threadData['id'] ?? 0)]);
            $breadcrumbs[] = ['name' => $title, 'url' => $threadUrl];

            $breadcrumbSchema = $this->structuredDataBuilder->buildBreadcrumbs($breadcrumbs, $context->baseUrl);
            $threadSchema['breadcrumb'] = $breadcrumbSchema;

            $metadata->structuredData = $threadSchema;
        }
    }

    private function contributeCategory(SeoPageContext $context, SeoMetadata $metadata): void
    {
        $entity = $context->entity;
        $catData = is_array($entity) ? $entity : (is_object($entity) ? get_object_vars($entity) : []);

        $name = localized_value($catData['name'] ?? '');
        if ($name !== '') {
            $metadata->title = $name;
        }

        $description = localized_value($catData['description'] ?? '');
        if ($description !== '') {
            $metadata->description = mb_substr(strip_tags($description), 0, 160);
        }

        $metadata->ogType = 'website';

        if ($name !== '') {
            $catData['name'] = $name;
            $catData['description'] = $description;
            $threads = isset($catData['threads']) && is_array($catData['threads']) ? $catData['threads'] : [];
            $catSchema = $this->structuredDataBuilder->buildCategoryCollection(
                $catData,
                $threads,
                $context->baseUrl
            );

            $catId = (int)($catData['id'] ?? 0);
            $catUrl = $catId > 0 ? route('categories.show', ['id' => $catId]) : route('categories.index');
            $breadcrumbs = [
                ['name' => (string)\App\Core\Config::get('app.name', 'Manux Forum'), 'url' => $context->baseUrl . '/'],
                ['name' => $name, 'url' => $catUrl],
            ];
            $breadcrumbSchema = $this->structuredDataBuilder->buildBreadcrumbs($breadcrumbs, $context->baseUrl);
            $catSchema['breadcrumb'] = $breadcrumbSchema;

            $metadata->structuredData = $catSchema;
        }
    }

    private function contributeProfile(SeoPageContext $context, SeoMetadata $metadata): void
    {
        $profile = is_array($context->entity) ? $context->entity : (is_object($context->entity) ? get_object_vars($context->entity) : []);
        $username = (string)($profile['username'] ?? '');
        if ($username !== '') {
            $metadata->title = (string)($profile['display_name'] ?? $username);
            $metadata->ogType = 'profile';
            $metadata->structuredData = $this->structuredDataBuilder->buildProfilePage($profile, $context->baseUrl);
        }
    }
}
