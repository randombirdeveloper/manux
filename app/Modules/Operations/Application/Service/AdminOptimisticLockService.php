<?php

declare(strict_types=1);

namespace App\Modules\Operations\Application\Service;

use RuntimeException;

final class AdminOptimisticLockService
{
    private array $jobs = [];

    public function computeVersionToken(array|object $entityOrRow): string
    {
        $data = is_object($entityOrRow)
            ? (method_exists($entityOrRow, 'toArray') ? $entityOrRow->toArray() : get_object_vars($entityOrRow))
            : $entityOrRow;

        $id = (string)($data['id'] ?? $data['key'] ?? '');
        $updatedAt = (string)($data['updated_at'] ?? '');
        if ($updatedAt !== '') {
            return hash('sha256', $id . '|' . $updatedAt);
        }

        ksort($data);
        return hash('sha256', $id . '|' . (json_encode($data) ?: ''));
    }

    public function verifyVersionToken(array|object $currentEntityOrRow, string $submittedToken): bool
    {
        $expected = $this->computeVersionToken($currentEntityOrRow);
        return hash_equals($expected, trim($submittedToken));
    }

    public function assertNotStale(array|object $currentEntityOrRow, string $submittedToken): void
    {
        if (!$this->verifyVersionToken($currentEntityOrRow, $submittedToken)) {
            throw new RuntimeException('Record was modified by another administrator. Please reload and try again.');
        }
    }

    public function startJob(string $jobKey, int $totalEstimated = 0): array
    {
        $state = [
            'job_key' => $jobKey,
            'status' => 'running',
            'processed' => 0,
            'total_estimated' => max(0, $totalEstimated),
            'cursor' => 0,
            'progress_percent' => 0.0,
            'started_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $this->jobs[$jobKey] = $state;
        return $state;
    }

    public function advanceJob(string $jobKey, int $processedDelta, int $nextCursor, bool $hasMore): array
    {
        $current = $this->jobs[$jobKey] ?? $this->startJob($jobKey);
        $current['processed'] += max(0, $processedDelta);
        $current['cursor'] = $nextCursor;
        $current['status'] = $hasMore ? 'running' : 'completed';
        $current['updated_at'] = date('Y-m-d H:i:s');

        if ($current['total_estimated'] > 0) {
            $pct = ($current['processed'] / $current['total_estimated']) * 100.0;
            $current['progress_percent'] = $hasMore ? min(99.9, round($pct, 1)) : 100.0;
        } else {
            $current['progress_percent'] = $hasMore ? 50.0 : 100.0;
        }

        $this->jobs[$jobKey] = $current;
        return $current;
    }

    public function getJobState(string $jobKey): ?array
    {
        return $this->jobs[$jobKey] ?? null;
    }
}
