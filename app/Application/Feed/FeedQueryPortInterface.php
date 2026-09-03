<?php

declare(strict_types=1);

namespace App\Application\Feed;

interface FeedQueryPortInterface
{
    public function getRecentThreads(int $limit = 20): array;

    public function getCategoryThreads(string $categorySlug, int $limit = 20): array;

    public function getThreadReplies(int $threadId, int $limit = 50): array;
}
