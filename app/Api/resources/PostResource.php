<?php

declare(strict_types=1);

namespace App\Api\resources;

use App\Domain\Entities\Post;

class PostResource
{
    public static function toArray(Post $post): array
    {
        return [
            'id' => $post->id,
            'thread_id' => $post->thread_id,
            'user_id' => $post->user_id,
            'content' => $post->content,
            'is_solution' => (bool)($post->is_solution ?? false),
            'like_count' => $post->like_count ?? 0,
            'created_at' => $post->created_at,
            'updated_at' => $post->updated_at,
        ];
    }

    public static function collection(array $posts): array
    {
        return array_map(fn(Post $p) => self::toArray($p), $posts);
    }
}

