<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Database\Connection;
use App\Database\EntityManager;

class OnboardingService
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
    }

    public function getProgress(int $userId, string $tenantId = 'default'): array
    {
        if ($userId <= 0) {
            return [
                'current_step' => 1,
                'is_completed' => false,
                'skipped_at' => null,
                'completed_at' => null,
                'selected_interests' => [],
            ];
        }

        try {
            $row = $this->em->query('user_onboarding_progress')
                ->where('user_id', $userId)
                ->where('tenant_id', $tenantId)
                ->first();

            if ($row) {
                return [
                    'current_step' => (int)$row['current_step'],
                    'is_completed' => (bool)$row['is_completed'],
                    'skipped_at' => $row['skipped_at'],
                    'completed_at' => $row['completed_at'],
                    'selected_interests' => !empty($row['selected_interests_json']) ? json_decode((string)$row['selected_interests_json'], true) : [],
                ];
            }
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }

        return [
            'current_step' => 1,
            'is_completed' => false,
            'skipped_at' => null,
            'completed_at' => null,
            'selected_interests' => [],
        ];
    }

    public function saveStep(int $userId, int $step, array $data = [], string $tenantId = 'default'): void
    {
        if ($userId <= 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $isCompleted = $step >= 3 ? 1 : 0;
        $completedAt = $isCompleted ? $now : null;

        $interestsJson = isset($data['interests']) ? json_encode($data['interests']) : null;

        $record = [
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'current_step' => $step,
            'is_completed' => $isCompleted,
            'completed_at' => $completedAt,
            'selected_interests_json' => $interestsJson,
            'updated_at' => $now,
        ];

        try {
            $this->em->query('user_onboarding_progress')->upsert($record, ['tenant_id', 'user_id'], array_keys($record));
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function skip(int $userId, string $tenantId = 'default'): void
    {
        if ($userId <= 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $record = [
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'current_step' => 3,
            'is_completed' => 1,
            'skipped_at' => $now,
            'completed_at' => $now,
            'updated_at' => $now,
        ];

        try {
            $this->em->query('user_onboarding_progress')->upsert($record, ['tenant_id', 'user_id'], array_keys($record));
        } catch (\Throwable $e) {
            error_log($e->getMessage());
        }
    }
}
