<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Service;

use App\Modules\Migration\Domain\DTO\PluginMatchResult;
use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;

final class PluginMatcherService
{
    public function __construct(
        private readonly ?ExtensionStateRepositoryInterface $stateRepo = null,
        private readonly array $installedPlugins = []
    ) {
    }

    public function matchPlugins(
        array $sourcePlugins,
        array $sourceTables,
        PluginRuleCatalog $ruleCatalog
    ): array {
        $results = [];

        foreach ($sourcePlugins as $sourcePlugin) {
            $pluginId = is_array($sourcePlugin) ? (string)($sourcePlugin['id'] ?? '') : (string)$sourcePlugin;
            if ($pluginId === '') {
                continue;
            }

            $rule = $ruleCatalog->findRule($pluginId);
            if ($rule !== null) {
                $targetId = $rule['target_plugin_id'];
                $matchType = (string)$rule['match_type'];
                $confidence = (int)$rule['confidence_score'];
                $caveats = (array)($rule['caveats'] ?? []);

                $installed = $this->isTargetInstalled($targetId);

                $results[] = new PluginMatchResult(
                    $pluginId,
                    $targetId,
                    $matchType,
                    $confidence,
                    $installed,
                    true,
                    true,
                    $this->resolveDataScope($matchType),
                    $caveats,
                    $targetId !== null ? [$targetId] : []
                );
                continue;
            }

            $matchedByTables = $ruleCatalog->matchByTableSignatures($sourceTables);
            if (isset($matchedByTables[$pluginId])) {
                $rule = $matchedByTables[$pluginId];
                $targetId = $rule['target_plugin_id'];
                $installed = $this->isTargetInstalled($targetId);

                $results[] = new PluginMatchResult(
                    $pluginId,
                    $targetId,
                    (string)$rule['match_type'],
                    (int)$rule['confidence_score'],
                    $installed,
                    true,
                    true,
                    $this->resolveDataScope((string)$rule['match_type']),
                    (array)($rule['caveats'] ?? []),
                    $targetId !== null ? [$targetId] : []
                );
                continue;
            }

            $results[] = new PluginMatchResult(
                $pluginId,
                null,
                'unmatched',
                0,
                false,
                false,
                false,
                [],
                ['admin.migration.quarantine_notice'],
                []
            );
        }

        return $results;
    }

    private function isTargetInstalled(?string $targetId): bool
    {
        if ($targetId === null || $targetId === '') {
            return false;
        }

        if (in_array($targetId, $this->installedPlugins, true)) {
            return true;
        }

        if ($this->stateRepo !== null) {
            $state = $this->stateRepo->read(ExtensionScope::global());
            return $state->hasOverride($targetId);
        }

        return false;
    }

    private function resolveDataScope(string $matchType): array
    {
        return match ($matchType) {
            'exact' => ['settings', 'content', 'permissions', 'user_data'],
            'compatible' => ['content', 'user_data'],
            'partial' => ['content'],
            default => [],
        };
    }
}
