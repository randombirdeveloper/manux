<?php

declare(strict_types=1);

namespace App\Modules\Operations\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Security\AuditLoggerInterface;
use Throwable;

final class AdminBatchUpdateService
{
    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?AuditLoggerInterface $audit = null,
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function filterThreads(array $threads, array $criteria): array
    {
        return array_values(array_filter($threads, static function (mixed $t) use ($criteria): bool {
            if (!$t instanceof Thread || $t->deleted_at !== null) {
                return false;
            }
            if (isset($criteria['category_id']) && $t->category_id !== (int)$criteria['category_id']) {
                return false;
            }
            if (isset($criteria['author_id']) && $t->user_id !== (int)$criteria['author_id']) {
                return false;
            }
            if (isset($criteria['prefix_id']) && (int)($t->prefix_id ?? 0) !== (int)$criteria['prefix_id']) {
                return false;
            }
            if (isset($criteria['thread_type']) && $t->thread_type !== (string)$criteria['thread_type']) {
                return false;
            }
            if (isset($criteria['is_locked']) && $t->is_locked !== (bool)$criteria['is_locked']) {
                return false;
            }
            if (isset($criteria['is_pinned']) && $t->is_pinned !== (bool)$criteria['is_pinned']) {
                return false;
            }
            if (isset($criteria['is_solved']) && $t->is_solved !== (bool)$criteria['is_solved']) {
                return false;
            }
            if (isset($criteria['min_replies']) && (int)($t->reply_count ?? 0) < (int)$criteria['min_replies']) {
                return false;
            }
            if (isset($criteria['max_replies']) && (int)($t->reply_count ?? 0) > (int)$criteria['max_replies']) {
                return false;
            }
            if (isset($criteria['min_views']) && (int)$t->views < (int)$criteria['min_views']) {
                return false;
            }
            if (isset($criteria['created_after']) && $t->created_at < (string)$criteria['created_after']) {
                return false;
            }
            if (isset($criteria['created_before']) && $t->created_at > (string)$criteria['created_before']) {
                return false;
            }
            return true;
        }));
    }

    public function previewThreadBatch(array $threads, array $criteria, int $sampleLimit = 10): array
    {
        $matched = $this->filterThreads($threads, $criteria);
        $ids = [];
        $samples = [];

        foreach ($matched as $thread) {
            if ($thread->id !== null) {
                $ids[] = (int)$thread->id;
            }
            if (count($samples) < max(1, $sampleLimit)) {
                $samples[] = [
                    'id' => $thread->id,
                    'title' => $thread->title,
                    'category_id' => $thread->category_id,
                    'thread_type' => $thread->thread_type,
                ];
            }
        }

        return [
            'matched_count' => count($matched),
            'matched_ids' => $ids,
            'samples' => $samples,
        ];
    }

    public function batchUpdateThreads(
        array $threads,
        array $criteria,
        array $actions,
        int $actorId = 0
    ): array {
        $matched = $this->filterThreads($threads, $criteria);
        $updatedIds = [];
        $now = date('Y-m-d H:i:s');

        foreach ($matched as $thread) {
            if (isset($actions['move_category_id']) && (int)$actions['move_category_id'] > 0) {
                $thread->category_id = (int)$actions['move_category_id'];
            }
            if (array_key_exists('set_prefix_id', $actions)) {
                $thread->prefix_id = $actions['set_prefix_id'] !== null ? (int)$actions['set_prefix_id'] : null;
            }
            if (isset($actions['set_thread_type']) && is_string($actions['set_thread_type'])) {
                $thread->thread_type = $actions['set_thread_type'];
            }
            if (isset($actions['lock'])) {
                $thread->is_locked = (bool)$actions['lock'];
            }
            if (isset($actions['pin'])) {
                $thread->is_pinned = (bool)$actions['pin'];
            }
            if (!empty($actions['soft_delete'])) {
                $thread->deleted_at = $now;
            }

            $thread->updated_at = $now;
            $this->threads?->save($thread);
            if ($thread->id !== null) {
                $updatedIds[] = $thread->id;
            }
        }

        if (!empty($updatedIds)) {
            $this->audit?->log('admin.batch_update_threads', $actorId, [
                'criteria' => $criteria,
                'actions' => $actions,
                'affected_count' => count($updatedIds),
            ]);
        }

        return [
            'matched_count' => count($matched),
            'updated_ids' => $updatedIds,
        ];
    }

