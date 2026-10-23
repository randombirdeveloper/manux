<?php

declare(strict_types=1);

namespace App\Modules\Moderation\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Enums\UserStatus;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Security\AuditLoggerInterface;
use Throwable;

final class SpamCleanerService
{
    private array $snapshots = [];
    private array $bannedIps = [];

    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?AuditLoggerInterface $audit = null,
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function cleanSpammer(
        User $targetUser,
        int $moderatorId,
        array $userThreads = [],
        array $userPosts = [],
        ?string $ipAddress = null,
        string $tenantId = 'default'
    ): array {
        $targetId = (int)($targetUser->id ?? 0);
        $now = date('Y-m-d H:i:s');

        $previousStatus = $targetUser->status;
        $previousSignature = $targetUser->signature;

        $deletedThreadIds = [];
        foreach ($userThreads as $thread) {
            if (!$thread instanceof Thread || $thread->user_id !== $targetId || $thread->deleted_at !== null) {
                continue;
            }
            $thread->deleted_at = $now;
            $thread->is_locked = true;
            $this->threads?->save($thread);
            if ($thread->id !== null) {
                $deletedThreadIds[] = $thread->id;
            }
        }

        $deletedPostIds = [];
        foreach ($userPosts as $post) {
            if (!$post instanceof Post || $post->user_id !== $targetId || $post->deleted_at !== null) {
                continue;
            }
            $post->deleted_at = $now;
            $this->posts?->save($post);
            if ($post->id !== null) {
                $deletedPostIds[] = $post->id;
            }
        }

        $targetUser->setStatus(UserStatus::BANNED);
        $targetUser->signature = null;
        $targetUser->updated_at = $now;
        $this->users?->save($targetUser);

        if ($ipAddress !== null && trim($ipAddress) !== '') {
            $this->bannedIps[$targetId] = trim($ipAddress);
        }

        $snapshot = [
            'target_user_id' => $targetId,
            'moderator_id' => $moderatorId,
            'previous_status' => $previousStatus,
            'previous_signature' => $previousSignature,
            'deleted_thread_ids' => $deletedThreadIds,
            'deleted_post_ids' => $deletedPostIds,
            'banned_ip' => $this->bannedIps[$targetId] ?? null,
            'cleaned_at' => $now,
            'restored_at' => null,
        ];
        $this->snapshots[$targetId] = $snapshot;

        if ($this->entityStore !== null) {
            try {
                $writeQb = $this->entityStore->query('spam_cleaner_logs');
                if ($writeQb instanceof \App\Database\Query\QueryBuilder) {
                    $writeQb->insert([
                        'target_user_id' => $targetId,
                        'moderator_id' => $moderatorId,
                        'previous_status' => (int)$previousStatus,
                        'deleted_thread_ids_json' => json_encode($deletedThreadIds) ?: '[]',
                        'deleted_post_ids_json' => json_encode($deletedPostIds) ?: '[]',
                        'restored_at' => null,
                        'tenant_id' => $tenantId,
                        'created_at' => $now,
                    ]);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $this->audit?->log('moderation.spam_cleaner_executed', $moderatorId, $snapshot);

        return $snapshot;
    }

    public function undoSpamClean(
        User $targetUser,
        int $moderatorId,
        array $threads = [],
        array $posts = [],
        string $tenantId = 'default'
    ): array {
        $targetId = (int)($targetUser->id ?? 0);
        $snapshot = $this->snapshots[$targetId] ?? null;

        if ($snapshot === null && $this->entityStore !== null) {
            try {
                $row = $this->entityStore->query('spam_cleaner_logs')
                    ->where('target_user_id', $targetId)->where('tenant_id', $tenantId)
                    ->whereNull('restored_at')->orderBy('id', 'DESC')->first();
                if ($row !== null) {
                    $d = is_object($row) ? get_object_vars($row) : $row;
                    $snapshot = [
                        'target_user_id' => $targetId,
                        'moderator_id' => (int)($d['moderator_id'] ?? 0),
                        'previous_status' => (int)($d['previous_status'] ?? UserStatus::ACTIVE->value),
                        'previous_signature' => null,
                        'deleted_thread_ids' => json_decode((string)($d['deleted_thread_ids_json'] ?? '[]'), true) ?: [],
                        'deleted_post_ids' => json_decode((string)($d['deleted_post_ids_json'] ?? '[]'), true) ?: [],
                        'restored_at' => $d['restored_at'] ?? null,
                    ];
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        if ($snapshot === null || $snapshot['restored_at'] !== null) {
            return ['restored' => false, 'restored_thread_ids' => [], 'restored_post_ids' => []];
        }

        $now = date('Y-m-d H:i:s');
        $targetUser->setStatus((int)$snapshot['previous_status']);
        $targetUser->signature = $snapshot['previous_signature'];
        $targetUser->updated_at = $now;
        $this->users?->save($targetUser);
        unset($this->bannedIps[$targetId]);

        $threadIdsToRestore = array_map('intval', (array)$snapshot['deleted_thread_ids']);
        $restoredThreadIds = [];
        foreach ($threads as $thread) {
            if ($thread instanceof Thread && $thread->id !== null && in_array((int)$thread->id, $threadIdsToRestore, true)) {
                $thread->deleted_at = null;
                $thread->is_locked = false;
                $this->threads?->save($thread);
                $restoredThreadIds[] = $thread->id;
            }
        }

        $postIdsToRestore = array_map('intval', (array)$snapshot['deleted_post_ids']);
        $restoredPostIds = [];
        foreach ($posts as $post) {
            if ($post instanceof Post && $post->id !== null && in_array((int)$post->id, $postIdsToRestore, true)) {
                $post->deleted_at = null;
                $this->posts?->save($post);
                $restoredPostIds[] = $post->id;
            }
        }

        if (isset($this->snapshots[$targetId])) {
            $this->snapshots[$targetId]['restored_at'] = $now;
        }
        if ($this->entityStore !== null) {
            try {
                $updQb = $this->entityStore->query('spam_cleaner_logs');
                if ($updQb instanceof \App\Database\Query\QueryBuilder) {
                    $updQb->where('target_user_id', $targetId)->where('tenant_id', $tenantId)
                        ->whereNull('restored_at')->update(['restored_at' => $now]);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $this->audit?->log('moderation.spam_cleaner_undone', $moderatorId, [
            'target_user_id' => $targetId,
            'restored_thread_ids' => $restoredThreadIds,
            'restored_post_ids' => $restoredPostIds,
        ]);

        return [
            'restored' => true,
            'restored_thread_ids' => $restoredThreadIds,
            'restored_post_ids' => $restoredPostIds,
        ];
    }

    public function isIpBanned(string $ipAddress): bool
    {
        return in_array(trim($ipAddress), $this->bannedIps, true);
    }
}
