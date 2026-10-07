<?php

declare(strict_types=1);

namespace Framework\Adapter\State;

use Framework\Contracts\Extension\CompiledRuntimeSnapshot;
use Framework\Contracts\Extension\ContributionCatalog;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\RuntimeSnapshotRepositoryInterface;
use Framework\Engine\ManifestHydrator;

final class FileExtensionSnapshotRepository implements RuntimeSnapshotRepositoryInterface
{
    private string $snapshotDirectory;
    private ManifestHydrator $hydrator;

    public function __construct(?string $snapshotDirectory = null, ?ManifestHydrator $hydrator = null)
    {
        $this->snapshotDirectory = $snapshotDirectory ?? dirname(__DIR__, 4) . '/storage/framework/snapshots';
        $this->hydrator = $hydrator ?? new ManifestHydrator();
    }

    public function get(ExtensionScope $scope): ?CompiledRuntimeSnapshot
    {
        $pointerFile = $this->snapshotDirectory . '/current_' . $scope->getKey() . '.php';
        if (!file_exists($pointerFile)) {
            return null;
        }

        $pointer = (static function (string $file): mixed {
            return require $file;
        })($pointerFile);

        if (!is_array($pointer) || !isset($pointer['snapshotPath']) || !file_exists((string)$pointer['snapshotPath'])) {
            return null;
        }

        $data = (static function (string $file): mixed {
            return require $file;
        })((string)$pointer['snapshotPath']);

        if (!is_array($data)) {
            return null;
        }

        $rawManifests = (array)($data['manifests'] ?? []);
        $manifests = $this->hydrator->hydrateCollection($rawManifests);
        $catalog = new ContributionCatalog();

        return new CompiledRuntimeSnapshot(
            (int)($data['revision'] ?? 1),
            (array)($data['activeIds'] ?? $data['activeExtensionIds'] ?? []),
            $manifests,
            $catalog,
            (array)($data['routes'] ?? []),
            (array)($data['middlewarePipeline'] ?? []),
            (array)($data['views'] ?? []),
            (array)($data['translations'] ?? []),
            (array)($data['assets'] ?? []),
            (array)($data['commands'] ?? []),
            (array)($data['listeners'] ?? []),
            (array)($data['seo'] ?? []),
            (array)($data['sitemaps'] ?? []),
            (array)($data['allowedJobs'] ?? []),
            (string)($data['fingerprint'] ?? ''),
            (int)($data['timestamp'] ?? time()),
            $scope,
            (string)($data['buildId'] ?? 'v3'),
            (string)($data['schemaVersion'] ?? '3.0'),
            (array)($data['activeCapabilities'] ?? []),
            (array)($data['services'] ?? []),
            (array)($data['themes'] ?? [])
        );
    }

    public function save(CompiledRuntimeSnapshot $snapshot, ?int $expectedRevision = null): bool
    {
        $buildId = $snapshot->getBuildId();
        $buildDir = $this->snapshotDirectory . '/' . $buildId;
        if (!is_dir($buildDir) && !mkdir($buildDir, 0775, true) && !is_dir($buildDir)) {
            return false;
        }

        $targetFile = $buildDir . '/snapshot_' . $snapshot->getScope()->getKey() . '.php';
        $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($snapshot->toArray(), true) . ";\n";

        $tmp = $targetFile . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (file_put_contents($tmp, $code, LOCK_EX) === false) {
            return false;
        }

        if (!rename($tmp, $targetFile)) {
            return false;
        }

        $pointerFile = $this->snapshotDirectory . '/current_' . $snapshot->getScope()->getKey() . '.php';
        $pointerCode = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export([
            'buildId' => $buildId,
            'scope' => $snapshot->getScope()->getKey(),
            'snapshotPath' => $targetFile,
            'publishedAt' => time(),
        ], true) . ";\n";

        $ptrTmp = $pointerFile . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (file_put_contents($ptrTmp, $pointerCode, LOCK_EX) === false) {
            return false;
        }

        return rename($ptrTmp, $pointerFile);
    }

    public function invalidate(ExtensionScope $scope): bool
    {
        $pointerFile = $this->snapshotDirectory . '/current_' . $scope->getKey() . '.php';
        if (file_exists($pointerFile)) {
            return @unlink($pointerFile);
        }
        return true;
    }

    public function invalidateAll(): bool
    {
        $files = glob($this->snapshotDirectory . '/current_*.php') ?: [];
        foreach ($files as $file) {
            @unlink($file);
        }
        return true;
    }
}
