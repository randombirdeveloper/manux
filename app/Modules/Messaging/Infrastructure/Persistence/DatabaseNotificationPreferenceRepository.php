<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\NotificationPreference;
use App\Domain\Repositories\NotificationPreferenceRepositoryInterface as LegacyNotificationPreferenceRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationPreferenceRepositoryInterface;

class DatabaseNotificationPreferenceRepository implements NotificationPreferenceRepositoryInterface, LegacyNotificationPreferenceRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function findByUser(int $userId): ?NotificationPreference
    {
        $res = $this->entityStore->findOneBy(NotificationPreference::class, ['user_id' => $userId]);
        return $res instanceof NotificationPreference ? $res : null;
    }

    public function save(NotificationPreference $preference): void
    {
        $this->entityStore->save($preference);
    }
}
