<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\EntityManager;
use App\Domain\Entities\BlockRoleLimit;
use App\Domain\Entities\UserBlock;
use App\Domain\Repositories\UserBlockRepositoryInterface as LegacyUserBlockRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\UserBlockRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\UserBlockRepositoryInterface as ModerationUserBlockRepositoryInterface;

class DatabaseUserBlockRepository implements UserBlockRepositoryInterface, ModerationUserBlockRepositoryInterface, LegacyUserBlockRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        if ($entityStore !== null) {
            $this->entityStore = $entityStore;
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function isBlocked(int $blockerId, int $blockedId): bool
    {
        return $this->entityStore->exists(UserBlock::class, [
            'blocker_id' => $blockerId,
            'blocked_id' => $blockedId,
        ]);
    }

    public function findBlocksByUser(int $blockerId): array
    {
        return $this->entityStore->findBy(UserBlock::class, ['blocker_id' => $blockerId]);
    }

    public function block(int $blockerId, int $blockedId): object
    {
        $existing = $this->entityStore->findOneBy(UserBlock::class, [
            'blocker_id' => $blockerId,
            'blocked_id' => $blockedId,
        ]);

        if ($existing instanceof UserBlock) {
            return $existing;
        }

        $block = new UserBlock();
        $block->blocker_id = $blockerId;
        $block->blocked_id = $blockedId;
        $block->created_at = date('Y-m-d H:i:s');
        $this->entityStore->save($block);

        return $block;
    }

    public function unblock(int $blockerId, int $blockedId): void
    {
        $this->entityStore->deleteWhere(UserBlock::class, [
            'blocker_id' => $blockerId,
            'blocked_id' => $blockedId,
        ]);
    }

    public function getBlockedUserIds(int $userId): array
    {
        $blocks = $this->findBlocksByUser($userId);
        return array_map(static fn (UserBlock $b): int => (int)$b->blocked_id, $blocks);
    }

    public function getBlockCount(int $userId): int
    {
        return count($this->findBlocksByUser($userId));
    }

    public function getMaxBlocksForRole(int $roleId): int
    {
        $limit = $this->entityStore->findOneBy(BlockRoleLimit::class, ['role_id' => $roleId]);
        return $limit instanceof BlockRoleLimit ? (int)$limit->max_blocks : 50;
    }

    public function setMaxBlocksForRole(int $roleId, int $maxBlocks): void
    {
        $limit = $this->entityStore->findOneBy(BlockRoleLimit::class, ['role_id' => $roleId]);
        if ($limit instanceof BlockRoleLimit) {
            $limit->max_blocks = $maxBlocks;
            $this->entityStore->save($limit);
        } else {
            $newLimit = new BlockRoleLimit();
            $newLimit->role_id = $roleId;
            $newLimit->max_blocks = $maxBlocks;
            $this->entityStore->save($newLimit);
        }
    }
}
