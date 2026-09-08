<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\FirewallBan;
use App\Modules\Operations\Domain\Repository\FirewallRepositoryInterface;

class DatabaseFirewallRepository implements FirewallRepositoryInterface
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

    public function isBanned(string $ip): bool
    {
        $now = date('Y-m-d H:i:s');
        return $this->entityStore->exists(FirewallBan::class, [
            'ip_address' => $ip,
            '$or' => [
                ['expires_at' => null],
                ['expires_at' => ['>', $now]],
            ],
        ]);
    }

    public function banIp(string $ip, string $reason = '', ?string $expiresAt = null): void
    {
        $ban = new FirewallBan();
        $ban->ip_address = $ip;
        $ban->reason = $reason;
        $ban->expires_at = $expiresAt;
        $ban->created_at = date('Y-m-d H:i:s');

        $this->entityStore->save($ban);
    }

    public function unbanIp(string $ip): bool
    {
        $affected = $this->entityStore->deleteWhere(FirewallBan::class, ['ip_address' => $ip]);
        return $affected > 0;
    }

    public function all(): array
    {
        return $this->entityStore->findBy(FirewallBan::class, [], ['id' => 'DESC']);
    }
}
