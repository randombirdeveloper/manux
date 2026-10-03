<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Database\MemoryPdo;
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

        $sql = "SELECT id FROM outbox_messages WHERE (status = :pending_status OR (status = :processing_status AND (lease_expires_at IS NULL OR lease_expires_at < :now1))) AND (available_at IS NULL OR available_at <= :now2)";
        $params = [
            'pending_status' => OutboxStatus::PENDING->value,
            'processing_status' => OutboxStatus::PROCESSING->value,
            'now1' => $now,
            'now2' => $now,
        ];

        if ($tenantId !== null) {
            $sql .= " AND tenant_id = :tenant_id";
            $params['tenant_id'] = (string)$tenantId;
        }

        if ($eventType !== null && $eventType !== '') {
            $sql .= " AND (event_name = :event_name OR event_type = :event_type)";
            $params['event_name'] = $eventType;
            $params['event_type'] = $eventType;
        }

        $sql .= " ORDER BY id ASC LIMIT " . (int)$batchSize;

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return null;
        }

        $claimedIds = [];
        $updateStmt = $pdo->prepare(
            "UPDATE outbox_messages 
             SET status = :processing_status, 
                 claim_token = :token, 
                 lease_expires_at = :lease_expires_at, 
                 attempts = attempts + 1 
             WHERE id = :id 
               AND (status = :pending_status OR (status = :check_processing AND (lease_expires_at IS NULL OR lease_expires_at < :now)))"
        );

        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $updateStmt->execute([
                'processing_status' => OutboxStatus::PROCESSING->value,
                'token' => $token,
                'lease_expires_at' => $leaseExpiresAt,
                'id' => $id,
                'pending_status' => OutboxStatus::PENDING->value,
                'check_processing' => OutboxStatus::PROCESSING->value,
                'now' => $now,
            ]);

            if ($updateStmt->rowCount() > 0) {
                $claimedIds[] = $id;
            }
        }

        return $claimedIds;
    }

    public static function renewLease(PDO|MemoryPdo $pdo, int $id, string $claimToken, int $leaseSeconds): bool
    {
        $newLease = date('Y-m-d H:i:s', time() + $leaseSeconds);
        try {
            $stmt = $pdo->prepare(
                "UPDATE outbox_messages 
                 SET lease_expires_at = :new_lease 
                 WHERE id = :id AND claim_token = :token AND status = :status"
            );
            $stmt->execute([
                'new_lease' => $newLease,
                'id' => $id,
                'token' => $claimToken,
                'status' => OutboxStatus::PROCESSING->value,
            ]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public static function complete(PDO|MemoryPdo $pdo, int $id, string $claimToken): bool
    {
        $now = date('Y-m-d H:i:s');
        try {
            $stmt = $pdo->prepare(
                "UPDATE outbox_messages 
                 SET status = :status, 
                     processed_at = :processed_at, 
                     claim_token = NULL, 
                     lease_expires_at = NULL 
                 WHERE id = :id AND claim_token = :token"
            );
            $stmt->execute([
                'status' => OutboxStatus::PROCESSED->value,
                'processed_at' => $now,
                'id' => $id,
                'token' => $claimToken,
            ]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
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
            $stmt = $pdo->prepare(
                "UPDATE outbox_messages 
                 SET status = :status, 
                     error = :error, 
                     error_class = :error_class, 
                     available_at = :available_at, 
                     claim_token = NULL, 
                     lease_expires_at = NULL 
                 WHERE id = :id AND claim_token = :token"
            );
            $stmt->execute([
                'status' => $status,
                'error' => $errorMessage,
                'error_class' => $errorClass,
                'available_at' => $availableAt,
                'id' => $id,
                'token' => $claimToken,
            ]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public static function recordConsumerAck(PDO|MemoryPdo $pdo, int|string $tenantId, string $eventId, string $consumerKey): bool
    {
        $isMySql = false;
        if ($pdo instanceof PDO) {
            try {
                $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                $isMySql = str_contains(strtolower($driver), 'mysql') || str_contains(strtolower($driver), 'mariadb');
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $isMySql = false;
            }
        }

        $sql = $isMySql
            ? "INSERT INTO outbox_consumer_acknowledgements (tenant_id, event_id, consumer_key, processed_at) 
               VALUES (:tenant_id, :event_id, :consumer_key, :processed_at) 
               ON DUPLICATE KEY UPDATE processed_at = VALUES(processed_at)"
            : "INSERT OR IGNORE INTO outbox_consumer_acknowledgements (tenant_id, event_id, consumer_key, processed_at) 
               VALUES (:tenant_id, :event_id, :consumer_key, :processed_at)";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'tenant_id' => (string)$tenantId,
                'event_id' => $eventId,
                'consumer_key' => $consumerKey,
                'processed_at' => date('Y-m-d H:i:s'),
            ]);
            return true;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public static function isConsumerAcked(PDO|MemoryPdo $pdo, int|string $tenantId, string $eventId, string $consumerKey): bool
    {
        try {
            $stmt = $pdo->prepare(
                "SELECT 1 FROM outbox_consumer_acknowledgements 
                 WHERE tenant_id = :tenant_id AND event_id = :event_id AND consumer_key = :consumer_key 
                 LIMIT 1"
            );
            $stmt->execute([
                'tenant_id' => (string)$tenantId,
                'event_id' => $eventId,
                'consumer_key' => $consumerKey,
            ]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }
}
