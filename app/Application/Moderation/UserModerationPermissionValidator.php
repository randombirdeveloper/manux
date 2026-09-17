<?php

declare(strict_types=1);

namespace App\Application\Moderation;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Repositories\RoleRepositoryInterface;
use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;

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
        if ($userId === 1) {
            return true;
        }

        $user = $this->users?->find($userId);
        if (!$user instanceof User) {
            return false;
        }

        if ($user->role === 'super_admin' || $user->role === 'admin') {
            return true;
        }

        if ($user->role_id > 0) {
            $role = $this->roles?->find((int)$user->role_id);
            if ($role instanceof Role && ($role->code === 'super_admin' || $role->slug === 'super_admin' || $role->id === 1)) {
                return true;
            }
        }

        return false;
    }

    public function isTargetProtected(int $targetUserId): bool
    {
        $targetUser = $this->users?->find($targetUserId);
        if (!$targetUser instanceof User) {
            return false;
        }

        if ($targetUser->role === 'super_admin' || $targetUser->role === 'admin' || $targetUser->role === 'administrator') {
            return true;
        }

        if ($targetUser->role === 'moderator') {
            return true;
        }

        if ($targetUser->role_id > 0) {
            $role = $this->roles?->find((int)$targetUser->role_id);
            if ($role instanceof Role) {
                $code = (string)($role->code ?? $role->slug);
                if (in_array($code, ['super_admin', 'admin', 'administrator', 'moderator'], true)) {
                    return true;
                }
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
            $hasSiteBanPerm = $this->auth->allows($moderatorId, 'moderation.ban_site') || $isSuperAdmin;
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

            $hasCatBanPerm = $this->auth->allows($moderatorId, 'moderation.ban_category') || $isSuperAdmin;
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

        return $this->auth->allows($moderatorId, 'moderation.warn_user') || $isSuperAdmin;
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
}
