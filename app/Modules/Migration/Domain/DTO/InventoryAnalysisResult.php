<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\DTO;

final class InventoryAnalysisResult
{
    public function __construct(
        public readonly array $counts,
        public readonly array $pluginsFound,
        public readonly array $unknownTables,
        public readonly int $estimatedDiskBytes,
        public readonly array $storagePaths = [],
        public readonly array $customFields = []
    ) {
    }

    public function toArray(): array
    {
        return [
            'counts' => $this->counts,
            'plugins_found' => $this->pluginsFound,
            'unknown_tables' => $this->unknownTables,
            'estimated_disk_bytes' => $this->estimatedDiskBytes,
            'storage_paths' => $this->storagePaths,
            'custom_fields' => $this->customFields,
        ];
    }
}
