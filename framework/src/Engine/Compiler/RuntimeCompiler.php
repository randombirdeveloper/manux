<?php

declare(strict_types=1);

namespace Framework\Engine\Compiler;

use Framework\Contracts\Extension\CompiledRuntimeSnapshot;
use Framework\Contracts\Extension\ContributionCatalog;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Engine\ContributionAggregator;
use Framework\Engine\DependencyResolver;
use Framework\Engine\Exception\InvalidManifestException;
use Framework\Engine\Installer\MiddlewareSorter;
use Framework\Engine\ManifestDiscoveryService;
use Framework\Engine\ManifestValidator;
use RuntimeException;

final class RuntimeCompiler
{
    private ManifestDiscoveryService $discoveryService;
    private ManifestValidator $validator;
    private DependencyResolver $dependencyResolver;
    private ExtensionStateRepositoryInterface $stateRepository;
    private string $snapshotDirectory;
    private MiddlewareSorter $middlewareSorter;

    public function __construct(
        ExtensionStateRepositoryInterface $stateRepository,
        ?ManifestDiscoveryService $discoveryService = null,
        ?ManifestValidator $validator = null,
        ?DependencyResolver $dependencyResolver = null,
        ?string $snapshotDirectory = null,
        ?MiddlewareSorter $middlewareSorter = null
    ) {
        $this->stateRepository = $stateRepository;
        $this->validator = $validator ?? new ManifestValidator();
        $this->dependencyResolver = $dependencyResolver ?? new DependencyResolver();
        $this->snapshotDirectory = $snapshotDirectory ?? dirname(__DIR__, 4) . '/storage/framework/snapshots';
        $this->middlewareSorter = $middlewareSorter ?? new MiddlewareSorter();
        $this->discoveryService = $discoveryService ?? new ManifestDiscoveryService([], $this->validator);
    }

    public function compile(ExtensionScope $scope, string $buildId = ''): CompiledRuntimeSnapshot
    {
        $buildId = $buildId !== '' ? $buildId : 'build_' . bin2hex(random_bytes(6));
        $allManifests = $this->discoveryService->discover(true);

        $this->validator->reset();
        $existingIds = [];
        foreach ($allManifests as $manifest) {
            $this->validator->validate($manifest, $existingIds);
            $existingIds[] = $manifest->getId();
        }

        $state = $this->stateRepository->read($scope);
        $overrides = $state->getOverrides();
        $activeIds = $this->resolveActiveIds($allManifests, $overrides);
        $sortedManifests = $this->dependencyResolver->resolve($allManifests, $activeIds);

        $aggregator = new ContributionAggregator();
        $activeManifestMap = [];
        $activeCapabilities = [];

        foreach ($sortedManifests as $manifest) {
            $activeManifestMap[$manifest->getId()] = $manifest;
            $aggregator->collectManifest($manifest);
            foreach ($manifest->getCapabilities() as $capability) {
                $activeCapabilities[] = $capability;
            }
        }

        $activeCapabilities = array_values(array_unique($activeCapabilities));
        $catalog = $aggregator->buildCatalog();
        $middlewarePipeline = $this->middlewareSorter->sort($catalog->getMiddlewares());
        $fingerprint = $this->computeFingerprint($scope, $activeIds, $sortedManifests);
        $timestamp = time();
        $revision = $state->getRevision();

        $snapshot = new CompiledRuntimeSnapshot(
            $revision,
            $activeIds,
            $activeManifestMap,
            $catalog,
            $catalog->getRoutes(),
            $middlewarePipeline,
            $catalog->getViews(),
            $catalog->getTranslations(),
            $catalog->getAssets(),
            $catalog->getCommands(),
            $catalog->getListeners(),
            $catalog->getSeo(),
            $catalog->getSitemaps(),
            [],
            $fingerprint,
            $timestamp,
            $scope,
            $buildId,
            '4.0',
            $activeCapabilities,
            [],
            []
        );

        $this->persistSnapshot($snapshot, $buildId);
        return $snapshot;
    }

    public function compileAllScopes(string $buildId = ''): array
    {
        $buildId = $buildId !== '' ? $buildId : 'build_' . bin2hex(random_bytes(6));
        $snapshots = [];
        $snapshots['global'] = $this->compile(ExtensionScope::global(), $buildId);
        return $snapshots;
    }

    public function publishPointer(string $buildId, ExtensionScope $scope): bool
    {
        $pointerFile = $this->snapshotDirectory . '/current_' . $scope->getKey() . '.php';
        $targetFile = $this->snapshotDirectory . '/' . $buildId . '/snapshot_' . $scope->getKey() . '.php';

        if (!file_exists($targetFile)) {
            throw new RuntimeException("Snapshot target does not exist for build {$buildId}");
        }

        $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export([
            'buildId' => $buildId,
            'scope' => $scope->getKey(),
            'snapshotPath' => $targetFile,
            'publishedAt' => time(),
        ], true) . ";\n";

        return $this->atomicWrite($pointerFile, $code);
    }

    private function resolveActiveIds(array $allManifests, array $overrides): array
    {
        $active = [];
        foreach ($allManifests as $manifest) {
            $id = $manifest->getId();
            if ($manifest->getActivationMode() === 'always') {
                $active[] = $id;
            } elseif (isset($overrides[$id])) {
                if ($overrides[$id] === true) {
                    $active[] = $id;
                }
            } elseif ($manifest->getActivationMode() === 'default') {
                $active[] = $id;
            }
        }

        return array_values(array_unique($active));
    }

    private function computeFingerprint(ExtensionScope $scope, array $activeIds, array $sortedManifests): string
    {
        $manifestSignatures = [];
        foreach ($sortedManifests as $m) {
            $manifestSignatures[$m->getId()] = $m->getVersion() . ':' . $m->getContractVersion();
        }
        ksort($manifestSignatures);

        return hash('xxh128', (string)json_encode([
            'scope' => $scope->getKey(),
            'active' => $activeIds,
            'manifests' => $manifestSignatures,
        ]));
    }

    private function persistSnapshot(CompiledRuntimeSnapshot $snapshot, string $buildId): void
    {
        $buildDir = $this->snapshotDirectory . '/' . $buildId;
        if (!is_dir($buildDir) && !mkdir($buildDir, 0775, true) && !is_dir($buildDir)) {
            throw new RuntimeException("Failed to create build snapshot directory: {$buildDir}");
        }

        $filePath = $buildDir . '/snapshot_' . $snapshot->getScope()->getKey() . '.php';
        $payload = $snapshot->toArray();
        $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($payload, true) . ";\n";

        if (!$this->atomicWrite($filePath, $code)) {
            throw new RuntimeException("Failed to write snapshot atomically: {$filePath}");
        }

        $this->publishPointer($buildId, $snapshot->getScope());
    }

    private function atomicWrite(string $destination, string $content): bool
    {
        $dir = dirname($destination);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $tmp = $destination . '.' . bin2hex(random_bytes(6)) . '.tmp';
        $handle = @fopen($tmp, 'wb');
        if ($handle === false) {
            return false;
        }

        $written = fwrite($handle, $content);
        fflush($handle);
        if (function_exists('fsync')) {
            @fsync($handle);
        }
        fclose($handle);

        if ($written === false || $written !== strlen($content)) {
            @unlink($tmp);
            return false;
        }

        $renamed = rename($tmp, $destination);
        if ($renamed && function_exists('opcache_invalidate')) {
            @opcache_invalidate($destination, true);
        }

        return $renamed;
    }
}
