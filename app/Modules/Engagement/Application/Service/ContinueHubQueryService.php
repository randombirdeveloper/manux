<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\Query\QueryBuilder;

class ContinueHubQueryService
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
    }

    public function getContinueHubData(int $userId, string $tenantId = 'default'): array
    {
        if ($userId <= 0) {
            return [
                'in_progress_reads' => [],
                'followed_updates' => [],
                'active_drafts' => [],
                'unanswered_topics' => [],
            ];
        }

        return [
            'in_progress_reads' => $this->getInProgressReads($userId, $tenantId),
            'followed_updates' => $this->getFollowedUpdates($userId, $tenantId),
            'active_drafts' => $this->getActiveDrafts($userId, $tenantId),
            'unanswered_topics' => $this->getUnansweredTopics($userId, $tenantId),
        ];
    }

    private function getInProgressReads(int $userId, string $tenantId): array
    {
        try {
            $rows = $this->em->query('read_positions', 'rp')
                ->join('threads', 't.id', '=', 'rp.thread_id', 't')
                ->select('t.id', 't.title', 't.slug', 't.views', 'rp.post_id as last_read_post_id', 'rp.updated_at')
                ->where('rp.user_id', $userId)
                ->whereNull('t.deleted_at')
                ->orderBy('rp.updated_at', 'DESC')
                ->limit(10)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (\Throwable) {
            return [];
        }
    }

    private function getFollowedUpdates(int $userId, string $tenantId): array
    {
        try {
            $rows = $this->em->query('thread_subscriptions', 'ts')
                ->join('threads', 't.id', '=', 'ts.thread_id', 't')
                ->select('t.id', 't.title', 't.slug', 't.views', 't.updated_at')
                ->where('ts.user_id', $userId)
                ->whereNull('t.deleted_at')
                ->orderBy('t.updated_at', 'DESC')
                ->limit(10)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (\Throwable) {
            return [];
        }
    }

    private function getActiveDrafts(int $userId, string $tenantId): array
    {
        try {
            $rows = $this->em->query('topic_drafts')
                ->select('id', 'title', 'category_id', 'updated_at')
                ->where('user_id', $userId)
                ->where('status', 0)
                ->orderBy('updated_at', 'DESC')
                ->limit(10)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (\Throwable) {
            return [];
        }
    }

    private function getUnansweredTopics(int $userId, string $tenantId): array
    {
        try {
            $rows = $this->em->query('threads')
                ->select('id', 'title', 'slug', 'views', 'created_at')
                ->where('user_id', $userId)
                ->where('reply_count', 0)
                ->whereNull('deleted_at')
                ->orderBy('created_at', 'DESC')
                ->limit(10)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (\Throwable) {
            return [];
        }
    }
}
