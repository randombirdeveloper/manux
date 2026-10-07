<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\DTO;

final class QuarantineSummary
{
    public function __construct(
        public readonly string $artifactId,
        public readonly string $archivePath,
        public readonly int $totalTables,
        public readonly int $totalRows,
        public readonly array $tableSummaries = [],
        public readonly string $scaffoldCode = '',
        public readonly string $retentionExpiresAt = ''
    ) {
    }

    public function toArray(): array
    {
        return [
            'artifact_id' => $this->artifactId,
            'archive_path' => $this->archivePath,
            'total_tables' => $this->totalTables,
            'total_rows' => $this->totalRows,
            'table_summaries' => $this->tableSummaries,
            'scaffold_code' => $this->scaffoldCode,
            'retention_expires_at' => $this->retentionExpiresAt,
        ];
    }
}
