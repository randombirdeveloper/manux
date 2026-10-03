<?php

declare(strict_types=1);

namespace App\Scheduler;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use Throwable;

final class SchedulerLeaseManager
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function acquireLease(string $leaseKey, string $ownerToken, int $ttlSeconds = 90): bool
    {
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + max(10, $ttlSeconds));

        try {
            (new QueryBuilder($this->connection))
                ->table('scheduler_leases')
                ->insert([
                    'lease_key' => $leaseKey,
                    'owner_token' => $ownerToken,
                    'acquired_at' => $now,
                    'expires_at' => $expiresAt,
                ]);
            return true;
        } catch (Throwable) {
            try {
                $affected = (new QueryBuilder($this->connection))
                    ->table('scheduler_leases')
                    ->where('lease_key', '=', $leaseKey)
                    ->where('expires_at', '<', $now)
                    ->update([
                        'owner_token' => $ownerToken,
                        'acquired_at' => $now,
                        'expires_at' => $expiresAt,
                    ]);
                return $affected > 0;
            } catch (Throwable) {
                return false;
            }
        }
    }

    public function renewLease(string $leaseKey, string $ownerToken, int $ttlSeconds = 90): bool
    {
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + max(10, $ttlSeconds));

        try {
            $affected = (new QueryBuilder($this->connection))
                ->table('scheduler_leases')
                ->where('lease_key', '=', $leaseKey)
                ->where('owner_token', '=', $ownerToken)
                ->where('expires_at', '>=', $now)
                ->update([
                    'expires_at' => $expiresAt,
                ]);
            return $affected > 0;
        } catch (Throwable) {
            return false;
        }
    }

    public function releaseLease(string $leaseKey, string $ownerToken): bool
    {
        try {
            $affected = (new QueryBuilder($this->connection))
                ->table('scheduler_leases')
                ->where('lease_key', '=', $leaseKey)
                ->where('owner_token', '=', $ownerToken)
                ->delete();
            return $affected > 0;
        } catch (Throwable) {
            return false;
        }
    }
}
