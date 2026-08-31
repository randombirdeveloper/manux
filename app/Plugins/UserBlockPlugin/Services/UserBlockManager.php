<?php

declare(strict_types=1);

namespace App\Plugins\UserBlockPlugin\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Exceptions\ValidationException;
use App\Plugins\UserBlockPlugin\Entities\UserBlock;
use App\Settings\SettingsSchemaManager;
use PDO;

final class UserBlockManager
{
    private Connection $connection;
    private SettingsSchemaManager $settings;

    public function __construct(
        Connection|EntityStoreInterface|null $connectionOrEm = null,
        ?Connection $connection = null,
        ?SettingsSchemaManager $settings = null
    ) {
        if ($connectionOrEm instanceof Connection) {
            $this->connection = $connectionOrEm;
        } elseif ($connection !== null) {
            $this->connection = $connection;
        } elseif ($connectionOrEm instanceof EntityStoreInterface && method_exists($connectionOrEm, 'getConnection')) {
            $this->connection = $connectionOrEm->getConnection();
        } else {
            $this->connection = function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection();
        }
        $this->settings = $settings ?? new SettingsSchemaManager();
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

        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `user_blocks` WHERE `blocker_id` = ? AND `blocked_id` = ?");
        if ($stmt !== false) {
            $stmt->execute([$blockerId, $blockedId]);
            if (((int)$stmt->fetchColumn()) > 0) {
                return true;
            }
        }

        $insStmt = $pdo->prepare("INSERT INTO `user_blocks` (`blocker_id`, `blocked_id`, `created_at`) VALUES (?, ?, ?)");
        if ($insStmt !== false) {
            $insStmt->execute([$blockerId, $blockedId, date('Y-m-d H:i:s')]);
        }

        return true;
    }

    public function unblockUser(int $blockerId, int $blockedId): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("DELETE FROM `user_blocks` WHERE `blocker_id` = ? AND `blocked_id` = ?");
        if ($stmt === false) {
            return false;
        }
        $stmt->execute([$blockerId, $blockedId]);
        return $stmt->rowCount() > 0;
    }

    public function isBlocked(int $userIdA, int $userIdB): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `user_blocks` WHERE (`blocker_id` = ? AND `blocked_id` = ?) OR (`blocker_id` = ? AND `blocked_id` = ?)");
        if ($stmt === false) {
            return false;
        }
        $stmt->execute([$userIdA, $userIdB, $userIdB, $userIdA]);
        return ((int)$stmt->fetchColumn()) > 0;
    }

    public function isBlockedBy(int $blockerId, int $targetId): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `user_blocks` WHERE `blocker_id` = ? AND `blocked_id` = ?");
        if ($stmt === false) {
            return false;
        }
        $stmt->execute([$blockerId, $targetId]);
        return ((int)$stmt->fetchColumn()) > 0;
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
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT `blocked_id` FROM `user_blocks` WHERE `blocker_id` = ?");
        if ($stmt === false) {
            return [];
        }
        $stmt->execute([$userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getBlockCount(int $userId): int
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `user_blocks` WHERE `blocker_id` = ?");
        if ($stmt === false) {
            return 0;
        }
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public function getMaxBlocksForRole(int $roleId): int
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT `max_blocks` FROM `block_role_limits` WHERE `role_id` = ?");
        if ($stmt === false) {
            return 50;
        }
        $stmt->execute([$roleId]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (int)$val : 50;
    }

    public function setMaxBlocksForRole(int $roleId, int $maxBlocks): void
    {
        $pdo = $this->connection->getPdo();
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM `block_role_limits` WHERE `role_id` = ?");
        if ($checkStmt === false) {
            return;
        }
        $checkStmt->execute([$roleId]);
        if (((int)$checkStmt->fetchColumn()) > 0) {
            $stmt = $pdo->prepare("UPDATE `block_role_limits` SET `max_blocks` = ? WHERE `role_id` = ?");
            if ($stmt !== false) {
                $stmt->execute([$maxBlocks, $roleId]);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO `block_role_limits` (`role_id`, `max_blocks`) VALUES (?, ?)");
            if ($stmt !== false) {
                $stmt->execute([$roleId, $maxBlocks]);
            }
        }
    }
}
