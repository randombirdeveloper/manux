<?php

declare(strict_types=1);

namespace Tests\Unit\Privacy;

use App\Domain\Entities\UserPrivacySetting;
use App\Plugins\PluginManager;
use PHPUnit\Framework\TestCase;

final class ProfilePrivacyTest extends TestCase
{
    public function testEveryoneAllowsAllVisitors(): void
    {
        $setting = new UserPrivacySetting([
            'profile_visibility' => UserPrivacySetting::PRIVACY_EVERYONE,
        ]);

        self::assertTrue($setting->canViewProfile(isFriend: false, isSelf: false, hasBypassPermission: false));
        self::assertTrue($setting->canViewProfile(isFriend: true, isSelf: false, hasBypassPermission: false));
        self::assertTrue($setting->canViewProfile(isFriend: false, isSelf: true, hasBypassPermission: false));
    }

    public function testFriendsVisibilityRequiresMutualAcceptedFriendship(): void
    {
        $setting = new UserPrivacySetting([
            'profile_visibility' => UserPrivacySetting::PRIVACY_FRIENDS,
        ]);

        self::assertTrue($setting->canViewProfile(isFriend: true, isSelf: false, hasBypassPermission: false));
        self::assertFalse($setting->canViewProfile(isFriend: false, isSelf: false, hasBypassPermission: false));
        self::assertTrue($setting->canViewProfile(isFriend: false, isSelf: true, hasBypassPermission: false));
    }

    public function testNobodyVisibilityBlocksNonOwners(): void
    {
        $setting = new UserPrivacySetting([
            'profile_visibility' => UserPrivacySetting::PRIVACY_NOBODY,
        ]);

        self::assertFalse($setting->canViewProfile(isFriend: true, isSelf: false, hasBypassPermission: false));
        self::assertFalse($setting->canViewProfile(isFriend: false, isSelf: false, hasBypassPermission: false));
        self::assertTrue($setting->canViewProfile(isFriend: false, isSelf: true, hasBypassPermission: false));
    }

    public function testBypassPermissionOverridesFriendsAndNobody(): void
    {
        $friendsSetting = new UserPrivacySetting([
            'profile_visibility' => UserPrivacySetting::PRIVACY_FRIENDS,
        ]);
        self::assertTrue($friendsSetting->canViewProfile(isFriend: false, isSelf: false, hasBypassPermission: true));

        $nobodySetting = new UserPrivacySetting([
            'profile_visibility' => UserPrivacySetting::PRIVACY_NOBODY,
        ]);
        self::assertTrue($nobodySetting->canViewProfile(isFriend: false, isSelf: false, hasBypassPermission: true));
    }

    public function testSocialRelationsDisabledFallsBackSafely(): void
    {
        $setting = new UserPrivacySetting([
            'profile_visibility' => UserPrivacySetting::PRIVACY_FRIENDS,
        ]);

        $isSocialPluginAttached = false;
        $isFriend = $isSocialPluginAttached;

        self::assertFalse($setting->canViewProfile(isFriend: $isFriend, isSelf: false, hasBypassPermission: false));
        self::assertTrue($setting->canViewProfile(isFriend: $isFriend, isSelf: true, hasBypassPermission: false));
        self::assertTrue($setting->canViewProfile(isFriend: $isFriend, isSelf: false, hasBypassPermission: true));
    }
}
