<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V3;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class V3ThreadApiController extends V3BaseApiController
{
    private EntityStoreInterface $store;

    public function __construct(?EntityStoreInterface $store = null)
    {
        $this->store = $store ?? app(EntityStoreInterface::class);
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getQueryParams();
        $limit = max(1, min((int)($params['limit'] ?? 20), 100));
        $offset = max(0, (int)($params['offset'] ?? 0));

        $threads = $this->store->findBy(Thread::class, [], ['id' => 'DESC'], $limit, $offset);
        $total = $this->store->count(Thread::class);

        $items = [];
        foreach ($threads as $thread) {
            if (!$thread instanceof Thread) {
                continue;
            }
            $items[] = [
                'id' => $thread->id,
                'title' => $thread->title,
                'slug' => $thread->slug,
                'views' => $thread->views_count ?? 0,
                'replies' => $thread->posts_count ?? 0,
                'created_at' => $thread->created_at,
            ];
        }

        return $this->jsonV3($items, 200, [
            'pagination' => [
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset,
            ],
        ]);
    }

    public function show(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $id = (int)($args['id'] ?? 0);
        $thread = $this->store->find(Thread::class, $id);

        if (!$thread instanceof Thread) {
            return $this->errorV3('errors.not_found', 404);
        }

        return $this->jsonV3([
            'id' => $thread->id,
            'title' => $thread->title,
            'slug' => $thread->slug,
            'content' => $thread->content,
            'views' => $thread->views_count ?? 0,
            'replies' => $thread->posts_count ?? 0,
            'created_at' => $thread->created_at,
        ]);
    }
}
