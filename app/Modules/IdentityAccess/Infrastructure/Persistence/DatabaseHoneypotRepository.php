<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Modules\IdentityAccess\Domain\Repository\HoneypotRepositoryInterface;
use App\Plugins\HoneypotAuthPlugin\Entities\HoneypotLoginAttempt;

class DatabaseHoneypotRepository implements HoneypotRepositoryInterface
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

    public function logAttempt(string $username, string $password, string $ip, string $userAgent): void
    {
        $attempt = new HoneypotLoginAttempt();
        $attempt->username_attempted = $username;
        $attempt->password_attempted = password_hash($password, PASSWORD_ARGON2ID);
        $attempt->ip_address = $ip;
        $attempt->user_agent = $userAgent !== '' ? $userAgent : null;
        $attempt->created_at = date('Y-m-d H:i:s');

        $this->entityStore->save($attempt);
    }

    public function findLatestAttempts(int $limit = 50): array
    {
        return $this->entityStore->findBy(HoneypotLoginAttempt::class, [], ['id' => 'DESC'], $limit);
    }
}
