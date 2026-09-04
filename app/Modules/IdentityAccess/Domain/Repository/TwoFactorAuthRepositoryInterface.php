<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\UserTwoFactorAuth;

interface TwoFactorAuthRepositoryInterface
{
    public function findByUserId(int $userId): ?UserTwoFactorAuth;

    public function save(UserTwoFactorAuth $twoFactor): void;

    public function deleteByUserId(int $userId): void;
}
