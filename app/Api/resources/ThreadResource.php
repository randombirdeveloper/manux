<?php

declare(strict_types=1);

namespace App\Api\resources;

use App\Domain\Entities\Thread;

class ThreadResource
{
    public static function toArray(Thread $thread): array
    {
        return [
            'type' => 'threads',
            'id' => (string)$thread->id,
            'attributes' => [
                'title' => $thread->title,
                'slug' => $thread->slug,
                'content' => property_exists($thread, 'content') ? $thread->content : '',
                'views' => $thread->views,
                'is_pinned' => $thread->is_pinned ?? false,
                'is_locked' => $thread->is_locked ?? false,
                'created_at' => $thread->created_at,
                'updated_at' => $thread->updated_at,
            ],
            'relationships' => [
                'category' => ['data' => ['type' => 'categories', 'id' => (string)$thread->category_id]],
                'author' => ['data' => ['type' => 'users', 'id' => (string)$thread->user_id]],
            ],
        ];
    }

    public static function collection(array $threads): array
    {
        return array_map([self::class, 'toArray'], $threads);
    }
}
