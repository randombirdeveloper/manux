<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\UserPrivacySetting;

interface UserPrivacySettingRepositoryInterface extends RepositoryInterface
{
    public function getByUserId(int $userId): UserPrivacySetting;

    public function upsert(UserPrivacySetting $setting): void;
}
