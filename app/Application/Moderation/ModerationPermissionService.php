<?php

declare(strict_types=1);

namespace App\Application\Moderation;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\CategoryModeratorRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

class ModerationPermissionService
{
    private CategoryModerationResolver $categoryResolver;
    private UserModerationPermissionValidator $userValidator;

    public function __construct(
        private readonly PrincipalAuthorizationInterface $auth,
        private readonly CategoryModeratorRepositoryInterface $categoryModerators,
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?RoleRepositoryInterface $roles = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?ThreadPrefixRepositoryInterface $prefixes = null,
        ?CategoryModerationResolver $categoryResolver = null,
        ?UserModerationPermissionValidator $userValidator = null
    ) {
        $resolvedUsers = $users ?? (function_exists('app') && app()->has(UserRepositoryInterface::class) ? app(UserRepositoryInterface::class) : null);
        $resolvedRoles = $roles ?? (function_exists('app') && app()->has(RoleRepositoryInterface::class) ? app(RoleRepositoryInterface::class) : null);
        $resolvedCategories = $categories ?? (function_exists('app') && app()->has(CategoryRepositoryInterface::class) ? app(CategoryRepositoryInterface::class) : null);
        $resolvedThreads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);

        $this->categoryResolver = $categoryResolver ?? new CategoryModerationResolver($categoryModerators, $resolvedCategories);
        $this->userValidator = $userValidator ?? new UserModerationPermissionValidator($auth, $resolvedUsers, $resolvedRoles, $resolvedThreads);
    }

    public function isSuperAdmin(int $userId): bool
    {
        return $this->userValidator->isSuperAdmin($userId);
    }

    public function canAccessPanel(int $userId): bool
    {
        if ($this->isSuperAdmin($userId)) {
            return true;
        }

        return $this->auth->allows($userId, \App\Domain\Enums\SystemCapability::MODERATION_PANEL_ACCESS);
    }

    public function hasGlobalScope(int $userId): bool
    {
        if ($this->isSuperAdmin($userId)) {
            return true;
        }

        return $this->auth->allows($userId, \App\Domain\Enums\SystemCapability::MODERATION_GLOBAL);
    }

    public function canModerateCategory(int $userId, int $categoryId): bool
    {
        return $this->categoryResolver->canModerateCategory($userId, $categoryId, $this->hasGlobalScope($userId));
    }

    public function getModeratedCategoryIds(int $userId): array
    {
        return $this->categoryResolver->getModeratedCategoryIds($userId, $this->hasGlobalScope($userId));
    }

    public function canMoveThread(int $userId, int $sourceCategoryId, int $targetCategoryId): bool
    {
        if (!$this->auth->allows($userId, \App\Domain\Enums\SystemCapability::MODERATION_MOVE_THREAD) && !$this->isSuperAdmin($userId)) {
            return false;
        }

        return $this->canModerateCategory($userId, $sourceCategoryId)
            && $this->canModerateCategory($userId, $targetCategoryId);
    }

    public function canEditThread(int $moderatorId, int $threadId): bool
    {
        return $this->validateThreadAction($moderatorId, $threadId, 'edit_thread');
    }

    public function canDeleteThread(int $moderatorId, int $threadId): bool
    {
        return $this->validateThreadAction($moderatorId, $threadId, 'delete_thread');
    }

    public function canEditPost(int $moderatorId, int $postId): bool
    {
        return $this->validatePostAction($moderatorId, $postId, 'edit_post');
    }

    public function canDeletePost(int $moderatorId, int $postId): bool
    {
        return $this->validatePostAction($moderatorId, $postId, 'delete_post');
    }

    public function isPrefixValidForCategory(?int $prefixId, int $categoryId): bool
    {
        if ($prefixId === null || $prefixId <= 0) {
            return true;
        }

        if ($this->prefixes === null) {
            return true;
        }

        $assignedCategories = $this->prefixes->getCategoryIds($prefixId);
        if (empty($assignedCategories)) {
            return true;
        }

        return in_array($categoryId, $assignedCategories, true);
    }

    public function canManageThreadPrefix(int $userId, int $categoryId, ?int $prefixId): bool
    {
        $hasPermission = $this->auth->allows($userId, \App\Domain\Enums\SystemCapability::MODERATION_EDIT_THREAD)
            || $this->auth->allows($userId, \App\Domain\Enums\SystemCapability::MODERATION_GLOBAL)
            || $this->isSuperAdmin($userId);

        if (!$hasPermission) {
            return false;
        }

        if (!$this->canModerateCategory($userId, $categoryId)) {
            return false;
        }

        return $this->isPrefixValidForCategory($prefixId, $categoryId);
    }

    public function isTargetProtected(int $targetUserId): bool
    {
        return $this->userValidator->isTargetProtected($targetUserId);
    }

    public function canBanUser(int $moderatorId, int $targetUserId, string $scope, ?int $categoryId = null): bool
    {
        return $this->userValidator->canBanUser(
            $moderatorId,
            $targetUserId,
            $scope,
            $categoryId,
            $this->hasGlobalScope($moderatorId),
            $this->getModeratedCategoryIds($moderatorId),
            fn (int $modId, int $catId): bool => $this->canModerateCategory($modId, $catId)
        );
    }

    public function canWarnUser(int $moderatorId, int $targetUserId): bool
    {
        return $this->userValidator->canWarnUser($moderatorId, $targetUserId);
    }

    public function validateBulkTargets(int $moderatorId, array $targetIds, string $actionType): bool
    {
        if (empty($targetIds)) {
            return false;
        }

        foreach ($targetIds as $targetId) {
            $id = (int)$targetId;
            if ($id <= 0) {
                return false;
            }

            $valid = match ($actionType) {
                'delete_thread', 'move_thread', 'edit_thread' => $this->validateThreadAction($moderatorId, $id, $actionType),
                'delete_post', 'edit_post' => $this->validatePostAction($moderatorId, $id, $actionType),
                'ban_user' => $this->canBanUser($moderatorId, $id, 'site'),
                'warn_user' => $this->canWarnUser($moderatorId, $id),
                default => false,
            };

            if (!$valid) {
                return false;
            }
        }

        return true;
    }

    public function validateBulkAction(int $moderatorId, string $targetType, array $targetIds, string $actionType): bool
    {
        return $this->validateBulkTargets($moderatorId, $targetIds, $actionType);
    }

    public function validateBulkOperation(int $moderatorId, string $actionType, string $targetType, array $targetIds): bool
    {
        return $this->validateBulkTargets($moderatorId, $targetIds, $actionType);
    }

    private function validateThreadAction(int $moderatorId, int $threadId, string $actionType): bool
    {
        $threadRepo = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        $thread = $threadRepo?->find($threadId);
        if (!$thread instanceof Thread) {
            return false;
        }

        $catId = (int)$thread->category_id;
        if (!$this->canModerateCategory($moderatorId, $catId)) {
            return false;
        }

        $perm = match ($actionType) {
            'delete_thread' => \App\Domain\Enums\SystemCapability::MODERATION_DELETE_THREAD,
            'move_thread' => \App\Domain\Enums\SystemCapability::MODERATION_MOVE_THREAD,
            'edit_thread' => \App\Domain\Enums\SystemCapability::MODERATION_EDIT_THREAD,
            default => null,
        };

        return $perm !== null && ($this->auth->allows($moderatorId, $perm) || $this->isSuperAdmin($moderatorId));
    }

    private function validatePostAction(int $moderatorId, int $postId, string $actionType): bool
    {
        $postRepo = $this->posts ?? (function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null);
        $post = $postRepo?->find($postId);
        if (!$post instanceof Post) {
            return false;
        }

        $threadRepo = $this->threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        $thread = $threadRepo?->find((int)$post->thread_id);
        if (!$thread instanceof Thread) {
            return false;
        }

        $catId = (int)$thread->category_id;
        if (!$this->canModerateCategory($moderatorId, $catId)) {
            return false;
        }

        $perm = match ($actionType) {
            'delete_post' => \App\Domain\Enums\SystemCapability::MODERATION_DELETE_POST,
            'edit_post' => \App\Domain\Enums\SystemCapability::MODERATION_EDIT_POST,
            default => null,
        };

        return $perm !== null && ($this->auth->allows($moderatorId, $perm) || $this->isSuperAdmin($moderatorId));
    }

    public function canAssignRole(int $userId, int $roleId): bool
    {
        return $this->userValidator->canAssignRole($userId, $roleId);
    }
}
