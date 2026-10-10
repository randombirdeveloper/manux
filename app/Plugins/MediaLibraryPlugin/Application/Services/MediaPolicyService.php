<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Services;

use App\Auth\Contracts\PermissionCheckerInterface;
use App\Auth\RbacEngine;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierTemplate;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\TierTemplateStatus;

class MediaPolicyService
{
    private ?UserFriendshipRepositoryInterface $friendships;
    private PermissionCheckerInterface $rbac;
    private ?UserPrivacySettingRepositoryInterface $privacyRepo;

    public function __construct(
        ?UserFriendshipRepositoryInterface $friendships = null,
        ?PermissionCheckerInterface $rbac = null,
        ?UserPrivacySettingRepositoryInterface $privacyRepo = null
    ) {
        if ($friendships !== null) {
            $this->friendships = $friendships;
        } elseif (function_exists('app') && app()->has(UserFriendshipRepositoryInterface::class)) {
            $this->friendships = app(UserFriendshipRepositoryInterface::class);
        } else {
            $this->friendships = null;
        }

        if ($rbac !== null) {
            $this->rbac = $rbac;
        } elseif (function_exists('app') && app()->has(PermissionCheckerInterface::class)) {
            $this->rbac = app(PermissionCheckerInterface::class);
        } else {
            $this->rbac = new RbacEngine();
        }

        if ($privacyRepo !== null) {
            $this->privacyRepo = $privacyRepo;
        } elseif (function_exists('app') && app()->has(UserPrivacySettingRepositoryInterface::class)) {
            $this->privacyRepo = app(UserPrivacySettingRepositoryInterface::class);
        } else {
            $this->privacyRepo = null;
        }
    }

    public function canViewEntry(int $viewerUserId, ?int $viewerRoleId, MediaEntry $entry): bool
    {
        if ($viewerUserId > 0 && $viewerUserId === $entry->getUserId()) {
            return true;
        }

        $hasBypass = $viewerRoleId !== null && $this->hasAdminOrPermission($viewerRoleId, 'library.view_private');
        if ($hasBypass) {
            return true;
        }

        if (!$this->isProfileAccessible($entry->getUserId(), $viewerUserId)) {
            return false;
        }

        if (!$entry->isPrivate()) {
            return true;
        }

        return false;
    }

    public function canManageEntry(int $userId, ?int $roleId, MediaEntry $entry): bool
    {
        if ($userId > 0 && $userId === $entry->getUserId()) {
            return true;
        }

        if ($roleId !== null && $this->hasAdminOrPermission($roleId, 'library.manage')) {
            return true;
        }

        return false;
    }

    public function canViewCustomList(int $viewerUserId, ?int $viewerRoleId, MediaCustomList $list): bool
    {
        if ($viewerUserId > 0 && $viewerUserId === $list->getUserId()) {
            return true;
        }

        $hasBypass = $viewerRoleId !== null && $this->hasAdminOrPermission($viewerRoleId, 'custom_lists.view_private');
        if ($hasBypass) {
            return true;
        }

        if (!$this->isProfileAccessible($list->getUserId(), $viewerUserId)) {
            return false;
        }

        if ($list->getVisibility() === MediaVisibility::PUBLIC) {
            return true;
        }

        if ($list->getVisibility() === MediaVisibility::FRIENDS_ONLY) {
            return $this->areFriends($list->getUserId(), $viewerUserId);
        }

        return false;
    }

    public function canManageCustomList(int $userId, ?int $roleId, MediaCustomList $list): bool
    {
        if ($userId > 0 && $userId === $list->getUserId()) {
            return true;
        }

        if ($roleId !== null && $this->hasAdminOrPermission($roleId, 'custom_lists.manage')) {
            return true;
        }

        return false;
    }

