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
        return 'Rebuild search engine index from database entities';
    }

    public function execute(array $args): int
    {
        $threads = $this->em->findAll(Thread::class);
        $count = 0;

        foreach ($threads as $thread) {
            $this->search->index('threads', (string)$thread->getId(), [
                'title' => $thread->getTitle(),
                'content' => $thread->getContent(),
                'user_id' => $thread->getUserId(),
                'category_id' => $thread->getCategoryId(),
            ]);
            $count++;
        }

        echo "[ OK ] Re-indexed {$count} threads into search engine.\n";
        return 0;
    }
}

