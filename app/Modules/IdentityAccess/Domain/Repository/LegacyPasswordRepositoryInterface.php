<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\LegacyUserPassword;

interface LegacyPasswordRepositoryInterface
{
    public function findByUserId(int $userId): ?LegacyUserPassword;

    public function save(LegacyUserPassword $record): void;

    public function deleteByUserId(int $userId): void;
}
