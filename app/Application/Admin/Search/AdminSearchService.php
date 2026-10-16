<?php

declare(strict_types=1);

namespace App\Application\Admin\Search;

use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Search\SearchManager;

final class AdminSearchService
{
    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly PostRepositoryInterface $posts,
        private readonly SearchManager $search,
        private readonly SpotlightSearchProviderInterface $liveSearchProvider
    ) {
    }

    public function getTotalThreads(): int
    {
        return $this->threads->count();
    }

    public function reindexThreads(): int
    {
        $count = 0;
        $offset = 0;
        $chunkSize = 100;

        while (true) {
            $chunk = $this->threads->findBy([], ['id' => 'ASC'], $chunkSize, $offset);
            if (empty($chunk)) {
                break;
            }

            $threadIds = [];
            foreach ($chunk as $t) {
                if ($t instanceof Thread && $t->id !== null) {
                    $threadIds[] = $t->id;
                }
            }

            $postsByThreadId = [];
            if (!empty($threadIds)) {
                $posts = $this->posts->findBy(['thread_id' => $threadIds]);
                foreach ($posts as $p) {
                    if ($p instanceof Post && !isset($postsByThreadId[$p->thread_id])) {
                        $postsByThreadId[$p->thread_id] = $p;
                    }
                }
            }

            $documents = [];
            foreach ($chunk as $t) {
                if (!$t instanceof Thread) {
                    continue;
                }
                $firstPost = $t->id !== null ? ($postsByThreadId[$t->id] ?? null) : null;
                $rawContent = $firstPost instanceof Post && $firstPost->content !== '' ? $firstPost->content : $t->title;
                $documents[] = [
                    'id' => $t->id,
                    'title' => localized_value((string)$t->title),
                    'content' => localized_value((string)$rawContent),
                ];
                $count++;
            }

            if (!empty($documents)) {
                $this->search->index('threads', $documents);
            }

            $offset += $chunkSize;
        }

        return $count;
    }

    public function liveSearch(string $query, int $limit = 15): array
    {
        if ($query !== '' && mb_strlen($query) < 2) {
            return [];
        }

        return array_map(static fn (array $item): array => [
            'type' => (string)($item['type'] ?? 'module'),
            'type_label' => (string)($item['category'] ?? ''),
            'title' => localized_value((string)($item['title'] ?? '')),
            'url' => (string)($item['url'] ?? ''),
            'icon' => (string)($item['icon'] ?? 'fa-link'),
        ], array_slice($this->liveSearchProvider->search($query), 0, $limit));
    }
}
