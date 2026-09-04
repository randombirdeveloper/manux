<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\NotificationPreference;
use App\Domain\Repositories\DigestDeliveryRepositoryInterface as LegacyDigestDeliveryRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\DigestDeliveryRepositoryInterface;

class DatabaseDigestDeliveryRepository implements DigestDeliveryRepositoryInterface, LegacyDigestDeliveryRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function findPendingUsers(string $frequency, string $since): array
    {
        $records = $this->entityStore->findBy(NotificationPreference::class, ['digest_frequency' => $frequency]);
        return array_map(static fn (NotificationPreference $p): int => $p->user_id, $records);
    }

    public function recordDelivery(int $userId, string $frequency): void
    {
    }
}
