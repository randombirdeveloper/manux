<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\EntityManager;
use App\Domain\Entities\Thread;
use App\Search\SearchManager;

class SearchReindexCommand implements CommandInterface
{
    private SearchManager $search;
    private EntityManager $em;

    public function __construct(SearchManager $search, EntityManager $em)
    {
        $this->search = $search;
        $this->em = $em;
    }

    public function getName(): string
    {
        return 'search:reindex';
    }

    public function getDescription(): string
    {
        return __('cli.search_reindex_desc');
    }

    public function execute(array $args): int
    {
        $count = 0;
        $this->em->chunk(Thread::class, 100, function (array $threads) use (&$count) {
            foreach ($threads as $thread) {
                if (!$thread instanceof Thread) {
                    continue;
                }
                $id = $thread->id ?? 0;
                $title = (string)$thread->title;
                $content = !empty($thread->content) ? (string)$thread->content : $title;
                $userId = (int)($thread->user_id ?? 0);
                $categoryId = (int)($thread->category_id ?? 0);

                $this->search->index('threads', [
                    'id' => $id,
                    'title' => $title,
                    'content' => $content,
                    'user_id' => $userId,
                    'category_id' => $categoryId,
                ]);
                $count++;
            }
        });

        echo "[ OK ] " . __('cli.reindexed_threads_success', ['count' => (string)$count]) . "\n";
        return 0;
    }
}
