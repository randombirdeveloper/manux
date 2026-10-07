<?php

declare(strict_types=1);

namespace App\Application\Moderation;

use App\Domain\Entities\UserBan;
use App\Domain\Repositories\UserBanRepositoryInterface;
use App\Security\AuditLoggerInterface;

final class BanEnforcementService
{
    public function __construct(
        private readonly UserBanRepositoryInterface $banRepository,
        private readonly ModerationPermissionService $permissions,
        private readonly ?AuditLoggerInterface $auditLogger = null
    ) {
    }

    public function isSiteBanned(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $ban = $this->banRepository->findActiveSiteBan($userId);
        return $ban instanceof UserBan && $ban->isActive();
    }

    public function getActiveSiteBan(int $userId): ?UserBan
    {
        if ($userId <= 0) {
            return null;
        }

        $ban = $this->banRepository->findActiveSiteBan($userId);
        return ($ban instanceof UserBan && $ban->isActive()) ? $ban : null;
    }

    public function isCategoryBanned(int $userId, int $categoryId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        if ($this->isSiteBanned($userId)) {
            return true;
        }

        $ban = $this->banRepository->findActiveCategoryBan($userId, $categoryId);
        return $ban instanceof UserBan && $ban->isActive();
    }

    public function getActiveCategoryBan(int $userId, int $categoryId): ?UserBan
    {
        if ($userId <= 0) {
            return null;
        }

        $ban = $this->banRepository->findActiveCategoryBan($userId, $categoryId);
        return ($ban instanceof UserBan && $ban->isActive()) ? $ban : null;
    }

    public function banUser(
        int $moderatorId,
        int $targetUserId,
        string $scope,
        string $reason,
        ?string $expiresAt = null,
        ?int $categoryId = null
    ): UserBan {
        if (!$this->permissions->canBanUser($moderatorId, $targetUserId, $scope, $categoryId)) {
            throw new \DomainException(__('moderation.ban_unauthorized'));
        }

        $ban = new UserBan();
        $ban->user_id = $targetUserId;
        $ban->banned_by = $moderatorId;
        $ban->scope = $scope === UserBan::SCOPE_CATEGORY ? UserBan::SCOPE_CATEGORY : UserBan::SCOPE_SITE;
        $ban->category_id = $ban->scope === UserBan::SCOPE_CATEGORY ? $categoryId : null;
        $ban->reason = $reason;
        $ban->expires_at = $expiresAt;
        $ban->created_at = date('Y-m-d H:i:s');

        $this->banRepository->save($ban);

        if ($this->auditLogger !== null) {
            $this->auditLogger->log('user.banned', $moderatorId, [
                'target_user_id' => $targetUserId,
                'scope' => $ban->scope,
                'category_id' => $ban->category_id,
                'reason' => $reason,
                'expires_at' => $expiresAt,
            ]);
        }

        return $ban;
    }

    public function revokeBan(int $banId, int $moderatorId, ?string $reason = null): bool
    {
        $ban = $this->banRepository->find($banId);
        if (!$ban instanceof UserBan || !$ban->isActive()) {
            return false;
        }

        $ban->revoked_at = date('Y-m-d H:i:s');
        $ban->revoked_by = $moderatorId;
        $ban->revocation_reason = $reason;

        $this->banRepository->save($ban);

        if ($this->auditLogger !== null) {
            $this->auditLogger->log('user.ban_revoked', $moderatorId, [
                'ban_id' => $banId,
                'target_user_id' => $ban->user_id,
                'reason' => $reason,
            ]);
        }

        return true;
    }
}
