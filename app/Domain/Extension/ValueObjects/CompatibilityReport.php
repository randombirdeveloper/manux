<?php

declare(strict_types=1);

namespace App\Domain\Extension\ValueObjects;

final readonly class CompatibilityReport
{
    public function __construct(
        public bool $isCompatible,
        public string $coreVersion,
        public string $phpVersion,
        public string $contractVersion,
        public array $missingDependencies = [],
        public array $conflicts = [],
        public array $warnings = []
    ) {
    }

    public function toArray(): array
    {
        return [
            'is_compatible' => $this->isCompatible,
            'core_version' => $this->coreVersion,
            'php_version' => $this->phpVersion,
            'contract_version' => $this->contractVersion,
            'missing_dependencies' => $this->missingDependencies,
            'conflicts' => $this->conflicts,
            'warnings' => $this->warnings,
        ];
    }
}
