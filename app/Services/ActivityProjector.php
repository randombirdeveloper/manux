<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Entities\ActivityItem;
use App\Modules\Discovery\Domain\Repository\ActivityItemRepositoryInterface;

class ActivityProjector
{
    private ?ActivityItemRepositoryInterface $activities;

    public function __construct(?ActivityItemRepositoryInterface $activities = null)
    {
        $this->activities = $activities ?? (function_exists('app') && app()->has(ActivityItemRepositoryInterface::class) ? app(ActivityItemRepositoryInterface::class) : null);
    }

    public function projectThreadCreated(int $threadId, int $userId, string $title, ?string $tenantId = null): ?ActivityItem
    {
        if ($this->activities === null) {
            return null;
        }

        $item = new ActivityItem();
        $item->tenant_id = $tenantId ?? 'default';
        $item->user_id = $userId;
        $item->type = 'thread.created';
        $item->subject_id = $threadId;
        $item->subject_type = 'thread';
        $item->data = (string)json_encode(['title' => $title]);
        $item->visibility = 'everyone';
        $item->created_at = date('Y-m-d H:i:s');

        $this->activities->save($item);
        return $item;
    }

    public function projectPostCreated(int $postId, int $threadId, int $userId, ?string $tenantId = null): ?ActivityItem
    {
        if ($this->activities === null) {
            return null;
        }

        $item = new ActivityItem();
        $item->tenant_id = $tenantId ?? 'default';
        $item->user_id = $userId;
        $item->type = 'post.created';
        $item->subject_id = $postId;
        $item->subject_type = 'post';
        $item->data = (string)json_encode(['thread_id' => $threadId]);
        $item->visibility = 'everyone';
        $item->created_at = date('Y-m-d H:i:s');

        $this->activities->save($item);
        return $item;
    }

    public function projectBadgeEarned(int $badgeId, int $userId, string $badgeName, ?string $tenantId = null): ?ActivityItem
    {
        if ($this->activities === null) {
            return null;
        }

        $item = new ActivityItem();
        $item->tenant_id = $tenantId ?? 'default';
        $item->user_id = $userId;
        $item->type = 'badge.earned';
        $item->subject_id = $badgeId;
        $item->subject_type = 'badge';
        $item->data = (string)json_encode(['badge_name' => $badgeName]);
        $item->visibility = 'everyone';
        $item->created_at = date('Y-m-d H:i:s');

        $this->activities->save($item);
        return $item;
    }
}
