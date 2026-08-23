<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Thread;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Search\SearchManager;

class AdminSearchController extends ApiController
{
    private EntityManager $em;
    private SearchManager $search;

    public function __construct(?EntityManager $em = null, ?SearchManager $search = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->search = $search ?? new SearchManager();
    }

    public function reindex(Psr7Request $request): Psr7Response
    {
        $threads = $this->em->findAll(Thread::class);
        $count = 0;
        foreach ($threads as $t) {
            $this->search->index('threads', (string)$t->id, [
                'id' => $t->id,
                'title' => $t->title,
                'content' => $t->content,
            ]);
            $count++;
        }

        return $this->jsonResponse([
            'message' => 'Search index rebuilt successfully',
            'reindexed_count' => $count,
        ]);
    }
}
