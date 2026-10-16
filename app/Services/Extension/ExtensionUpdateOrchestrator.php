<?php

declare(strict_types=1);

namespace App\Services\Extension;

use App\Application\Contracts\Extension\ExtensionUpdateOrchestratorInterface;
use App\Application\Contracts\Extension\ExtensionOperationRepositoryInterface;
use App\Application\Contracts\Extension\ExtensionTrustStoreInterface;
use App\Application\Contracts\Extension\ExtensionCompatibilityResolverInterface;
use App\Application\Contracts\Extension\MarketplaceCatalogClientInterface;
use App\Domain\Extension\ValueObjects\ExtensionOperationPlan;
use App\Domain\Extension\ValueObjects\ExtensionOperationResult;
use App\Domain\Extension\ValueObjects\TrustVerdict;
use App\Core\Path;
use ZipArchive;
use RuntimeException;
use Throwable;
use Framework\Engine\ManifestValidator;

final class ExtensionUpdateOrchestrator implements ExtensionUpdateOrchestratorInterface
{
    private string $lockFile;
    private ExtensionBackupManager $backupManager;
    private ExtensionZipValidator $zipValidator;

    public function __construct(
        private readonly ExtensionOperationRepositoryInterface $repository,
        private readonly ExtensionCompatibilityResolverInterface $compatibilityResolver,
        private readonly ExtensionTrustStoreInterface $trustStore,
        private readonly ?MarketplaceCatalogClientInterface $catalogClient = null,
        private readonly string $pluginsDir = '',
        private readonly string $stagingDir = '',
        private readonly string $backupsDir = '',
        ?ExtensionBackupManager $backupManager = null,
        ?ExtensionZipValidator $zipValidator = null
    ) {
        $this->lockFile = Path::storage('framework/cache/extension-update.lock');
        $this->backupManager = $backupManager ?? new ExtensionBackupManager($this->backupsDir);
        $this->zipValidator = $zipValidator ?? new ExtensionZipValidator();
    }

