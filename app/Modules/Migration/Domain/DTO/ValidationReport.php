<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\DTO;

final class ValidationReport
{
    public function __construct(
        public readonly bool $passed,
        public readonly array $entityCounts,
        public readonly array $integrityChecks,
        public readonly int $criticalIssueCount,
        public readonly int $warningCount,
        public readonly array $unresolvedRelations = [],
        public readonly array $fileVerification = []
    ) {
    }

    public function toArray(): array
    {
        return [
            'passed' => $this->passed,
            'entity_counts' => $this->entityCounts,
            'integrity_checks' => $this->integrityChecks,
            'critical_issue_count' => $this->criticalIssueCount,
            'warning_count' => $this->warningCount,
            'unresolved_relations' => $this->unresolvedRelations,
            'file_verification' => $this->fileVerification,
        ];
    }
}
