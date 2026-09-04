<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

interface UserBlockRepositoryInterface
{
    public function isBlocked(int $blockerId, int $blockedId): bool;

    public function findBlocksByUser(int $blockerId): array;

    public function block(int $blockerId, int $blockedId): object;

    public function unblock(int $blockerId, int $blockedId): void;

    public function getBlockedUserIds(int $userId): array;

    public function getBlockCount(int $userId): int;

    public function getMaxBlocksForRole(int $roleId): int;

    public function setMaxBlocksForRole(int $roleId, int $maxBlocks): void;
}
