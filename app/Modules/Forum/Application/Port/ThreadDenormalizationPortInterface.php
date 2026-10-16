<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Port;

use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;

interface ThreadDenormalizationPortInterface
{
    public function onPostPublished(
        Thread $thread,
        Post $post,
        ?Category $category = null,
        ?string $authorUsername = null
    ): void;

    public function rebuildThreadAndPostPositions(Thread $thread, ?array $threadPosts = null): Thread;

    public function findPostsByPositionRange(
        int $threadId,
        int $page = 1,
        int $perPage = 20,
        ?array $inMemoryPosts = null
    ): array;
}
