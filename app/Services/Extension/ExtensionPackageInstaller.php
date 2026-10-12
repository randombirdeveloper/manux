<?php

declare(strict_types=1);

namespace App\Services\Extension;

use App\Exceptions\SecurityConfigurationException;
use App\Exceptions\ValidationException;
use Framework\Engine\ExtensionAutoloader;

final class ExtensionPackageInstaller
{
    private readonly ExtensionZipValidator $zipValidator;
    private readonly ExtensionPackageStager $stager;
    private readonly ExtensionEncryptedConfigStore $configStore;

    public function __construct(
        string $pluginsDir = '',
        string $stagingDir = '',
        string $backupsDir = '',
        string $configDir = '',
        ?ExtensionZipValidator $zipValidator = null,
        ?ExtensionPackageStager $stager = null,
        ?ExtensionEncryptedConfigStore $configStore = null
    ) {
        $this->stager = $stager ?? new ExtensionPackageStager($pluginsDir, $stagingDir, $backupsDir, $configDir);
        $this->zipValidator = $zipValidator ?? new ExtensionZipValidator();
        $this->configStore = $configStore ?? new ExtensionEncryptedConfigStore($this->stager);
    }

    public function installFromZip(string $zipPath, bool $verifySignature = true): array
    {
        $validation = $this->validateZipArchive($zipPath);
        if (!$validation['valid']) {
            throw new ValidationException(['package' => [(string)($validation['error'] ?? __('errors.invalid_upload_content'))]]);
        }

        $stagingBase = $this->stager->resolveStagingDir();
        $uniqueId = bin2hex(random_bytes(12));
        $stagingPath = $stagingBase . DIRECTORY_SEPARATOR . $uniqueId;

        if (!mkdir($stagingPath, 0755, true) && !is_dir($stagingPath)) {
            throw new \RuntimeException(__('errors.storage_write_failed'));
        }

        if (!$this->zipValidator->extractValidatedArchive($zipPath, $stagingPath)) {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [__('errors.invalid_upload_content')]]);
        }

        $contentDir = $this->stager->resolveManifestDirectory($stagingPath);
        $manifestPath = $contentDir . DIRECTORY_SEPARATOR . 'extension.json';

        if (!file_exists($manifestPath)) {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [__('errors.entity_metadata_missing', ['entity' => 'extension.json'])]]);
        }

        $manifestData = json_decode((string)file_get_contents($manifestPath), true);
        if (!is_array($manifestData) || empty($manifestData['id']) || !is_string($manifestData['id'])) {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [__('errors.invalid_schema_identifier')]]);
        }

        $extensionId = (string)$manifestData['id'];
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $extensionId) !== 1) {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [__('errors.invalid_schema_identifier')]]);
        }

        if (($manifestData['contractVersion'] ?? null) !== '3.0') {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [__('errors.invalid_upload_content')]]);
        }

        if ($verifySignature && !$this->verifyPackageIntegrity($contentDir, $manifestData)) {
            $this->stager->recursiveDelete($stagingPath);
            throw new SecurityConfigurationException(__('plugins.signature_verification_failed'));
        }

        $pluginsBase = $this->stager->resolvePluginsDir();
        $targetDir = $pluginsBase . DIRECTORY_SEPARATOR . $extensionId;
        $backupPath = is_dir($targetDir) ? $this->backupExisting($extensionId, $targetDir) : null;

        $incomingDir = $pluginsBase . DIRECTORY_SEPARATOR . $extensionId . '.incoming';
        if (is_dir($incomingDir)) {
            $this->stager->recursiveDelete($incomingDir);
        }

        $this->stager->recursiveCopy($contentDir, $incomingDir);
        $this->stager->recursiveDelete($stagingPath);

        if (is_dir($targetDir)) {
            $previousOldDir = $pluginsBase . DIRECTORY_SEPARATOR . $extensionId . '.old';
            if (is_dir($previousOldDir)) {
                $this->stager->recursiveDelete($previousOldDir);
            }
            rename($targetDir, $previousOldDir);
            rename($incomingDir, $targetDir);
            $this->stager->recursiveDelete($previousOldDir);
        } else {
            rename($incomingDir, $targetDir);
        }

        ExtensionAutoloader::getInstance()->clearCache();

        return [
            'id' => $extensionId,
            'version' => (string)($manifestData['version'] ?? '1.0.0'),
            'name' => (string)($manifestData['name'] ?? $extensionId),
            'target_dir' => $targetDir,
            'backup_path' => $backupPath,
        ];
    }

    public function validateZipArchive(string $zipPath): array
    {
        return $this->zipValidator->validateZipArchive($zipPath);
    }

    public function verifyPackageIntegrity(string $stagingDir, array $manifest): bool
    {
        $signer = new \App\Security\ExtensionSigner();
        return $signer->verifyPackage($stagingDir, $manifest);
    }

    public function backupExisting(string $extensionId, string $targetDir): ?string
    {
        return $this->stager->backupExisting($extensionId, $targetDir);
    }

    public function rollback(string $extensionId, string $backupPath, string $targetDir): bool
    {
        return $this->stager->rollback($extensionId, $backupPath, $targetDir);
    }

    public function uninstall(string $extensionId, bool $purgeData = false): bool
    {
        return $this->stager->uninstall($extensionId, $purgeData);
    }

    public function saveEncryptedConfig(string $extensionId, array $config): bool
    {
        return $this->configStore->saveEncryptedConfig($extensionId, $config);
    }

    public function loadEncryptedConfig(string $extensionId): ?array
    {
        return $this->configStore->loadEncryptedConfig($extensionId);
    }
}
