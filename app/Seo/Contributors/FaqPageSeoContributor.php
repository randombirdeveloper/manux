<?php

declare(strict_types=1);

namespace App\Seo\Contributors;

use App\Seo\Contracts\SeoMetadataContributorInterface;
use App\Seo\SeoMetadata;
use App\Seo\SeoPageContext;

final class FaqPageSeoContributor implements SeoMetadataContributorInterface
{
    public function contribute(SeoPageContext $context, SeoMetadata $metadata): void
    {
        if ($context->contentType !== 'thread' || $context->entity === null) {
            return;
        }

        $entity = $context->entity;
        $isSolved = is_object($entity) ? (!empty($entity->is_solved) || !empty($entity->solution_post_id)) : (!empty($entity['is_solved']) || !empty($entity['solution_post_id']));
        if (!$isSolved) {
            return;
        }

        $title = is_object($entity) ? (string)($entity->title ?? '') : (string)($entity['title'] ?? '');
        $solutionContent = is_object($entity) ? (string)($entity->solution_content ?? ($entity->content ?? '')) : (string)($entity['solution_content'] ?? ($entity['content'] ?? ''));

        if ($title === '' || $solutionContent === '') {
            return;
        }

        $faqSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => [
                [
                    '@type' => 'Question',
                    'name' => $title,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => strip_tags($solutionContent),
                    ],
                ],
            ],
        ];

        if ($metadata->structuredData !== null && isset($metadata->structuredData['@type'])) {
            $metadata->structuredData = [
                '@context' => 'https://schema.org',
                '@graph' => [
                    $metadata->structuredData,
                    $faqSchema,
                ],
            ];
        } else {
            $metadata->structuredData = $faqSchema;
        }
    }

    public function priority(): int
    {
        return 110;
    }
}
