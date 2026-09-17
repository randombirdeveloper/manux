<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\UserPreference;

interface UserPreferenceRepositoryInterface
{
    public function findByUser(int $userId, string $tenantId = 'default'): UserPreference;

    public function save(UserPreference $preference): void;
}
