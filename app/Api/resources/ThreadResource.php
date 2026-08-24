<?php

declare(strict_types=1);

namespace App\Api\resources;

use App\Domain\Entities\Thread;

class ThreadResource
{
    public static function toArray(Thread $thread): array
    {
        return [
            'id' => $thread->id,
            'title' => $thread->title,
            'slug' => $thread->slug,
            'content' => $thread->content ?? '',
            'category_id' => $thread->category_id,
            'user_id' => $thread->user_id,
            'is_locked' => (bool)$thread->is_locked,
            'is_pinned' => (bool)$thread->is_pinned,
            'view_count' => $thread->view_count ?? 0,
            'post_count' => $thread->post_count ?? 0,
            'created_at' => $thread->created_at,
            'updated_at' => $thread->updated_at,
        ];
    }

    public static function collection(array $threads): array
    {
        return array_map(fn(Thread $t) => self::toArray($t), $threads);
    }
}

