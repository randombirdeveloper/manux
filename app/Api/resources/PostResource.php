<?php

declare(strict_types=1);

namespace App\Api\resources;

use App\Domain\Entities\Post;

class PostResource
{
    public static function toArray(Post $post): array
    {
        return [
            'type' => 'posts',
            'id' => (string)$post->id,
            'attributes' => [
                'content' => $post->content,
                'is_solution' => $post->is_solution,
                'created_at' => $post->created_at,
                'updated_at' => $post->updated_at,
            ],
            'relationships' => [
                'thread' => ['data' => ['type' => 'threads', 'id' => (string)$post->thread_id]],
                'author' => ['data' => ['type' => 'users', 'id' => (string)$post->user_id]],
            ],
        ];
    }

    public static function collection(array $posts): array
    {
        return array_map([self::class, 'toArray'], $posts);
    }
}
