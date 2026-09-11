<?php

declare(strict_types=1);

namespace App\Services;

final class PostPageResolver
{
    public static function resolvePageForPost(
        int $threadId,
        int $postId,
        mixed $posts = null,
        mixed $settings = null,
        int $defaultPerPage = 20
    ): int {
        if ($threadId <= 0 || $postId <= 0) {
            return 1;
        }

        $perPage = self::resolvePerPage($settings, $defaultPerPage);

        $earlierPosts = 1;
        if ($posts !== null && is_object($posts) && method_exists($posts, 'count')) {
            $count = $posts->count([
                'thread_id' => $threadId,
                'id' => ['<=' => $postId],
            ]);
            if (is_numeric($count) && (int)$count > 0) {
                $earlierPosts = (int)$count;
            }
        }

        return self::calculatePageFromSequence($earlierPosts, $perPage);
    }

    public static function calculatePageFromSequence(int $postSequenceNumber, int $perPage = 20): int
    {
        $safePerPage = max(1, $perPage);
        $safeSequence = max(1, $postSequenceNumber);

        return (int)ceil($safeSequence / $safePerPage);
    }

    public static function resolvePerPage(mixed $settings = null, int $defaultPerPage = 20): int
    {
        $perPage = $defaultPerPage > 0 ? $defaultPerPage : 20;

        if ($settings !== null && is_object($settings) && method_exists($settings, 'get')) {
            $configured = $settings->get('threads_per_page');
            if (is_numeric($configured) && (int)$configured > 0) {
                $perPage = (int)$configured;
            }
        }

        return $perPage;
    }
}
