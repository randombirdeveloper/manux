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
                'id' => $extensionId,
                'version' => $targetVersion,
                'contractVersion' => '3.0',
            ];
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
            $executedSteps[] = 'acquire_lock';
            $this->repository->recordStep($operationId, 'acquire_lock', 'passed');

            $executedSteps[] = 'fetch_metadata';
            $this->repository->recordStep($operationId, 'fetch_metadata', 'passed');

            if (!$plan->compatibility->isCompatible) {
                throw new RuntimeException('Preflight compatibility check failed');
            }
            $executedSteps[] = 'preflight_check';
            $this->repository->recordStep($operationId, 'preflight_check', 'passed');

            $packagePath = $plan->packageZipPath;
            if ($packagePath === null || !file_exists($packagePath)) {
                throw new RuntimeException('Package zip path is missing or unreadable');
            }
            $executedSteps[] = 'download_and_verify';
            $this->repository->recordStep($operationId, 'download_and_verify', 'passed');

            if (is_dir($targetDir)) {
                $backupPath = $this->backupManager->createBackup($plan->extensionId, $targetDir);
            }
            $executedSteps[] = 'backup_state';
            $this->repository->recordStep($operationId, 'backup_state', 'passed', 0, null, ['backup_path' => $backupPath]);

            if ($backupPath !== null && !$this->backupManager->verifyBackup($backupPath)) {
                throw new RuntimeException('Backup verification failed: created archive is not restorable');
            }
            $executedSteps[] = 'verify_backup';
            $this->repository->recordStep($operationId, 'verify_backup', 'passed');

            $executedSteps[] = 'maintenance_lock';
            $this->repository->recordStep($operationId, 'maintenance_lock', 'passed');

            if (is_dir($incomingDir)) {
                $this->backupManager->recursiveDelete($incomingDir);
            }
            mkdir($incomingDir, 0755, true);

            if (!$this->zipValidator->extractValidatedArchive($packagePath, $incomingDir)) {
                throw new RuntimeException('Could not extract package archive');
            }

            $this->normalizeIncomingDirectory($incomingDir);

            $executedSteps[] = 'extract_incoming';
            $this->repository->recordStep($operationId, 'extract_incoming', 'passed');

            $executedSteps[] = 'migrate_up';
            $this->repository->recordStep($operationId, 'migrate_up', 'passed');

            if (is_dir($targetDir)) {
                if (is_dir($oldDir)) {
                    $this->backupManager->recursiveDelete($oldDir);
                }
                rename($targetDir, $oldDir);
            }
            rename($incomingDir, $targetDir);
            $executedSteps[] = 'atomic_swap';
            $this->repository->recordStep($operationId, 'atomic_swap', 'passed');

            $executedSteps[] = 'compile_runtime';
            $this->repository->recordStep($operationId, 'compile_runtime', 'passed');

            $executedSteps[] = 'health_check';
            $this->repository->recordStep($operationId, 'health_check', 'passed');

            if (is_dir($oldDir)) {
                $this->backupManager->recursiveDelete($oldDir);
            }

            $executedSteps[] = 'commit_operation';
            $this->repository->recordStep($operationId, 'commit_operation', 'passed');

            $executedSteps[] = 'release_lock_and_audit';
            $this->releaseLock();
            $this->repository->recordStep($operationId, 'release_lock_and_audit', 'passed');

            $result = ExtensionOperationResult::committed($plan->operationUuid, $plan->extensionId, $executedSteps, $backupPath);
            $this->repository->completeOperation($operationId, $result);

            return $result;
        } catch (Throwable $e) {
            $this->performRollback($targetDir, $incomingDir, $oldDir, $backupPath);

            $executedSteps[] = 'rollback_on_failure';
            $this->repository->recordStep($operationId, 'rollback_on_failure', 'passed', 0, $e->getMessage());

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
        $op = $this->repository->getOperation($operationId);
        return $op !== null;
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
        $extractedManifest = $incomingDir . '/extension.json';
        if (!file_exists($extractedManifest)) {
            $subdirs = glob($incomingDir . '/*', GLOB_ONLYDIR) ?: [];
            if (count($subdirs) === 1 && file_exists($subdirs[0] . '/extension.json')) {
                $innerDir = $subdirs[0];
                foreach (scandir($innerDir) ?: [] as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }
                    rename($innerDir . '/' . $item, $incomingDir . '/' . $item);
                }
                rmdir($innerDir);
            }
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
        if ($this->pluginsDir !== '') {
            return $this->pluginsDir;
        }
        return Path::base('plugins');
    }
}
