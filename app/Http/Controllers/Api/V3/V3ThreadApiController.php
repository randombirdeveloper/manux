<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V3;

use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class V3ThreadApiController extends V3BaseApiController
{
    private ?ThreadRepositoryInterface $threads;

    public function __construct(?ThreadRepositoryInterface $threads = null)
    {
        $this->threads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getQueryParams();
        $limit = max(1, min((int)($params['limit'] ?? 20), 100));
        $offset = max(0, (int)($params['offset'] ?? 0));

        $threads = $this->threads !== null ? $this->threads->findBy([], ['id' => 'DESC'], $limit, $offset) : [];
        $total = $this->threads !== null ? $this->threads->count() : 0;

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
        $thread = $this->threads !== null ? $this->threads->find($id) : null;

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
