<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\Extension\ExtensionStateSnapshot;
use Framework\Contracts\Extension\ExtensionStateStoreInterface;

final class ExtensionStateResolver
{
    private ExtensionStateRepositoryInterface|ExtensionStateStoreInterface $repository;

    public function __construct(ExtensionStateRepositoryInterface|ExtensionStateStoreInterface $repository)
    {
        $this->repository = $repository;
    }

    public function resolve(array $manifests, ?ExtensionScope $scope = null): ExtensionStateSnapshot
    {
        $targetScope = $scope ?? ExtensionScope::global();
        $dbSnapshot = $this->repository->read($targetScope);
        $overrides = $dbSnapshot->getOverrides();

        $activeIds = [];

        foreach ($manifests as $manifest) {
            if (!$manifest instanceof ExtensionManifest) {
                continue;
            }

            $id = $manifest->getId();
            $mode = $manifest->getActivationMode();

            if ($mode === 'always') {
                $activeIds[] = $id;
                continue;
            }

            if (array_key_exists($id, $overrides)) {
                if ($overrides[$id] === true) {
                    $activeIds[] = $id;
                }
                continue;
            }

            if ($mode === 'default') {
                $activeIds[] = $id;
            }
        }

        $envOverlay = $_ENV['EXTENSIONS_ENABLED'] ?? getenv('EXTENSIONS_ENABLED');
        if (is_string($envOverlay) && trim($envOverlay) !== '') {
            $envIds = array_filter(array_map('trim', explode(',', $envOverlay)));
            foreach ($envIds as $envId) {
                if (($overrides[$envId] ?? null) !== false) {
                    $activeIds[] = $envId;
                }
            }
        }

        $resolvedActiveIds = array_values(array_unique(array_filter($activeIds, 'is_string')));

        return new ExtensionStateSnapshot(
            $targetScope,
            $dbSnapshot->getRevision(),
            $overrides,
            $resolvedActiveIds,
            $dbSnapshot->getCatalogFingerprint(),
            $dbSnapshot->getTimestamp()
        );
    }

    public function resolveActiveIds(array $discoveredIds = [], array $manifests = [], ?ExtensionScope $scope = null): array
    {
        $manifestMap = [];
        foreach ($manifests as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $manifestMap[$manifest->getId()] = $manifest;
            }
        }

        if (empty($manifestMap)) {
            $hydrator = new ManifestHydrator();
            foreach ($discoveredIds as $id) {
                $manifestMap[(string)$id] = $hydrator->hydrate([
                    'id' => (string)$id,
                    'name' => (string)$id,
                    'type' => 'module',
                    'version' => '1.0.0',
                    'contractVersion' => '4.0',
                    'provider' => 'Framework\\DummyProvider',
                    'activation' => ['mode' => 'default', 'mutable' => true],
                    'dependencies' => ['required' => [], 'optional' => [], 'conflicts' => []],
                    'resources' => [],
                    'contributions' => [],
                ]);
            }
        }

        $snapshot = $this->resolve($manifestMap, $scope);
        return $snapshot->getActiveIds();
    }
}
