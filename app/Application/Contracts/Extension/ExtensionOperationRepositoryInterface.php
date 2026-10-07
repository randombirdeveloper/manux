<?php

declare(strict_types=1);

namespace App\Application\Contracts\Extension;

use App\Domain\Extension\ValueObjects\ExtensionOperationPlan;
use App\Domain\Extension\ValueObjects\ExtensionOperationResult;

interface ExtensionOperationRepositoryInterface
{
    public function createOperation(ExtensionOperationPlan $plan): int;

    public function recordStep(int $operationId, string $stepName, string $status, int $durationMs = 0, ?string $errorMessage = null, ?array $output = null): void;

    public function completeOperation(int $operationId, ExtensionOperationResult $result): void;

    public function getOperation(int $operationId): ?array;

    public function getOperationByUuid(string $uuid): ?array;

    public function listOperations(int $limit = 20, int $offset = 0): array;

    public function findUnfinishedOperations(): array;
}