    public function executeDatabaseThreadBatch(
        array $criteria,
        array $actions,
        int $batchSize = 200,
        int $afterId = 0,
        int $actorId = 0,
        string $tenantId = 'default'
    ): array {
        if ($this->entityStore === null) {
            return ['matched_count' => 0, 'updated_ids' => [], 'next_cursor' => $afterId, 'has_more' => false];
        }
        $limit = max(1, min(1000, $batchSize));
        try {
            $rows = $this->entityStore->query('threads', 't')
                ->select('t.*')->where('t.id', '>', max(0, $afterId))
                ->where('t.tenant_id', $tenantId)->whereNull('t.deleted_at')
                ->orderBy('t.id', 'ASC')->limit($limit)->get();
            if (empty($rows)) {
                return ['matched_count' => 0, 'updated_ids' => [], 'next_cursor' => $afterId, 'has_more' => false];
            }
            $entities = [];
            $lastId = $afterId;
            foreach ($rows as $r) {
                $t = new Thread(is_object($r) ? get_object_vars($r) : $r);
                if ($t->id !== null) {
                    $lastId = (int)$t->id;
                }
                $entities[] = $t;
            }
            $res = $this->batchUpdateThreads($entities, $criteria, $actions, $actorId);
            foreach ($entities as $e) {
                if ($e->id !== null && in_array($e->id, $res['updated_ids'], true)) {
                    $this->entityStore->save($e);
                }
            }
            $res['next_cursor'] = $lastId;
            $res['has_more'] = count($rows) >= $limit;
            return $res;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return ['matched_count' => 0, 'updated_ids' => [], 'next_cursor' => $afterId, 'has_more' => false];
        }
    }

    public function filterUsers(array $users, array $criteria): array
    {
        return array_values(array_filter($users, static function (mixed $u) use ($criteria): bool {
            if (!$u instanceof User || $u->deleted_at !== null) {
                return false;
            }
            if (isset($criteria['role_id']) && $u->role_id !== (int)$criteria['role_id']) {
                return false;
            }
            if (isset($criteria['secondary_role_id']) && !in_array((int)$criteria['secondary_role_id'], $u->getSecondaryRoleIds(), true)) {
                return false;
            }
            if (isset($criteria['min_posts']) && (int)($u->post_count ?? 0) < (int)$criteria['min_posts']) {
                return false;
            }
            if (isset($criteria['max_posts']) && (int)($u->post_count ?? 0) > (int)$criteria['max_posts']) {
                return false;
            }
            return true;
        }));
    }

    public function batchUpdateUsers(
        array $users,
        array $criteria,
        array $actions,
        int $actorId = 0
    ): array {
        $matched = $this->filterUsers($users, $criteria);
        $updatedIds = [];
        $now = date('Y-m-d H:i:s');

        foreach ($matched as $user) {
            if (isset($actions['set_primary_role_id']) && (int)$actions['set_primary_role_id'] > 0) {
                $user->role_id = (int)$actions['set_primary_role_id'];
            }
            if (isset($actions['add_secondary_role_id']) && (int)$actions['add_secondary_role_id'] > 0) {
                $user->addSecondaryRoleId((int)$actions['add_secondary_role_id']);
            }
            if (isset($actions['remove_secondary_role_id']) && (int)$actions['remove_secondary_role_id'] > 0) {
                $user->removeSecondaryRoleId((int)$actions['remove_secondary_role_id']);
            }
            if (isset($actions['set_status'])) {
                $user->setStatus((int)$actions['set_status']);
            }

            $user->updated_at = $now;
            $this->users?->save($user);
            if ($user->id !== null) {
                $updatedIds[] = $user->id;
            }
        }

        if (!empty($updatedIds)) {
            $this->audit?->log('admin.batch_update_users', $actorId, [
                'criteria' => $criteria,
                'actions' => $actions,
                'affected_count' => count($updatedIds),
            ]);
        }

        return [
            'matched_count' => count($matched),
            'updated_ids' => $updatedIds,
        ];
    }
}
