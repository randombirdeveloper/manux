<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Auth\RbacEngine;
use App\Core\Container;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Enums\AvatarPreset;
use App\Domain\Enums\BannerSplashPreset;
use App\Domain\Repositories\CategoryRepositoryInterface as LegacyCategoryRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Services\ProfileGradientPresets;

final class UserViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'user/partials/profile-moderation-modals' => self::composeModerationModals($data),
            'user/settings/privacy' => self::composePrivacySettings($data),
            'user/profile' => self::composeUserProfile($data),
            'user/settings/appearance' => self::composeAppearanceSettings($data),
            default => $data,
        };
    }

    private static function composeModerationModals(array $data): array
    {
        $categories = $data['categories'] ?? [];
        if (empty($categories)) {
            $container = Container::getInstance();
            if ($container !== null) {
                try {
                    if ($container->has(CategoryRepositoryInterface::class)) {
                        $categories = $container->get(CategoryRepositoryInterface::class)->findAll();
                    } elseif ($container->has(LegacyCategoryRepositoryInterface::class)) {
                        $categories = $container->get(LegacyCategoryRepositoryInterface::class)->findAll();
                    }
                } catch (\Throwable) {
                    $categories = [];
                }
            }
        }
        $data['categories'] = $categories;
        return $data;
    }

    private static function composePrivacySettings(array $data): array
    {
        $privacy = $data['privacy'] ?? null;
        if (!$privacy instanceof UserPrivacySetting) {
            $currentUserId = (int)($_SESSION['user_id'] ?? 0);
            $container = Container::getInstance();
            if ($currentUserId > 0 && $container !== null && $container->has(UserPrivacySettingRepositoryInterface::class)) {
                try {
                    $privacy = $container->get(UserPrivacySettingRepositoryInterface::class)->findByUserId($currentUserId);
                } catch (\Throwable) {
                    $privacy = null;
                }
            }
            if (!$privacy instanceof UserPrivacySetting) {
                $privacy = new UserPrivacySetting(['user_id' => $currentUserId]);
            }
        }
        $data['privacy'] = $privacy;
        $data['dmPrivacy'] = $privacy->dm_privacy;
        $data['birthdayVisibility'] = $privacy->birthday_visibility;
        $data['friendsVisibility'] = $privacy->friends_visibility;
        $data['showVisitors'] = $privacy->show_profile_visitors;
        return $data;
    }

    private static function composeUserProfile(array $data): array
    {
        $profileUser = $data['profileUser'] ?? $data['user'] ?? null;
        $profileUserId = is_object($profileUser) ? (int)($profileUser->id ?? 0) : 0;
        $privacy = $data['privacy'] ?? null;
        if (!$privacy instanceof UserPrivacySetting) {
            $privacy = new UserPrivacySetting(['user_id' => $profileUserId]);
            $data['privacy'] = $privacy;
        }
        $isOwnProfile = (bool)($data['isOwnProfile'] ?? ((int)($_SESSION['user_id'] ?? 0) > 0 && (int)($_SESSION['user_id'] ?? 0) === $profileUserId));
        $canUploadCover = false;
        $canUploadAvatar = false;
        $container = Container::getInstance();
        if ($isOwnProfile && $profileUserId > 0 && $container !== null && $container->has(RbacEngine::class)) {
            try {
                $rbac = $container->get(RbacEngine::class);
                $canUploadCover = $rbac->userHasCapability($profileUserId, 'profile.upload_cover');
                $canUploadAvatar = $rbac->userHasCapability($profileUserId, 'profile.upload_avatar');
            } catch (\Throwable) {
                $canUploadCover = true;
                $canUploadAvatar = true;
            }
        }
        $data['canUploadCover'] = $data['canUploadCover'] ?? $canUploadCover;
        $data['canUploadAvatar'] = $data['canUploadAvatar'] ?? $canUploadAvatar;
        $data['coverPresets'] = $data['coverPresets'] ?? ProfileGradientPresets::all();
        $data['bannerPresets'] = $data['bannerPresets'] ?? BannerSplashPreset::allPresets();
        return $data;
    }

    private static function composeAppearanceSettings(array $data): array
    {
        $user = $data['user'] ?? null;
        $userId = is_object($user) ? (int)($user->id ?? 0) : (int)($_SESSION['user_id'] ?? 0);
        $userRoleId = is_object($user) ? (int)($user->role_id ?? 0) : 0;
        $userGender = is_object($user) ? (string)($user->gender ?? 'unspecified') : 'unspecified';
        $canUploadCover = true;
        $canUploadAvatar = true;
        $container = Container::getInstance();
        if ($userRoleId === 1 || $userId === 1) {
            $canUploadCover = true;
            $canUploadAvatar = true;
        } elseif ($userId > 0 && $container !== null && $container->has(RbacEngine::class)) {
            try {
                $rbac = $container->get(RbacEngine::class);
                $canUploadCover = $rbac->userHasCapability($userId, 'profile.upload_cover');
                $canUploadAvatar = $rbac->userHasCapability($userId, 'profile.upload_avatar');
            } catch (\Throwable) {
                $canUploadCover = true;
                $canUploadAvatar = true;
            }
        }
        $data['canUploadCover'] = $data['canUploadCover'] ?? $canUploadCover;
        $data['canUploadAvatar'] = $data['canUploadAvatar'] ?? $canUploadAvatar;
        $data['coverPresets'] = $data['coverPresets'] ?? ProfileGradientPresets::all();
        $data['bannerPresets'] = $data['bannerPresets'] ?? BannerSplashPreset::allPresets();
        $data['avatarPresets'] = $data['avatarPresets'] ?? AvatarPreset::byGender($userGender);
        return $data;
    }
}
