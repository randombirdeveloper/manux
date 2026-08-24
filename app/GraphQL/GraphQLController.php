<?php

declare(strict_types=1);

namespace App\GraphQL;

use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class GraphQLController
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function handle(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $query = trim($body['query'] ?? '');

        if (empty($query)) {
            return new Psr7Response(400, ['Content-Type' => 'application/json'], json_encode([
                'errors' => [['message' => 'GraphQL query is required']],
            ]));
        }

        $data = [];

        if (str_contains($query, 'threads')) {
            $threads = $this->em->findAll(Thread::class);
            $data['threads'] = array_map(fn(Thread $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'slug' => $t->slug,
                'views' => $t->views,
            ], $threads);
        }

        if (str_contains($query, 'posts')) {
            $posts = $this->em->findAll(Post::class);
            $data['posts'] = array_map(fn(Post $p) => [
                'id' => $p->id,
                'content' => $p->content,
                'thread_id' => $p->thread_id,
            ], $posts);
        }

        if (str_contains($query, 'categories')) {
            $categories = $this->em->findAll(Category::class);
            $data['categories'] = array_map(fn(Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
            ], $categories);
        }

        return new Psr7Response(200, ['Content-Type' => 'application/json'], json_encode([
            'data' => $data,
        ]));
    }
}
