<?php

declare(strict_types=1);

namespace App\Domain\Extension\ValueObjects;

final readonly class CapabilityDiff
{
    public function __construct(
        public array $addedCapabilities = [],
        public array $removedCapabilities = [],
        public array $unchangedCapabilities = [],
        public bool $hasEscalations = false
    ) {
    }

    public function toArray(): array
    {
        return [
            'added' => $this->addedCapabilities,
            'removed' => $this->removedCapabilities,
            'unchanged' => $this->unchangedCapabilities,
            'has_escalations' => $this->hasEscalations,
        ];
    }
}