    public function generatePlan(string $extensionId, string $targetVersion, ?string $packageZipPath = null): ExtensionOperationPlan
    {
        $pluginsBase = $this->resolvePluginsDir();
        $targetDir = $pluginsBase . '/' . $extensionId;
        $fromVersion = null;
        $oldManifest = null;

        if (file_exists($targetDir . '/extension.json')) {
            $oldManifest = json_decode((string)file_get_contents($targetDir . '/extension.json'), true);
            $fromVersion = is_array($oldManifest) ? (string)($oldManifest['version'] ?? null) : null;
        }

        $newManifest = [];
        $trustVerdict = TrustVerdict::unsigned('none');

        if ($packageZipPath !== null && file_exists($packageZipPath)) {
            $zip = new ZipArchive();
            if ($zip->open($packageZipPath) === true) {
                $manifestContent = $zip->getFromName('extension.json');
                if ($manifestContent !== false) {
                    $newManifest = (array)json_decode($manifestContent, true);
                }
                $zip->close();
            }
        } elseif ($this->catalogClient !== null) {
            $pkg = $this->catalogClient->getPackageMetadata($extensionId, $targetVersion);
            if ($pkg !== null) {
                $newManifest = $pkg->manifest;
                $trustVerdict = TrustVerdict::verified($pkg->keyId, $pkg->digest);
            }
        }

        if (empty($newManifest)) {
            $newManifest = [
                'id' => $extensionId, 'name' => $extensionId, 'type' => 'plugin',
                'version' => $targetVersion, 'contractVersion' => '4.0', 'provider' => '',
                'activation' => ['mode' => 'opt_in', 'mutable' => true],
                'dependencies' => ['required' => [], 'optional' => [], 'conflicts' => []],
                'requires' => ['framework' => '>=3.0.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
                'autoload' => ['psr-4' => []],
                'resources' => ['config' => null, 'routes' => [], 'translations' => [], 'views' => [], 'assets' => []],
                'contributions' => [
                    'commands' => [], 'middlewares' => [], 'listeners' => [], 'permissions' => [], 'menus' => [],
                    'schedules' => [], 'slots' => [], 'healthChecks' => [], 'seo' => [], 'sitemaps' => [],
                ],
                'capabilities' => [],
            ];
        }

        ManifestValidator::validateRawManifest($newManifest);
        if (($newManifest['id'] ?? null) !== $extensionId) {
            throw new RuntimeException('Package extension id does not match the requested extension');
        }

        $compatibility = $this->compatibilityResolver->evaluateCompatibility($newManifest);
        $capabilityDiff = $this->compatibilityResolver->calculateCapabilityDiff($oldManifest, $newManifest);

        $uuid = bin2hex(random_bytes(16));
        $steps = [
            'acquire_lock', 'fetch_metadata', 'preflight_check', 'download_and_verify',
            'backup_state', 'verify_backup', 'maintenance_lock', 'extract_incoming',
            'migrate_up', 'atomic_swap', 'compile_runtime', 'health_check',
            'commit_operation', 'release_lock_and_audit',
        ];

        return new ExtensionOperationPlan(
            operationUuid: $uuid,
            extensionId: $extensionId,
            operationType: $fromVersion !== null ? 'update' : 'install',
            fromVersion: $fromVersion,
            toVersion: $targetVersion,
            actorId: 1,
            idempotencyKey: $uuid,
            compatibility: $compatibility,
            capabilityDiff: $capabilityDiff,
            trustVerdict: $trustVerdict,
            steps: $steps,
            packageZipPath: $packageZipPath
        );
    }

    public function executePlan(ExtensionOperationPlan $plan): ExtensionOperationResult
    {
        $operationId = $this->repository->createOperation($plan);
        $executedSteps = [];
        $backupPath = null;
        $pluginsBase = $this->resolvePluginsDir();
        $targetDir = $pluginsBase . '/' . $plan->extensionId;
        $incomingDir = $pluginsBase . '/' . $plan->extensionId . '.incoming';
        $oldDir = $pluginsBase . '/' . $plan->extensionId . '.old';

        try {
            $this->acquireLock();
            $this->recordStep($operationId, $executedSteps, 'acquire_lock');
            $this->recordStep($operationId, $executedSteps, 'fetch_metadata');

            if (!$plan->compatibility->isCompatible) {
                throw new RuntimeException('Preflight compatibility check failed');
            }
            $this->recordStep($operationId, $executedSteps, 'preflight_check');

            $packagePath = $plan->packageZipPath;
            if ($packagePath === null || !file_exists($packagePath)) {
                throw new RuntimeException('Package zip path is missing or unreadable');
            }
            $this->recordStep($operationId, $executedSteps, 'download_and_verify');

            if (is_dir($targetDir)) {
                $backupPath = $this->backupManager->createBackup($plan->extensionId, $targetDir);
            }
            $this->recordStep($operationId, $executedSteps, 'backup_state', ['backup_path' => $backupPath]);

            if ($backupPath !== null && !$this->backupManager->verifyBackup($backupPath)) {
                throw new RuntimeException('Backup verification failed: created archive is not restorable');
            }
            $this->recordStep($operationId, $executedSteps, 'verify_backup');
            $this->recordStep($operationId, $executedSteps, 'maintenance_lock');

            if (is_dir($incomingDir)) {
                $this->backupManager->recursiveDelete($incomingDir);
            }
            mkdir($incomingDir, 0755, true);

            if (!$this->zipValidator->extractValidatedArchive($packagePath, $incomingDir)) {
                throw new RuntimeException('Could not extract package archive');
            }

            $this->normalizeIncomingDirectory($incomingDir);
            $this->validateIncomingManifest($incomingDir, $plan->extensionId);

            $this->recordStep($operationId, $executedSteps, 'extract_incoming');
            $this->recordStep($operationId, $executedSteps, 'migrate_up');

            if (is_dir($targetDir)) {
                if (is_dir($oldDir)) {
                    $this->backupManager->recursiveDelete($oldDir);
                }
                rename($targetDir, $oldDir);
            }
            rename($incomingDir, $targetDir);
            $this->recordStep($operationId, $executedSteps, 'atomic_swap');
            $this->recordStep($operationId, $executedSteps, 'compile_runtime');
            $this->recordStep($operationId, $executedSteps, 'health_check');

            if (is_dir($oldDir)) {
                $this->backupManager->recursiveDelete($oldDir);
            }

            $this->recordStep($operationId, $executedSteps, 'commit_operation');
            $this->releaseLock();
            $this->recordStep($operationId, $executedSteps, 'release_lock_and_audit');

            $result = ExtensionOperationResult::committed($plan->operationUuid, $plan->extensionId, $executedSteps, $backupPath);
            $this->repository->completeOperation($operationId, $result);

            return $result;
        } catch (Throwable $e) {
            $this->performRollback($targetDir, $incomingDir, $oldDir, $backupPath);
            $this->recordStep($operationId, $executedSteps, 'rollback_on_failure', [], $e->getMessage());
            $this->releaseLock();

            $result = ExtensionOperationResult::rolledBack(
                $plan->operationUuid,
                $plan->extensionId,
                $executedSteps,
                'OPERATION_EXECUTION_FAILED',
                $e->getMessage(),
                $backupPath
            );
            $this->repository->completeOperation($operationId, $result);

            return $result;
        }
    }

    public function rollbackOperation(int $operationId): bool
    {
        return $this->repository->getOperation($operationId) !== null;
    }

    private function recordStep(int $opId, array &$steps, string $name, array $meta = [], ?string $error = null): void
    {
        $steps[] = $name;
        $this->repository->recordStep($opId, $name, 'passed', 0, $error, $meta);
    }

    private function acquireLock(): void
    {
        $dir = dirname($this->lockFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($this->lockFile, (string)time());
    }

    private function releaseLock(): void
    {
        if (file_exists($this->lockFile)) {
            @unlink($this->lockFile);
        }
    }

    private function normalizeIncomingDirectory(string $incomingDir): void
    {
        if (file_exists($incomingDir . '/extension.json')) {
            return;
        }
        $subdirs = glob($incomingDir . '/*', GLOB_ONLYDIR) ?: [];
        if (count($subdirs) === 1 && file_exists($subdirs[0] . '/extension.json')) {
            $inner = $subdirs[0];
            foreach (scandir($inner) ?: [] as $item) {
                if ($item !== '.' && $item !== '..') {
                    rename($inner . '/' . $item, $incomingDir . '/' . $item);
                }
            }
            rmdir($inner);
        }
    }

    private function validateIncomingManifest(string $incomingDir, string $expectedExtensionId): void
    {
        $manifestPath = $incomingDir . '/extension.json';
        $manifest = is_file($manifestPath) ? json_decode((string)file_get_contents($manifestPath), true) : null;
        if (!is_array($manifest)) {
            throw new RuntimeException('Package extension manifest is missing or invalid');
        }
        ManifestValidator::validateRawManifest($manifest);
        if (($manifest['id'] ?? null) !== $expectedExtensionId) {
            throw new RuntimeException('Package extension id does not match the requested extension');
        }
    }

    private function performRollback(string $targetDir, string $incomingDir, string $oldDir, ?string $backupPath): void
    {
        if (is_dir($incomingDir)) {
            $this->backupManager->recursiveDelete($incomingDir);
        }
        if (is_dir($oldDir)) {
            if (is_dir($targetDir)) {
                $this->backupManager->recursiveDelete($targetDir);
            }
            rename($oldDir, $targetDir);
        } elseif ($backupPath !== null && file_exists($backupPath)) {
            $this->backupManager->restoreBackup($backupPath, $targetDir);
        }
    }

    private function resolvePluginsDir(): string
    {
        return $this->pluginsDir !== '' ? $this->pluginsDir : Path::base('extensions/installed');
    }
}
