<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class UserPrivacySetting
{
    public const string PRIVACY_EVERYONE = 'everyone';
    public const string PRIVACY_FRIENDS = 'friends';
    public const string PRIVACY_NOBODY = 'nobody';

    public int $user_id = 0;
    public string $profile_visibility = self::PRIVACY_EVERYONE;
    public string $dm_privacy = self::PRIVACY_EVERYONE;
    public string $birthday_visibility = self::PRIVACY_EVERYONE;
    public string $friends_visibility = self::PRIVACY_EVERYONE;
    public int $show_profile_visitors = 1;
    public string $updated_at = '';

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                $this->{$key} = $val;
            }
        }
        if (empty($this->updated_at)) {
            $this->updated_at = date('Y-m-d H:i:s');
        }
    }

    public function canViewProfile(bool $isFriend, bool $isSelf, bool $hasBypassPermission = false): bool
    {
        if ($isSelf || $hasBypassPermission) {
            return true;
        }

        if ($this->profile_visibility === self::PRIVACY_NOBODY) {
            return false;
        }

        if ($this->profile_visibility === self::PRIVACY_FRIENDS) {
            return $isFriend;
        }

        return true;
    }

    public function canSendDm(bool $isFriend, bool $isSelf): bool
    {
        if ($isSelf) {
            return true;
        }

        if ($this->dm_privacy === self::PRIVACY_NOBODY) {
            return false;
        }

        if ($this->dm_privacy === self::PRIVACY_FRIENDS) {
            return $isFriend;
        }

        return true;
    }

    public function canViewBirthday(bool $isFriend, bool $isSelf): bool
    {
        if ($isSelf) {
            return true;
        }

        if ($this->birthday_visibility === self::PRIVACY_NOBODY) {
            return false;
        }

        if ($this->birthday_visibility === self::PRIVACY_FRIENDS) {
            return $isFriend;
        }

        return true;
    }

    public function canViewFriends(bool $isFriend, bool $isSelf): bool
    {
        if ($isSelf) {
            return true;
        }

        if ($this->friends_visibility === self::PRIVACY_NOBODY) {
            return false;
        }

        if ($this->friends_visibility === self::PRIVACY_FRIENDS) {
            return $isFriend;
        }

        return true;
    }
}
