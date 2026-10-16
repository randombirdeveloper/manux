<?php

declare(strict_types=1);

namespace App\Services\Extension;

use App\Exceptions\SecurityConfigurationException;
use App\Exceptions\ValidationException;
use Framework\Engine\ExtensionAutoloader;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\ManifestValidator;

final class ExtensionPackageInstaller
{
    private readonly ExtensionZipValidator $zipValidator;
    private readonly ExtensionPackageStager $stager;
    private readonly ExtensionEncryptedConfigStore $configStore;
    private readonly ExtensionSecurityPolicy $securityPolicy;

    public function __construct(
        string $pluginsDir = '',
        string $stagingDir = '',
        string $backupsDir = '',
        string $configDir = '',
        ?ExtensionZipValidator $zipValidator = null,
        ?ExtensionPackageStager $stager = null,
        ?ExtensionEncryptedConfigStore $configStore = null,
        ?ExtensionSecurityPolicy $securityPolicy = null
    ) {
        $this->stager = $stager ?? new ExtensionPackageStager($pluginsDir, $stagingDir, $backupsDir, $configDir);
        $this->zipValidator = $zipValidator ?? new ExtensionZipValidator();
        $this->configStore = $configStore ?? new ExtensionEncryptedConfigStore($this->stager);
        $this->securityPolicy = $securityPolicy ?? ExtensionSecurityPolicy::fromConfig();
    }

    public function installFromZip(string $zipPath, ?string $expectedExtensionId = null): array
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
        if (preg_match('/^[a-z][a-z0-9_]*$/', $extensionId) !== 1) {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [__('errors.invalid_schema_identifier')]]);
        }

        if (($manifestData['contractVersion'] ?? null) !== '4.0') {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [__('errors.invalid_upload_content')]]);
        }

        if ($expectedExtensionId !== null && $extensionId !== $expectedExtensionId) {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [__('errors.invalid_schema_identifier')]]);
        }

        try {
            ManifestValidator::validateRawManifest($manifestData);
            $manifest = (new ManifestHydrator())->hydrate($manifestData, $contentDir);
            (new ManifestValidator(verifyFilesExist: true))->validate($manifest);
            if (($manifestData['type'] ?? null) === 'theme') {
                $contracts = new \App\View\Theme\ThemeContractRegistry(\App\Core\Path::themes(\App\View\Theme\ThemeManifest::BASE_SLUG));
                (new \App\View\Theme\ThemePackageValidator($contracts))->validateDirectory($contentDir);
            }
        } catch (\Throwable $exception) {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [$exception->getMessage()]]);
        }

        try {
            $this->securityPolicy->assertAllowed($contentDir, $manifestData, 'package_upload');
        } catch (SecurityConfigurationException $exception) {
            $this->stager->recursiveDelete($stagingPath);
            throw $exception;
        }

        $pluginsBase = $this->stager->resolvePluginsDir();
        $directoryName = ($manifestData['type'] ?? null) === 'theme'
            ? (string)($manifestData['theme']['slug'] ?? $extensionId)
            : $extensionId;
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $directoryName) !== 1) {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [__('errors.invalid_schema_identifier')]]);
        }
        if (($manifestData['type'] ?? null) === 'theme' && is_dir(\App\Core\Path::themes($directoryName))) {
            $this->stager->recursiveDelete($stagingPath);
            throw new ValidationException(['package' => [__('theme.already_installed')]]);
        }
        $targetDir = $pluginsBase . DIRECTORY_SEPARATOR . $directoryName;
        $backupPath = is_dir($targetDir) ? $this->backupExisting($extensionId, $targetDir) : null;

        $incomingDir = $pluginsBase . DIRECTORY_SEPARATOR . $directoryName . '.incoming';
        if (is_dir($incomingDir)) {
            $this->stager->recursiveDelete($incomingDir);
        }

        $this->stager->recursiveCopy($contentDir, $incomingDir);
        $this->stager->recursiveDelete($stagingPath);

        if (is_dir($targetDir)) {
            $previousOldDir = $pluginsBase . DIRECTORY_SEPARATOR . $directoryName . '.old';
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
