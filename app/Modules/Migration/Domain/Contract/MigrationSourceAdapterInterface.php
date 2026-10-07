<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

use App\Modules\Migration\Domain\DTO\InventoryAnalysisResult;
use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;
use App\Modules\Migration\Domain\DTO\SchemaDetectionResult;

interface MigrationSourceAdapterInterface
{
    public function getPlatformId(): string;

    public function getDisplayName(): string;

    public function getSupportedVersions(): array;

    public function detectSchema(SourceConnectionInterface $source): SchemaDetectionResult;

    public function analyzeInventory(SourceConnectionInterface $source): InventoryAnalysisResult;

    public function getRuleCatalog(): PluginRuleCatalog;

    public function getSupportedEntities(): array;

    public function createStreamReader(string $entityType, SourceConnectionInterface $source, array $options = []): StreamReaderInterface;
}
