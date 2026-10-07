<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\DTO;

final class PluginMatchResult
{
    public function __construct(
        public readonly string $sourcePluginId,
        public readonly ?string $targetPluginId,
        public readonly string $matchType,
        public readonly int $confidenceScore,
        public readonly bool $targetInstalled,
        public readonly bool $targetInMarketplace,
        public readonly bool $signedPackage,
        public readonly array $dataToMigrate = [],
        public readonly array $lossNotices = [],
        public readonly array $prerequisites = []
    ) {
    }

    public function toArray(): array
    {
        return [
            'source_plugin_id' => $this->sourcePluginId,
            'target_plugin_id' => $this->targetPluginId,
            'match_type' => $this->matchType,
            'confidence_score' => $this->confidenceScore,
            'target_installed' => $this->targetInstalled,
            'target_in_marketplace' => $this->targetInMarketplace,
            'signed_package' => $this->signedPackage,
            'data_to_migrate' => $this->dataToMigrate,
            'loss_notices' => $this->lossNotices,
            'prerequisites' => $this->prerequisites,
        ];
    }
}
