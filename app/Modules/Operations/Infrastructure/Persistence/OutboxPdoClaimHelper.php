<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Domain\Enums\OutboxStatus;
use PDO;
use Throwable;

final class OutboxPdoClaimHelper
{
    public static function claimNext(
        PDO|MemoryPdo $pdo,
        int $batchSize,
        int $leaseSeconds,
        string $token,
        int|string|null $tenantId,
        ?string $eventType
    ): ?array {
        if ($pdo instanceof MemoryPdo) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $leaseExpiresAt = date('Y-m-d H:i:s', time() + $leaseSeconds);

        try {
            $qb = (new QueryBuilder($pdo))->table('outbox_messages')
                ->select('id')
                ->where(function (QueryBuilder $q) use ($now) {
                    $q->where('status', OutboxStatus::PENDING->value)
                      ->orWhere(function (QueryBuilder $q2) use ($now) {
                          $q2->where('status', OutboxStatus::PROCESSING->value)
                             ->where(function (QueryBuilder $q3) use ($now) {
                                 $q3->whereNull('lease_expires_at')
                                    ->orWhere('lease_expires_at', '<', $now);
                             });
                      });
                })
                ->where(function (QueryBuilder $q) use ($now) {
                    $q->whereNull('available_at')
                      ->orWhere('available_at', '<=', $now);
                });

            if ($tenantId !== null) {
                $qb->where('tenant_id', (string)$tenantId);
            }

            if ($eventType !== null && $eventType !== '') {
                $qb->where(function (QueryBuilder $q) use ($eventType) {
                    $q->where('event_name', $eventType)
                      ->orWhere('event_type', $eventType);
                });
            }

            $rows = $qb->orderBy('id', 'ASC')->limit($batchSize)->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return null;
        }

        $claimedIds = [];

        foreach ($rows as $row) {
            $id = (int)$row['id'];
            try {
                $updated = (new QueryBuilder($pdo))->table('outbox_messages')
                    ->where('id', $id)
                    ->where(function (QueryBuilder $q) use ($now) {
                        $q->where('status', OutboxStatus::PENDING->value)
                          ->orWhere(function (QueryBuilder $q2) use ($now) {
                              $q2->where('status', OutboxStatus::PROCESSING->value)
                                 ->where(function (QueryBuilder $q3) use ($now) {
                                     $q3->whereNull('lease_expires_at')
                                        ->orWhere('lease_expires_at', '<', $now);
                                 });
                          });
                    })
                    ->increment('attempts', 1, [
                        'status' => OutboxStatus::PROCESSING->value,
                        'claim_token' => $token,
                        'lease_expires_at' => $leaseExpiresAt,
                    ]);

                if ($updated > 0) {
                    $claimedIds[] = $id;
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return $claimedIds;
    }

    public static function renewLease(PDO|MemoryPdo $pdo, int $id, string $claimToken, int $leaseSeconds): bool
    {
        $newLease = date('Y-m-d H:i:s', time() + $leaseSeconds);
        try {
            $affected = (new QueryBuilder($pdo))->table('outbox_messages')
                ->where('id', $id)
                ->where('claim_token', $claimToken)
                ->where('status', OutboxStatus::PROCESSING->value)
                ->update(['lease_expires_at' => $newLease]);

            return $affected > 0;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public static function complete(PDO|MemoryPdo $pdo, int $id, string $claimToken): bool
    {
        return self::completeBatch($pdo, [$id => $claimToken]) > 0;
    }

    public static function completeBatch(PDO|MemoryPdo $pdo, array $claims): int
    {
        if ($claims === []) {
            return 0;
        }
        $now = date('Y-m-d H:i:s');
        $byToken = [];
        foreach ($claims as $id => $claimToken) {
            $tid = (int)$id;
            $tok = (string)$claimToken;
            if ($tid > 0 && $tok !== '') {
                $byToken[$tok][] = $tid;
            }
        }
        $totalAffected = 0;
        foreach ($byToken as $token => $ids) {
            try {
                $totalAffected += (new QueryBuilder($pdo))->table('outbox_messages')
                    ->whereIn('id', array_values(array_unique($ids)))
                    ->where('claim_token', $token)
                    ->where('status', OutboxStatus::PROCESSING->value)
                    ->update([
                        'status' => OutboxStatus::PROCESSED->value,
                        'processed_at' => $now,
                        'claim_token' => null,
                        'lease_expires_at' => null,
                    ]);
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
        return $totalAffected;
    }

    public static function fail(
        PDO|MemoryPdo $pdo,
        int $id,
        string $claimToken,
        string $errorMessage,
        string $errorClass,
        int $status,
        ?string $availableAt
    ): bool {
        try {
            $affected = (new QueryBuilder($pdo))->table('outbox_messages')
                ->where('id', $id)
                ->where('claim_token', $claimToken)
                ->where('status', OutboxStatus::PROCESSING->value)
                ->update([
                    'status' => $status,
                    'error' => $errorMessage,
                    'error_class' => $errorClass,
                    'available_at' => $availableAt,
                    'claim_token' => null,
                    'lease_expires_at' => null,
                ]);

            return $affected > 0;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public static function recordConsumerAck(PDO|MemoryPdo $pdo, int|string $tenantId, string $eventId, string $consumerKey): bool
    {
        try {
            (new QueryBuilder($pdo))->table('outbox_consumer_acknowledgements')->upsert([
                'tenant_id' => (string)$tenantId,
                'event_id' => $eventId,
                'consumer_key' => $consumerKey,
                'processed_at' => date('Y-m-d H:i:s'),
            ], ['tenant_id', 'event_id', 'consumer_key'], ['processed_at']);

            return true;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public static function isConsumerAcked(PDO|MemoryPdo $pdo, int|string $tenantId, string $eventId, string $consumerKey): bool
    {
        try {
            return (new QueryBuilder($pdo))->table('outbox_consumer_acknowledgements')
                ->where('tenant_id', (string)$tenantId)
                ->where('event_id', $eventId)
                ->where('consumer_key', $consumerKey)
                ->exists();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public static function getAckedConsumersForEvents(PDO|MemoryPdo $pdo, int|string $tenantId, array $eventIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('strval', $eventIds), static fn (string $v): bool => $v !== '')));
        if ($cleanIds === []) {
            return [];
        }
        try {
            $rows = (new QueryBuilder($pdo))->table('outbox_consumer_acknowledgements')
                ->where('tenant_id', (string)$tenantId)
                ->whereIn('event_id', $cleanIds)
                ->get();
            $acked = [];
            foreach ($rows as $row) {
                $eid = (string)($row['event_id'] ?? '');
                $ckey = (string)($row['consumer_key'] ?? '');
                if ($eid !== '' && $ckey !== '') {
                    $acked[$eid][$ckey] = true;
                }
            }
            return $acked;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
