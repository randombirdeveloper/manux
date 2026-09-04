<?php

declare(strict_types=1);

namespace App\Plugins\UserBlockPlugin\Services;

use App\Exceptions\ValidationException;
use App\Modules\Engagement\Domain\Repository\UserBlockRepositoryInterface;
use App\Settings\SettingsSchemaManager;

final class UserBlockManager
{
    private UserBlockRepositoryInterface $repository;
    private SettingsSchemaManager $settings;

    public function __construct(
        ?UserBlockRepositoryInterface $repository = null,
        ?SettingsSchemaManager $settings = null
    ) {
        $this->repository = $repository ?? app(UserBlockRepositoryInterface::class);
        $this->settings = $settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : new SettingsSchemaManager());
    }

    public function blockUser(int $blockerId, int $blockedId, int $roleId = 2): bool
    {
        if ($blockerId === $blockedId) {
            throw new ValidationException(['blocked_id' => [__('plugins.user_block.cannot_block_self')]]);
        }

        $maxBlocks = $this->getMaxBlocksForRole($roleId);
        $currentCount = $this->getBlockCount($blockerId);

        if ($maxBlocks > 0 && $currentCount >= $maxBlocks) {
            throw new ValidationException(['limit' => [__('plugins.user_block.limit_exceeded', ['max' => $maxBlocks])]]);
        }

        if ($this->repository->isBlocked($blockerId, $blockedId)) {
            return true;
        }

        $this->repository->block($blockerId, $blockedId);
        return true;
    }

    public function unblockUser(int $blockerId, int $blockedId): bool
    {
        $wasBlocked = $this->repository->isBlocked($blockerId, $blockedId);
        $this->repository->unblock($blockerId, $blockedId);
        return $wasBlocked;
    }

    public function isBlocked(int $userIdA, int $userIdB): bool
    {
        return $this->repository->isBlocked($userIdA, $userIdB)
            || $this->repository->isBlocked($userIdB, $userIdA);
    }

    public function isBlockedBy(int $blockerId, int $targetId): bool
    {
        return $this->repository->isBlocked($blockerId, $targetId);
    }

    public function canViewProfile(int $viewerId, int $profileOwnerId): bool
    {
        if ($viewerId === $profileOwnerId || $viewerId === 0) {
            return true;
        }

        $hideProfile = (bool)$this->settings->getSetting('block_hide_profile', true);
        if (!$hideProfile) {
            return true;
        }

        return !$this->isBlockedBy($profileOwnerId, $viewerId);
    }

    public function canSendDirectMessage(int $senderId, int $recipientId): bool
    {
        if ($senderId === $recipientId) {
            return false;
        }

        $blockDms = (bool)$this->settings->getSetting('block_prevent_dms', true);
        if (!$blockDms) {
            return true;
        }

        return !$this->isBlockedBy($recipientId, $senderId);
    }

    public function canViewReplies(int $viewerId, int $authorId): bool
    {
        if ($viewerId === $authorId || $viewerId === 0) {
            return true;
        }

        $hideReplies = (bool)$this->settings->getSetting('block_hide_replies', true);
        if (!$hideReplies) {
            return true;
        }

        return !$this->isBlocked($viewerId, $authorId);
    }

    public function getBlockedUserIds(int $userId): array
    {
        return $this->repository->getBlockedUserIds($userId);
    }

    public function getBlockCount(int $userId): int
    {
        return $this->repository->getBlockCount($userId);
    }

    public function getMaxBlocksForRole(int $roleId): int
    {
        return $this->repository->getMaxBlocksForRole($roleId);
    }

    public function setMaxBlocksForRole(int $roleId, int $maxBlocks): void
    {
        $this->repository->setMaxBlocksForRole($roleId, $maxBlocks);
    }
}
