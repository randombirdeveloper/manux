<?php

declare(strict_types=1);

namespace App\Seo;

final class StructuredDataBuilder
{
    public function buildThreadPosting(array $thread, array $posts = [], string $baseUrl = '', ?int $totalReplyCount = null): array
    {
        $threadId = (int)($thread['id'] ?? 0);
        $title = (string)($thread['title'] ?? '');
        $createdAt = (string)($thread['created_at'] ?? '');
        $updatedAt = (string)($thread['updated_at'] ?? $createdAt);
        $authorName = (string)($thread['author_username'] ?? $thread['username'] ?? '');
        $canonicalUrl = function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $threadId]);
        if ($baseUrl !== '') {
            $parsedPath = parse_url($canonicalUrl, PHP_URL_PATH);
            $canonicalUrl = rtrim($baseUrl, '/') . ($parsedPath ?: ('/thread/' . $threadId));
        }

        $firstPost = $posts[0] ?? [];
        $content = (string)($firstPost['content'] ?? $thread['content'] ?? '');
        $replyCount = $totalReplyCount ?? max(0, count($posts) - 1);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'DiscussionForumPosting',
            '@id' => $canonicalUrl,
            'url' => $canonicalUrl,
            'headline' => $title,
            'text' => strip_tags($content),
        ];

        $publishedTs = strtotime($createdAt);
        if ($publishedTs !== false) {
            $schema['datePublished'] = date('c', $publishedTs);
        }

        $modifiedTs = strtotime($updatedAt);
        if ($modifiedTs !== false) {
            $schema['dateModified'] = date('c', $modifiedTs);
        }

        if ($authorName !== '') {
            $authorUrl = ($baseUrl !== '' ? rtrim($baseUrl, '/') : '') . '/u/' . rawurlencode($authorName);
            $schema['author'] = [
                '@type' => 'Person',
                'name' => $authorName,
                'url' => $authorUrl,
            ];
        }

        $schema['commentCount'] = $replyCount;
        $interactions = [
            [
                '@type' => 'InteractionCounter',
                'interactionType' => 'https://schema.org/CommentAction',
                'userInteractionCount' => $replyCount,
            ],
        ];
        $viewCount = (int)($thread['views'] ?? ($thread['view_count'] ?? 0));
        if ($viewCount > 0) {
            $interactions[] = [
                '@type' => 'InteractionCounter',
                'interactionType' => 'https://schema.org/WatchAction',
                'userInteractionCount' => $viewCount,
            ];
        }
        $likeCount = (int)($thread['like_count'] ?? ($thread['likes_count'] ?? ($thread['upvotes'] ?? 0)));
        if ($likeCount > 0) {
            $interactions[] = [
                '@type' => 'InteractionCounter',
                'interactionType' => 'https://schema.org/LikeAction',
                'userInteractionCount' => $likeCount,
            ];
        }
        $schema['interactionStatistic'] = count($interactions) === 1 ? $interactions[0] : $interactions;

        if (!empty($thread['image'])) {
            $schema['image'] = (string)$thread['image'];
        }

        if (isset($thread['rating_count']) && (int)$thread['rating_count'] >= 5 && isset($thread['rating_sum'])) {
            $rCount = (int)$thread['rating_count'];
            $rSum = (float)$thread['rating_sum'];
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => round($rSum / max(1, $rCount), 2),
                'ratingCount' => $rCount,
                'bestRating' => 5,
                'worstRating' => 1,
            ];
        }

        $comments = [];
        foreach ($posts as $idx => $post) {
            $postAuthor = (string)($post['author_username'] ?? $post['username'] ?? '');
            $postText = trim(strip_tags((string)($post['content'] ?? '')));
            $postCreated = (string)($post['created_at'] ?? '');
            $postTs = strtotime($postCreated);

            if (!empty($post['is_solution'])) {
                $answer = [
                    '@type' => 'Comment',
                    'text' => $postText,
                ];
                if ($postTs !== false) {
                    $answer['dateCreated'] = date('c', $postTs);
                }
                if ($postAuthor !== '') {
                    $answer['author'] = [
                        '@type' => 'Person',
                        'name' => $postAuthor,
                    ];
                }
                $schema['acceptedAnswer'] = $answer;
            } elseif ($idx > 0 && $postText !== '' && count($comments) < 3) {
                $commentItem = [
                    '@type' => 'Comment',
                    'text' => mb_substr($postText, 0, 500),
                ];
                if ($postTs !== false) {
                    $commentItem['dateCreated'] = date('c', $postTs);
                }
                if ($postAuthor !== '') {
                    $commentItem['author'] = [
                        '@type' => 'Person',
                        'name' => $postAuthor,
                    ];
                }
                $comments[] = $commentItem;
            }
        }
        if ($comments !== []) {
            $schema['comment'] = $comments;
        }

        return $schema;
    }

    public function buildCategoryCollection(array $category, array $threads = [], string $baseUrl = ''): array
    {
        $categoryId = (int)($category['id'] ?? 0);
        $slug = (string)($category['slug'] ?? (string)$categoryId);
        $name = (string)($category['name'] ?? '');
        $description = (string)($category['description'] ?? '');
        $canonicalUrl = route('categories.show', ['slug' => $slug]);
        if ($baseUrl !== '') {
            $parsedPath = parse_url($canonicalUrl, PHP_URL_PATH);
            $canonicalUrl = rtrim($baseUrl, '/') . ($parsedPath ?: ('/category/' . $slug));
        }

        $itemList = [];
        $position = 1;
        foreach ($threads as $thread) {
            $threadId = (int)($thread['id'] ?? 0);
            $threadTitle = (string)($thread['title'] ?? '');
            $tUrl = function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $threadId]);
            if ($baseUrl !== '') {
                $parsedPath = parse_url($tUrl, PHP_URL_PATH);
                $tUrl = rtrim($baseUrl, '/') . ($parsedPath ?: ('/thread/' . $threadId));
            }
            $itemList[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'url' => $tUrl,
                'name' => $threadTitle,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            '@id' => $canonicalUrl,
            'name' => $name,
            'description' => strip_tags($description),
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => count($itemList),
                'itemListElement' => $itemList,
            ],
        ];
    }

    public function buildWebSite(string $siteName, string $baseUrl, string $searchUrl = ''): array
    {
        $cleanBase = rtrim($baseUrl, '/');
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $cleanBase . '/#website',
            'url' => $cleanBase,
            'name' => $siteName,
        ];

        if ($searchUrl !== '') {
            $schema['potentialAction'] = [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => $searchUrl,
                ],
                'query-input' => 'required name=search_term_string',
            ];
        }

        return $schema;
    }

    public function buildBreadcrumbs(array $items, string $baseUrl = ''): array
    {
        $cleanBase = rtrim($baseUrl, '/');
        $elements = [];
        $position = 1;

        foreach ($items as $item) {
            $name = (string)($item['name'] ?? '');
            $url = (string)($item['url'] ?? '');
            if ($url !== '' && !str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
                $url = $cleanBase . '/' . ltrim($url, '/');
            }

            $elements[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $name,
                'item' => $url,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }

    public function buildProfilePage(array $profile, string $baseUrl = ''): array
    {
        $username = (string)($profile['username'] ?? '');
        $displayName = (string)($profile['display_name'] ?? $username);
        $profileUrl = rtrim($baseUrl, '/') . '/u/' . rawurlencode($username);
        $joinDate = (string)($profile['created_at'] ?? '');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'ProfilePage',
            '@id' => $profileUrl,
            'mainEntity' => [
                '@type' => 'Person',
                'name' => $displayName,
                'url' => $profileUrl,
            ],
        ];

        $joinTs = strtotime($joinDate);
        if ($joinTs !== false) {
            $schema['dateCreated'] = date('c', $joinTs);
        }

        if (!empty($profile['avatar'])) {
            $schema['mainEntity']['image'] = (string)$profile['avatar'];
        }

        return $schema;
    }

    public function toJson(array $schema): string
    {
        $json = (string)json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $json = str_replace('</script>', '<\/script>', $json);
        $json = str_replace('<' . '!--', '<\!--', $json);
        return $json;
    }
}
