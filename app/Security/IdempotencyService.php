<?php

declare(strict_types=1);

namespace App\Security;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;

final class IdempotencyService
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

    public function find(string|int $tenantId, int $userId, string $key): ?array
    {
        $cleanKey = trim($key);
        if ($cleanKey === '') {
            return null;
        }

        $row = $this->entityStore->tableFindOne('idempotency_keys', [
            'tenant_id' => (string)$tenantId,
            'user_id' => $userId,
            'key' => $cleanKey,
        ]);

        if (!is_array($row)) {
            return null;
        }

        $decoded = json_decode((string)($row['response_json'] ?? ''), true);
        if (is_array($decoded)) {
            $row['response_payload'] = $decoded['payload'] ?? '';
            $row['status_code'] = $decoded['status_code'] ?? 200;
            $row['resource_type'] = $decoded['resource_type'] ?? '';
            $row['resource_id'] = $decoded['resource_id'] ?? null;
        } else {
            $row['response_payload'] = (string)($row['response_json'] ?? '');
            $row['status_code'] = 200;
            $row['resource_type'] = '';
            $row['resource_id'] = null;
        }

        return $row;
    }

    public function record(
        string|int $tenantId,
        int $userId,
        string $key,
        mixed $resourceTypeOrPayload = null,
        mixed $resourceIdOrStatusCode = null,
        mixed $responsePayload = null,
        int $statusCode = 200
    ): void {
        $cleanKey = trim($key);
        if ($cleanKey === '') {
            return;
        }

        if ($responsePayload !== null) {
            $actualPayload = $responsePayload;
            $actualStatusCode = $statusCode;
            $resourceType = is_string($resourceTypeOrPayload) ? $resourceTypeOrPayload : '';
            $resourceId = $resourceIdOrStatusCode;
        } else {
            $actualPayload = $resourceTypeOrPayload;
            $actualStatusCode = is_int($resourceIdOrStatusCode) ? $resourceIdOrStatusCode : 200;
            $resourceType = '';
            $resourceId = null;
        }

        $now = date('Y-m-d H:i:s');
        $json = json_encode([
            'status_code' => $actualStatusCode,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'payload' => $actualPayload,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->entityStore->tableUpsert('idempotency_keys', [
            'tenant_id' => (string)$tenantId,
            'user_id' => $userId,
            'key' => $cleanKey,
            'response_json' => $json,
            'created_at' => $now,
        ], ['tenant_id', 'user_id', 'key']);
    }
}
