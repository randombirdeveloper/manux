<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;
use RuntimeException;

final class DependencyResolver
{
    private const ERROR_MISSING_DEPENDENCY = 'Missing required dependency: ';
    private const ERROR_REQUIRED_BY = ' required by ';
    private const ERROR_CIRCULAR_DEPENDENCY = 'Circular dependency detected involving: ';
    private const ERROR_CANNOT_DEACTIVATE = 'Cannot deactivate extension because active extensions depend on it: ';
    private const ERROR_CONFLICT = 'Conflicting extensions cannot be active simultaneously: ';

    public function resolve(array $manifests, array $activeIds): array
    {
        $activeManifestMap = [];
        foreach ($manifests as $manifest) {
            if ($manifest instanceof ExtensionManifest && in_array($manifest->getId(), $activeIds, true)) {
                $activeManifestMap[$manifest->getId()] = $manifest;
            }
        }

        foreach ($activeManifestMap as $id => $manifest) {
            foreach ($manifest->getConflicts() as $conflictId) {
                if (isset($activeManifestMap[$conflictId])) {
                    throw new RuntimeException(self::ERROR_CONFLICT . $id . ' conflicts with ' . $conflictId);
                }
            }
        }

        foreach ($activeManifestMap as $id => $manifest) {
            foreach ($manifest->getRequiredDependencies() as $requiredId) {
                if (!isset($activeManifestMap[$requiredId])) {
                    throw new RuntimeException(self::ERROR_MISSING_DEPENDENCY . $requiredId . self::ERROR_REQUIRED_BY . $id);
                }
            }
        }

        $inDegree = [];
        $adjacencyList = [];
        foreach (array_keys($activeManifestMap) as $id) {
            $inDegree[$id] = 0;
            $adjacencyList[$id] = [];
        }

        foreach ($activeManifestMap as $id => $manifest) {
            foreach ($manifest->getRequiredDependencies() as $depId) {
                if (isset($activeManifestMap[$depId])) {
                    $adjacencyList[$depId][] = $id;
                    $inDegree[$id]++;
                }
            }
        }

        $queue = [];
        foreach ($inDegree as $id => $deg) {
            if ($deg === 0) {
                $queue[] = $id;
            }
        }

        usort($queue, function (string $a, string $b) use ($activeManifestMap): int {
            $manifestA = $activeManifestMap[$a];
            $manifestB = $activeManifestMap[$b];
            if (in_array($a, $manifestB->getOptionalDependencies(), true)) {
                return -1;
            }
            if (in_array($b, $manifestA->getOptionalDependencies(), true)) {
                return 1;
            }
            return strcmp($a, $b);
        });

        $sortedIds = [];
        while (!empty($queue)) {
            $currentId = array_shift($queue);
            $sortedIds[] = $currentId;

            foreach ($adjacencyList[$currentId] as $neighborId) {
                $inDegree[$neighborId]--;
                if ($inDegree[$neighborId] === 0) {
                    $queue[] = $neighborId;
                    sort($queue);
                }
            }
        }

        if (count($sortedIds) !== count($activeManifestMap)) {
            $unresolved = array_diff(array_keys($activeManifestMap), $sortedIds);
            throw new RuntimeException(self::ERROR_CIRCULAR_DEPENDENCY . implode(', ', $unresolved));
        }

        $result = [];
        foreach ($sortedIds as $id) {
            $result[] = $activeManifestMap[$id];
        }

        return $result;
    }

    public function assertCanDeactivate(string $deactivateId, array $activeManifests, array $alsoDeactivating = []): void
    {
        $dependents = [];
        foreach ($activeManifests as $manifest) {
            if (!$manifest instanceof ExtensionManifest) {
                continue;
            }
            if ($manifest->getId() === $deactivateId || in_array($manifest->getId(), $alsoDeactivating, true)) {
                continue;
            }

            if (in_array($deactivateId, $manifest->getRequiredDependencies(), true)) {
                $dependents[] = $manifest->getId();
            }
        }

        if (!empty($dependents)) {
            throw new RuntimeException(self::ERROR_CANNOT_DEACTIVATE . implode(', ', $dependents));
        }
    }

    public function calculateDeactivationPlan(string $targetId, array $activeManifests): array
    {
        $toDeactivate = [$targetId];
        $changed = true;

        while ($changed) {
            $changed = false;
            foreach ($activeManifests as $manifest) {
                if (!$manifest instanceof ExtensionManifest) {
                    continue;
                }
                $id = $manifest->getId();
                if (in_array($id, $toDeactivate, true)) {
                    continue;
                }
                foreach ($manifest->getRequiredDependencies() as $req) {
                    if (in_array($req, $toDeactivate, true)) {
                        $toDeactivate[] = $id;
                        $changed = true;
                        break;
                    }
                }
            }
        }

        return array_values(array_unique($toDeactivate));
    }
}
