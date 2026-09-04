<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Domain\Repository;

use App\Domain\Entities\NotificationPreference;

interface NotificationPreferenceRepositoryInterface
{
    public function findByUser(int $userId): ?NotificationPreference;

    public function save(NotificationPreference $preference): void;
}
