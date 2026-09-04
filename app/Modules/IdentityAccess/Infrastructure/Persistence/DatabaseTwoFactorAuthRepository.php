<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\UserTwoFactorAuth;
use App\Modules\IdentityAccess\Domain\Repository\TwoFactorAuthRepositoryInterface;

class DatabaseTwoFactorAuthRepository implements TwoFactorAuthRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function findByUserId(int $userId): ?UserTwoFactorAuth
    {
        $result = $this->entityStore->findOneBy(UserTwoFactorAuth::class, ['user_id' => $userId]);
        return $result instanceof UserTwoFactorAuth ? $result : null;
    }

    public function save(UserTwoFactorAuth $twoFactor): void
    {
        $this->entityStore->save($twoFactor);
    }

    public function deleteByUserId(int $userId): void
    {
        $this->entityStore->deleteWhere(UserTwoFactorAuth::class, ['user_id' => $userId]);
    }
}
