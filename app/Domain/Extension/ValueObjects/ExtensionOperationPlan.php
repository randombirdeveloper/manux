<?php

declare(strict_types=1);

namespace App\Domain\Extension\ValueObjects;

final readonly class ExtensionOperationPlan
{
    public function __construct(
        public string $operationUuid,
        public string $extensionId,
        public string $operationType,
        public ?string $fromVersion,
        public string $toVersion,
        public ?int $actorId,
        public ?string $idempotencyKey,
        public CompatibilityReport $compatibility,
        public CapabilityDiff $capabilityDiff,
        public TrustVerdict $trustVerdict,
        public array $steps = [],
        public ?string $packageZipPath = null
    ) {
    }

    public function toArray(): array
    {
        return [
            'operation_uuid' => $this->operationUuid,
            'extension_id' => $this->extensionId,
            'operation_type' => $this->operationType,
            'from_version' => $this->fromVersion,
            'to_version' => $this->toVersion,
            'actor_id' => $this->actorId,
            'idempotency_key' => $this->idempotencyKey,
            'compatibility' => $this->compatibility->toArray(),
            'capability_diff' => $this->capabilityDiff->toArray(),
            'trust_verdict' => $this->trustVerdict->toArray(),
            'steps' => $this->steps,
        ];
    }
}
