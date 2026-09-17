<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Entities\UserPrivacySetting;
use PHPUnit\Framework\TestCase;

final class UserPrivacySettingTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $setting = new UserPrivacySetting();

        $this->assertSame(0, $setting->user_id);
        $this->assertSame(UserPrivacySetting::PRIVACY_EVERYONE, $setting->dm_privacy);
        $this->assertSame(UserPrivacySetting::PRIVACY_EVERYONE, $setting->birthday_visibility);
        $this->assertSame(UserPrivacySetting::PRIVACY_EVERYONE, $setting->friends_visibility);
        $this->assertSame(1, $setting->show_profile_visitors);
        $this->assertNotEmpty($setting->updated_at);
    }

    public function testCanSendDmRules(): void
    {
        $setting = new UserPrivacySetting();

        $this->assertTrue($setting->canSendDm(false, true));
        $this->assertTrue($setting->canSendDm(false, false));

        $setting->dm_privacy = UserPrivacySetting::PRIVACY_NOBODY;
        $this->assertTrue($setting->canSendDm(false, true));
        $this->assertTrue($setting->canSendDm(true, true));
        $this->assertFalse($setting->canSendDm(false, false));
        $this->assertFalse($setting->canSendDm(true, false));

        $setting->dm_privacy = UserPrivacySetting::PRIVACY_FRIENDS;
        $this->assertTrue($setting->canSendDm(false, true));
        $this->assertTrue($setting->canSendDm(true, false));
        $this->assertFalse($setting->canSendDm(false, false));
    }

    public function testCanViewBirthdayRules(): void
    {
        $setting = new UserPrivacySetting();

        $this->assertTrue($setting->canViewBirthday(false, true));
        $this->assertTrue($setting->canViewBirthday(false, false));

        $setting->birthday_visibility = UserPrivacySetting::PRIVACY_NOBODY;
        $this->assertTrue($setting->canViewBirthday(false, true));
        $this->assertFalse($setting->canViewBirthday(false, false));
        $this->assertFalse($setting->canViewBirthday(true, false));

        $setting->birthday_visibility = UserPrivacySetting::PRIVACY_FRIENDS;
        $this->assertTrue($setting->canViewBirthday(false, true));
        $this->assertTrue($setting->canViewBirthday(true, false));
        $this->assertFalse($setting->canViewBirthday(false, false));
    }

    public function testCanViewFriendsRules(): void
    {
        $setting = new UserPrivacySetting();

        $this->assertTrue($setting->canViewFriends(false, true));
        $this->assertTrue($setting->canViewFriends(false, false));

        $setting->friends_visibility = UserPrivacySetting::PRIVACY_NOBODY;
        $this->assertTrue($setting->canViewFriends(false, true));
        $this->assertFalse($setting->canViewFriends(false, false));
        $this->assertFalse($setting->canViewFriends(true, false));

        $setting->friends_visibility = UserPrivacySetting::PRIVACY_FRIENDS;
        $this->assertTrue($setting->canViewFriends(false, true));
        $this->assertTrue($setting->canViewFriends(true, false));
        $this->assertFalse($setting->canViewFriends(false, false));
    }

    public function testCanViewProfileRules(): void
    {
        $setting = new UserPrivacySetting();
        $this->assertSame(UserPrivacySetting::PRIVACY_EVERYONE, $setting->profile_visibility);

        $this->assertTrue($setting->canViewProfile(false, false));
        $this->assertTrue($setting->canViewProfile(false, true));
        $this->assertTrue($setting->canViewProfile(true, false));

        $setting->profile_visibility = UserPrivacySetting::PRIVACY_FRIENDS;
        $this->assertTrue($setting->canViewProfile(false, true));
        $this->assertTrue($setting->canViewProfile(true, false));
        $this->assertFalse($setting->canViewProfile(false, false));
        $this->assertTrue($setting->canViewProfile(false, false, true));

        $setting->profile_visibility = UserPrivacySetting::PRIVACY_NOBODY;
        $this->assertTrue($setting->canViewProfile(false, true));
        $this->assertFalse($setting->canViewProfile(false, false));
        $this->assertFalse($setting->canViewProfile(true, false));
        $this->assertTrue($setting->canViewProfile(false, false, true));
    }
}

