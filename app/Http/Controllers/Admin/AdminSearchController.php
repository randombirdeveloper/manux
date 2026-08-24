<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Search\SearchManager;

class AdminSearchController extends ApiController
{
    private EntityManager $em;
    private SearchManager $search;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?SearchManager $search = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->search = $search ?? new SearchManager();
        $this->translator = $translator ?? new Translator();
    }

    public function reindex(Psr7Request $request): Psr7Response
    {
        $count = 0;
        $this->em->chunk(Thread::class, 100, function (array $threads) use (&$count) {
            foreach ($threads as $t) {
                $firstPost = $this->em->findOneBy(Post::class, ['thread_id' => $t->id]);
                $content = $firstPost ? $firstPost->content : $t->title;
                $this->search->index('threads', [[
                    'id' => $t->id,
                    'title' => $t->title,
                    'content' => $content,
                ]]);
                $count++;
            }
        });

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.search_reindexed_success'),
            'reindexed_count' => $count,
        ]);
    }
}