    public function canViewTierList(int $viewerUserId, ?int $viewerRoleId, MediaTierList $tierList): bool
    {
        if ($viewerUserId > 0 && $viewerUserId === $tierList->getUserId()) {
            return true;
        }

        $hasBypass = $viewerRoleId !== null && $this->hasAdminOrPermission($viewerRoleId, 'tier_lists.view_private');
        if ($hasBypass) {
            return true;
        }

        if (!$this->isProfileAccessible($tierList->getUserId(), $viewerUserId)) {
            return false;
        }

        if ($tierList->getVisibility() === MediaVisibility::PUBLIC) {
            return true;
        }

        if ($tierList->getVisibility() === MediaVisibility::FRIENDS_ONLY) {
            return $this->areFriends($tierList->getUserId(), $viewerUserId);
        }

        return false;
    }

    public function canManageTierList(int $userId, ?int $roleId, MediaTierList $tierList): bool
    {
        if ($userId > 0 && $userId === $tierList->getUserId()) {
            return true;
        }

        if ($roleId !== null && $this->hasAdminOrPermission($roleId, 'tier_lists.manage')) {
            return true;
        }

        return false;
    }

    public function canViewTierTemplate(int $viewerUserId, ?int $viewerRoleId, MediaTierTemplate $template): bool
    {
        if ($template->getStatus() === TierTemplateStatus::APPROVED) {
            return true;
        }

        if ($viewerUserId > 0 && $viewerUserId === $template->getCreatedBy()) {
            return true;
        }

        if ($viewerRoleId !== null && $this->hasAdminOrPermission($viewerRoleId, 'tier_templates.review')) {
            return true;
        }

        return false;
    }

    public function canManageTierTemplate(int $userId, ?int $roleId, MediaTierTemplate $template): bool
    {
        if ($userId > 0 && $userId === $template->getCreatedBy()) {
            return true;
        }

        if ($roleId !== null && $this->hasAdminOrPermission($roleId, 'tier_templates.manage')) {
            return true;
        }

        return false;
    }

    public function canReviewTierTemplate(int $userId, ?int $roleId): bool
    {
        if ($roleId === null || $userId <= 0) {
            return false;
        }

        return $this->hasAdminOrPermission($roleId, 'tier_templates.review');
    }

    public function canLikeList(int $userId, ?int $roleId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        if ($roleId === 6 || $roleId === 7) {
            return false;
        }

        if ($roleId === null || $roleId === 1 || $roleId === 2 || $roleId === 3 || $roleId === 4 || $roleId === 5) {
            return true;
        }

        if (class_exists(\App\Security\PermissionRegistry::class)
            && !\App\Security\PermissionRegistry::getInstance()->has('media_lists.like')) {
            return true;
        }

        return $this->hasAdminOrPermission($roleId, 'media_lists.like');
    }

    private function areFriends(int $userId1, int $userId2): bool
    {
        if ($userId1 <= 0 || $userId2 <= 0 || $userId1 === $userId2) {
            return false;
        }

        if ($this->friendships === null) {
            return false;
        }

        return $this->friendships->areFriends($userId1, $userId2);
    }

    private function isProfileAccessible(int $ownerUserId, int $viewerUserId): bool
    {
        if ($ownerUserId <= 0 || $viewerUserId === $ownerUserId) {
            return true;
        }

        if ($this->privacyRepo === null) {
            return true;
        }

        $privacy = $this->privacyRepo->getByUserId($ownerUserId);
        $isFriend = $this->areFriends($ownerUserId, $viewerUserId);

        return $privacy->canViewProfile($isFriend, false, false);
    }

    private function hasAdminOrPermission(int $roleId, string $permission): bool
    {
        if ($roleId === 1) {
            return true;
        }

        if (str_ends_with($permission, '_private')) {
            return $this->rbac->roleHasPermission($roleId, $permission);
        }

        if ($roleId === 2) {
            return true;
        }

        return $this->rbac->roleHasPermission($roleId, $permission);
    }
}
