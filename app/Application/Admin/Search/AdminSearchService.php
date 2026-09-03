<?php

declare(strict_types=1);

namespace App\Application\Admin\Search;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Search\SearchManager;

final class AdminSearchService
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly SearchManager $search,
        private readonly SpotlightSearchProviderInterface $liveSearchProvider
    ) {}

    public function getTotalThreads(): int
    {
        return $this->entities->count(Thread::class);
    }

    public function reindexThreads(): int
    {
        $count = 0;
        $this->entities->chunk(Thread::class, 100, function (array $threads) use (&$count) {
            if (empty($threads)) {
                return;
            }

            $threadIds = [];
            foreach ($threads as $t) {
                if ($t instanceof Thread && $t->id !== null) {
                    $threadIds[] = $t->id;
                }
            }

            $postsByThreadId = [];
            if (!empty($threadIds)) {
                $posts = $this->entities->findBy(Post::class, ['thread_id' => $threadIds]);
                foreach ($posts as $p) {
                    if ($p instanceof Post && !isset($postsByThreadId[$p->thread_id])) {
                        $postsByThreadId[$p->thread_id] = $p;
                    }
                }
            }

            $documents = [];
            foreach ($threads as $t) {
                if (!$t instanceof Thread) {
                    continue;
                }
                $firstPost = $t->id !== null ? ($postsByThreadId[$t->id] ?? null) : null;
                $content = $firstPost instanceof Post && $firstPost->content !== '' ? $firstPost->content : $t->title;
                $documents[] = [
                    'id' => $t->id,
                    'title' => $t->title,
                    'content' => $content,
                ];
                $count++;
            }

            if (!empty($documents)) {
                $this->search->index('threads', $documents);
            }
        });

        return $count;
    }

    public function liveSearch(string $query, int $limit = 15): array
    {
        if (mb_strlen($query) < 2) {
            return [];
        }

        return array_map(static fn(array $item): array => [
            'type' => (string)($item['type'] ?? 'module'),
            'type_label' => (string)($item['category'] ?? ''),
            'title' => (string)($item['title'] ?? ''),
            'url' => (string)($item['url'] ?? ''),
            'icon' => (string)($item['icon'] ?? 'fa-link'),
        ], array_slice($this->liveSearchProvider->search($query), 0, $limit));
    }
}
