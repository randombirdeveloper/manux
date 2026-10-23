<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\DTO;

final class PluginRuleCatalog
{
    private array $rules = [];

    public function __construct(array $rules = [])
    {
        $this->rules = $rules;
    }

    public function addRule(
        string $sourcePluginId,
        ?string $targetPluginId,
        string $matchType,
        int $confidenceScore,
        array $tableSignatures = [],
        array $columnSignatures = [],
        array $caveats = []
    ): self {
        $this->rules[$sourcePluginId] = [
            'source_plugin_id' => $sourcePluginId,
            'target_plugin_id' => $targetPluginId,
            'match_type' => $matchType,
            'confidence_score' => $confidenceScore,
            'table_signatures' => $tableSignatures,
            'column_signatures' => $columnSignatures,
            'caveats' => $caveats,
        ];
        return $this;
    }

    public function findRule(string $sourcePluginId): ?array
    {
        return $this->rules[$sourcePluginId] ?? null;
    }

    public function matchByTableSignatures(array $tables): array
    {
        $matches = [];
        foreach ($this->rules as $id => $rule) {
            $requiredTables = (array)($rule['table_signatures'] ?? []);
            if (!empty($requiredTables)) {
                $intersect = array_intersect($requiredTables, $tables);
                if (count($intersect) === count($requiredTables)) {
                    $matches[$id] = $rule;
                }
            }
        }
        return $matches;
    }

    public function all(): array
    {
        return $this->rules;
    }

    public function getAllRules(): array
    {
        return $this->rules;
    }
}

