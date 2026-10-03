<?php

declare(strict_types=1);

namespace App\Plugins\PwaPlugin\Services;

use App\Plugins\PwaPlugin\Infrastructure\Persistence\PwaOfflineSyncRepository;

final class OfflineSyncService
{
    private PwaOfflineSyncRepository $repository;

    public function __construct(?PwaOfflineSyncRepository $repository = null)
    {
        $this->repository = $repository ?? new PwaOfflineSyncRepository();
    }

    public function syncBatch(int $userId, array $mutations, string $tenantId = 'default'): array
    {
        $syncedIds = [];
        $errors = [];
        $syncedCount = 0;
        $failedCount = 0;

        foreach ($mutations as $mutation) {
            if (!is_array($mutation)) {
                $failedCount++;
                continue;
            }

            $mutationId = trim((string)($mutation['client_mutation_id'] ?? ''));
            $actionType = trim((string)($mutation['action_type'] ?? ''));
            $payload = $mutation['payload'] ?? [];

            if ($mutationId === '' || $actionType === '') {
                $failedCount++;
                $errors[] = [
                    'client_mutation_id' => $mutationId,
                    'error' => 'validation.required',
                ];
                continue;
            }

            $existing = $this->repository->findExistingAction($mutationId, $tenantId);

            if ($existing !== null && ($existing['status'] ?? '') === 'synced') {
                $syncedIds[] = $mutationId;
                $syncedCount++;
                continue;
            }

            $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $payloadString = is_string($payloadJson) ? $payloadJson : '{}';

            try {
                $this->executeAction($userId, $actionType, is_array($payload) ? $payload : [], $tenantId);

                if ($existing !== null) {
                    $this->repository->markActionSynced((int)$existing['id']);
                } else {
                    $this->repository->insertSyncedAction($tenantId, $userId, $actionType, $payloadString, $mutationId);
                }

                $syncedIds[] = $mutationId;
                $syncedCount++;
            } catch (\Throwable $e) {
                $failedCount++;
                $errorKey = 'errors.internal_error';
                $errors[] = [
                    'client_mutation_id' => $mutationId,
                    'error' => $errorKey,
                ];

                if ($existing !== null) {
                    $this->repository->markActionFailed((int)$existing['id'], $errorKey);
                } else {
                    $this->repository->insertFailedAction($tenantId, $userId, $actionType, $payloadString, $mutationId, $errorKey);
                }
            }
        }

        return [
            'synced_count' => $syncedCount,
            'failed_count' => $failedCount,
            'synced_ids' => $syncedIds,
            'errors' => $errors,
        ];
    }

    private function executeAction(int $userId, string $actionType, array $payload, string $tenantId): void
    {
        if ($actionType === 'bookmark_toggle') {
            $threadId = (int)($payload['thread_id'] ?? 0);
            if ($threadId <= 0) {
                throw new \InvalidArgumentException('validation.required');
            }
        }
    }
}
