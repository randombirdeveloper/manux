<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Path;
use App\Database\Connection;
use App\I18n\Translator;
use Framework\Adapter\Database\MigrationCoordinator;
use Framework\Adapter\Source\LocalDirectoryExtensionSource;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Engine\ExtensionAutoloader;
use Framework\Engine\ExtensionStateResolver;
use PDO;
use Throwable;

final class ExtensionTestProfileCommand implements CommandInterface
{
    private const string BACKUP_FILE_PATH = 'framework/extension-test-profile.json';
    private mixed $outputStream;
    private mixed $errorStream;

    public function __construct(
        private readonly ExtensionStateRepositoryInterface $stateStore,
        private readonly Translator $translator,
        private readonly Connection $connection,
        private readonly MigrationCoordinator $coordinator = new MigrationCoordinator(),
        mixed $outputStream = null,
        mixed $errorStream = null
    ) {
        $this->outputStream = is_resource($outputStream) ? $outputStream : STDOUT;
        $this->errorStream = is_resource($errorStream) ? $errorStream : STDERR;
    }

    public function getName(): string
    {
        return 'extension:test-profile';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.test_profile_desc');
    }

    public function execute(array $args): int
    {
        $env = (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production');
        if ($env === 'production') {
            fwrite($this->errorStream, $this->translator->trans('cli.test_profile_env_forbidden', ['env' => $env]) . PHP_EOL);
            return 1;
        }

        $dryRun = in_array('--dry-run', $args, true);
        $action = 'status';
        foreach ($args as $arg) {
            if ($arg !== '--dry-run' && !str_starts_with($arg, '-')) {
                $action = strtolower(trim($arg));
                break;
            }
        }

        $manifests = $this->discoverAppPluginManifests();

        return match ($action) {
            'status' => $this->handleStatus($manifests),
            'enable' => $this->handleEnable($manifests, $dryRun),
            'restore' => $this->handleRestore($dryRun),
            default => $this->handleUnknownAction($action),
        };
    }

    private function handleUnknownAction(string $action): int
    {
        fwrite($this->errorStream, $this->translator->trans('cli.test_profile_invalid_action', ['action' => $action]) . PHP_EOL);
        return 1;
    }

    private function handleStatus(array $manifests): int
    {
        $resolver = new ExtensionStateResolver($this->stateStore);
        $resolved = $resolver->resolve(array_values($manifests), ExtensionScope::global());
        $activeIds = $resolved->getActiveIds();

        $targetIds = array_keys($manifests);
        $activeCount = 0;
        foreach ($targetIds as $id) {
            if (in_array($id, $activeIds, true)) {
                $activeCount++;
            }
        }
        $disabledCount = count($targetIds) - $activeCount;

        fwrite($this->outputStream, $this->translator->trans('cli.test_profile_status_header') . PHP_EOL);
        fwrite($this->outputStream, $this->translator->trans('cli.test_profile_status_summary', [
            'total' => count($targetIds),
            'active' => $activeCount,
            'disabled' => $disabledCount,
        ]) . PHP_EOL);

        $backupPath = Path::storage(self::BACKUP_FILE_PATH);
        if (file_exists($backupPath)) {
            $raw = file_get_contents($backupPath);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            $date = !empty($data['timestamp']) ? date('Y-m-d H:i:s', (int)$data['timestamp']) : '-';
            $rev = (string)($data['revision'] ?? '-');
            fwrite($this->outputStream, $this->translator->trans('cli.test_profile_backup_found', [
                'path' => $backupPath,
                'date' => $date,
                'rev' => $rev,
            ]) . PHP_EOL);
        } else {
            fwrite($this->outputStream, $this->translator->trans('cli.test_profile_backup_not_found') . PHP_EOL);
        }

        return 0;
    }

    private function handleEnable(array $manifests, bool $dryRun): int
    {
        $validationError = $this->validatePreflight($manifests);
        if ($validationError !== null) {
            fwrite($this->errorStream, $this->translator->trans('cli.test_profile_validation_failed', ['error' => $validationError]) . PHP_EOL);
            return 1;
        }

        if ($dryRun) {
            fwrite($this->outputStream, $this->translator->trans('cli.test_profile_dry_run_header') . PHP_EOL);
            fwrite($this->outputStream, $this->translator->trans('cli.test_profile_enabling_start', ['count' => count($manifests)]) . PHP_EOL);
            return 0;
        }

        $currentSnapshot = $this->stateStore->read(ExtensionScope::global());
        $backupPath = Path::storage(self::BACKUP_FILE_PATH);
        $backupDir = dirname($backupPath);
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0755, true);
        }

