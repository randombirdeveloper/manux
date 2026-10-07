<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\DTO;

final class SchemaDetectionResult
{
    public function __construct(
        public readonly bool $valid,
        public readonly string $platform,
        public readonly string $detectedVersion,
        public readonly string $tablePrefix,
        public readonly string $charset,
        public readonly array $tablesFound = [],
        public readonly array $missingTables = [],
        public readonly ?string $errorMessage = null
    ) {
    }

    public function toArray(): array
    {
        return [
            'valid' => $this->valid,
            'platform' => $this->platform,
            'detected_version' => $this->detectedVersion,
            'table_prefix' => $this->tablePrefix,
            'charset' => $this->charset,
            'tables_found' => $this->tablesFound,
            'missing_tables' => $this->missingTables,
            'error_message' => $this->errorMessage,
        ];
    }
}
