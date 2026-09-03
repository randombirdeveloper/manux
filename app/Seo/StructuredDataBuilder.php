<?php

declare(strict_types=1);

namespace App\Seo;

final class StructuredDataBuilder
{
    public function buildThreadPosting(array $thread, array $posts = [], string $baseUrl = ''): array
    {
        $threadId = (int)($thread['id'] ?? 0);
        $title = (string)($thread['title'] ?? '');
        $createdAt = (string)($thread['created_at'] ?? date('c'));
        $updatedAt = (string)($thread['updated_at'] ?? $createdAt);
        $authorName = (string)($thread['author_username'] ?? $thread['username'] ?? 'Anonymous');
        $canonicalUrl = rtrim($baseUrl, '/') . '/threads/' . $threadId;

        $firstPost = $posts[0] ?? [];
        $content = (string)($firstPost['content'] ?? $thread['content'] ?? '');
        $commentCount = max(0, count($posts) - 1);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'DiscussionForumPosting',
            '@id' => $canonicalUrl,
            'headline' => $title,
            'articleBody' => strip_tags($content),
            'datePublished' => date('c', strtotime($createdAt) ?: time()),
            'dateModified' => date('c', strtotime($updatedAt) ?: time()),
            'author' => [
                '@type' => 'Person',
                'name' => $authorName,
            ],
            'commentCount' => $commentCount,
            'interactionStatistic' => [
                '@type' => 'InteractionCounter',
                'interactionType' => 'https://schema.org/CommentAction',
                'userInteractionCount' => $commentCount,
            ],
        ];

        foreach ($posts as $post) {
            if (!empty($post['is_solution'])) {
                $solver = (string)($post['author_username'] ?? $post['username'] ?? 'User');
                $solutionText = (string)($post['content'] ?? '');
                $postCreated = (string)($post['created_at'] ?? $createdAt);

                $schema['acceptedAnswer'] = [
                    '@type' => 'Comment',
                    'text' => strip_tags($solutionText),
                    'dateCreated' => date('c', strtotime($postCreated) ?: time()),
                    'author' => [
                        '@type' => 'Person',
                        'name' => $solver,
                    ],
                ];
                break;
            }
        }

        return $schema;
    }

    public function toJson(array $schema): string
    {
        return (string)json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