        $backupPayload = [
            'timestamp' => time(),
            'revision' => $currentSnapshot->getRevision(),
            'overrides' => $currentSnapshot->getOverrides(),
            'active_ids' => $currentSnapshot->getActiveIds(),
        ];
        file_put_contents($backupPath, (string)json_encode($backupPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $overrides = $currentSnapshot->getOverrides();
        foreach (array_keys($manifests) as $id) {
            $overrides[$id] = true;
        }

        try {
            $this->stateStore->commit(ExtensionScope::global(), $currentSnapshot->getRevision(), $overrides);
            $newSnapshot = $this->stateStore->read(ExtensionScope::global());
            ExtensionAutoloader::getInstance()->clearCache();
        } catch (Throwable $e) {
            fwrite($this->errorStream, $this->translator->trans('cli.test_profile_boot_failed', ['error' => $e->getMessage()]) . PHP_EOL);
            return 1;
        }

        try {
            $this->runMigrationsForPlugins($manifests);
        } catch (Throwable $e) {
            $this->stateStore->commit(ExtensionScope::global(), $newSnapshot->getRevision(), $currentSnapshot->getOverrides());
            ExtensionAutoloader::getInstance()->clearCache();
            fwrite($this->errorStream, $this->translator->trans('cli.test_profile_boot_failed', ['error' => $e->getMessage()]) . PHP_EOL);
            return 1;
        }

        ExtensionAutoloader::getInstance()->clearCache();
        $cacheFile = Path::storage('framework/cache/extension-runtime-snapshot.php');
        if (file_exists($cacheFile)) {
            @unlink($cacheFile);
        }

        fwrite($this->outputStream, $this->translator->trans('cli.test_profile_enabling_success', [
            'count' => count($manifests),
            'rev' => $newSnapshot->getRevision(),
        ]) . PHP_EOL);

        return 0;
    }

    private function handleRestore(bool $dryRun): int
    {
        $backupPath = Path::storage(self::BACKUP_FILE_PATH);
        if (!file_exists($backupPath)) {
            fwrite($this->errorStream, $this->translator->trans('cli.test_profile_restore_no_backup', ['path' => $backupPath]) . PHP_EOL);
            return 1;
        }

        $raw = file_get_contents($backupPath);
        $backupData = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($backupData) || !isset($backupData['overrides'])) {
            fwrite($this->errorStream, $this->translator->trans('cli.test_profile_restore_no_backup', ['path' => $backupPath]) . PHP_EOL);
            return 1;
        }

        if ($dryRun) {
            fwrite($this->outputStream, $this->translator->trans('cli.test_profile_dry_run_header') . PHP_EOL);
            fwrite($this->outputStream, $this->translator->trans('cli.test_profile_restoring_start') . PHP_EOL);
            return 0;
        }

        $currentSnapshot = $this->stateStore->read(ExtensionScope::global());
        $restoredOverrides = (array)$backupData['overrides'];
        $this->stateStore->commit(ExtensionScope::global(), $currentSnapshot->getRevision(), $restoredOverrides);
        $newSnapshot = $this->stateStore->read(ExtensionScope::global());

        ExtensionAutoloader::getInstance()->clearCache();
        $cacheFile = Path::storage('framework/cache/extension-runtime-snapshot.php');
        if (file_exists($cacheFile)) {
            @unlink($cacheFile);
        }
        @unlink($backupPath);

        fwrite($this->outputStream, $this->translator->trans('cli.test_profile_restoring_success', [
            'rev' => $newSnapshot->getRevision(),
        ]) . PHP_EOL);

        return 0;
    }

    private function validatePreflight(array $manifests): ?string
    {
        foreach ($manifests as $id => $manifest) {
            $providerClass = $manifest->getProviderClass();
            if ($providerClass === '' || !class_exists($providerClass)) {
                return $providerClass . ' not found for plugin ' . $id;
            }
        }
        return null;
    }

    private function runMigrationsForPlugins(array $manifests): void
    {
        $pdo = $this->connection->getPdo();
        if (!$pdo instanceof PDO) {
            return;
        }

        $migrationsByExtension = [];
        foreach ($manifests as $id => $manifest) {
            $providerClass = $manifest->getProviderClass();
            if (class_exists($providerClass)) {
                $provider = new $providerClass();
                if ($provider instanceof MigrationContributorInterface) {
                    $migrationsByExtension[$id] = $provider->migrations();
                }
            }
        }

        if (!empty($migrationsByExtension)) {
            $this->coordinator->migrate($pdo, $migrationsByExtension);
        }
    }

    private function discoverAppPluginManifests(): array
    {
        $source = new LocalDirectoryExtensionSource([Path::app('Plugins')]);
        $manifests = [];
        foreach ($source->discover() as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $manifests[$manifest->getId()] = $manifest;
            }
        }
        return $manifests;
    }
}
