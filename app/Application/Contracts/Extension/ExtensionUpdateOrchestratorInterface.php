<?php

declare(strict_types=1);

namespace App\Application\Contracts\Extension;

use App\Domain\Extension\ValueObjects\ExtensionOperationPlan;
use App\Domain\Extension\ValueObjects\ExtensionOperationResult;

interface ExtensionUpdateOrchestratorInterface
{
    public function generatePlan(string $extensionId, string $targetVersion, ?string $packageZipPath = null): ExtensionOperationPlan;

    public function executePlan(ExtensionOperationPlan $plan): ExtensionOperationResult;

    public function rollbackOperation(int $operationId): bool;
}
