<?php

declare(strict_types=1);

namespace App\Application\Moderation;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Domain\Enums\SystemCapability;

final class UserModerationPermissionValidator
{
    public function __construct(
        private readonly PrincipalAuthorizationInterface $auth,
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?RoleRepositoryInterface $roles = null,
        private readonly ?ThreadRepositoryInterface $threads = null
    ) {
    }

    public function isSuperAdmin(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        return $this->auth->hasCapability($userId, SystemCapability::ROOT);
    }

    public function isTargetProtected(int $targetUserId): bool
    {
        if ($targetUserId <= 0) {
            return false;
        }

        if ($this->auth->hasCapability($targetUserId, SystemCapability::PROTECTED)
            || $this->auth->hasCapability($targetUserId, SystemCapability::ROOT)) {
            return true;
        }

        $user = $this->users?->find($targetUserId);
        if ($user instanceof User) {
            $roleId = (int)($user->role_id ?? 0);
            if ($roleId > 0 && ($this->auth->roleHasCapability($roleId, SystemCapability::PROTECTED) || $this->auth->roleHasCapability($roleId, SystemCapability::ROOT))) {
                return true;
            }
        }

        return false;
    }

    public function canBanUser(
        int $moderatorId,
        int $targetUserId,
        string $scope,
        ?int $categoryId,
        bool $hasGlobalScope,
        array $moderatedCategoryIds,
        callable $canModerateCategory
    ): bool {
        if ($moderatorId === $targetUserId) {
            return false;
        }

        $isSuperAdmin = $this->isSuperAdmin($moderatorId);

        if ($this->isTargetProtected($targetUserId) && !$isSuperAdmin) {
            return false;
        }

        if ($scope === 'site') {
            $hasSiteBanPerm = $this->auth->allows($moderatorId, SystemCapability::MODERATION_BAN_SITE) || $isSuperAdmin;
            if (!$hasSiteBanPerm) {
                return false;
            }

            if ($hasGlobalScope || $isSuperAdmin) {
                return true;
            }

            return $this->userHasContentInCategories($targetUserId, $moderatedCategoryIds);
        }

        if ($scope === 'category') {
            if ($categoryId === null || $categoryId <= 0) {
                return false;
            }

            $hasCatBanPerm = $this->auth->allows($moderatorId, SystemCapability::MODERATION_BAN_CATEGORY) || $isSuperAdmin;
            if (!$hasCatBanPerm) {
                return false;
            }

            return (bool)$canModerateCategory($moderatorId, $categoryId);
        }

        return false;
    }

    public function canWarnUser(int $moderatorId, int $targetUserId): bool
    {
        if ($moderatorId === $targetUserId) {
            return false;
        }

        $isSuperAdmin = $this->isSuperAdmin($moderatorId);

        if ($this->isTargetProtected($targetUserId) && !$isSuperAdmin) {
            return false;
        }

        return $this->auth->allows($moderatorId, SystemCapability::MODERATION_WARN_USER) || $isSuperAdmin;
    }

    public function userHasContentInCategories(int $userId, array $categoryIds): bool
    {
        if (empty($categoryIds)) {
            return false;
        }

        foreach ($categoryIds as $catId) {
            $threads = $this->threads?->count(['user_id' => $userId, 'category_id' => $catId]) ?? 0;
            if ($threads > 0) {
                return true;
            }
        }

        return false;
    }

    public function canAssignRole(int $userId, int $roleId): bool
    {
        if ($this->isSuperAdmin($userId)) {
            return true;
        }

        if ($this->auth->roleHasCapability($roleId, SystemCapability::ROOT)
            || $this->auth->roleHasCapability($roleId, SystemCapability::PROTECTED)) {
            return false;
        }

        return true;
    }
}
