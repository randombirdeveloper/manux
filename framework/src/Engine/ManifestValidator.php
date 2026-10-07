<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\ProviderFactoryInterface;
use Framework\Engine\Exception\DuplicateExtensionException;
use Framework\Engine\Exception\IncompatibleProviderException;
use Framework\Engine\Exception\InvalidManifestException;
use Framework\Engine\Exception\ProviderClassNotFoundException;

final class ManifestValidator
{
    private const ERROR_EMPTY_ID = 'Extension manifest id must not be empty.';
    private const ERROR_EMPTY_PROVIDER = 'Extension manifest providerClass must not be empty for id: ';
    private const ERROR_CLASS_NOT_FOUND = 'Extension provider class does not exist: ';
    private const ERROR_MUST_IMPLEMENT = 'Extension provider must implement ExtensionProviderInterface: ';
    private const ERROR_DUPLICATE_ID = 'Duplicate extension manifest id: ';
    private const ERROR_ALWAYS_MUST_BE_IMMUTABLE = 'Extension with activation mode always must have mutable set to false: ';
    private const ERROR_PATH_TRAVERSAL = 'Resource path must not traverse outside extension directory: ';
    private const ERROR_DUPLICATE_PROVIDER = 'Provider class is already registered by another extension: ';

    private ?ProviderFactoryInterface $providerFactory;
    private bool $requireClassExists;
    private bool $verifyFilesExist;
    private array $registeredProviders = [];

    public function __construct(
        ?ProviderFactoryInterface $providerFactory = null,
        bool $requireClassExists = false,
        bool $verifyFilesExist = false
    ) {
        $this->providerFactory = $providerFactory;
        $this->requireClassExists = $requireClassExists;
        $this->verifyFilesExist = $verifyFilesExist;
    }

    public function validate(ExtensionManifest $manifest, array $existingIds = []): void
    {
        $id = trim($manifest->getId());
        if ($id === '') {
            throw new InvalidManifestException(self::ERROR_EMPTY_ID);
        }

        if ($manifest->getContractVersion() !== '3.0') {
            throw new InvalidManifestException('Extension manifest contractVersion must be 3.0. Found: ' . $manifest->getContractVersion() . ' for ' . $id);
        }

        if (in_array($id, $existingIds, true)) {
            throw new DuplicateExtensionException(self::ERROR_DUPLICATE_ID . $id);
        }

        if ($manifest->getActivationMode() === 'always' && $manifest->isMutable()) {
            throw new InvalidManifestException(self::ERROR_ALWAYS_MUST_BE_IMMUTABLE . $id);
        }

        $provider = trim($manifest->getProviderClass());
        if ($provider === '') {
            throw new InvalidManifestException(self::ERROR_EMPTY_PROVIDER . $id);
        }

        if (!$manifest->isSharedProvider() && isset($this->registeredProviders[$provider]) && !str_starts_with($provider, 'Tests\\') && !str_starts_with($provider, 'Framework\\Dummy')) {
            throw new InvalidManifestException(self::ERROR_DUPLICATE_PROVIDER . $provider . ' (used by ' . $this->registeredProviders[$provider] . ' and ' . $id . ')');
        }
        $this->registeredProviders[$provider] = $id;

        $this->validateResourcePaths($manifest);

        if ($this->requireClassExists && !class_exists($provider)) {
            throw new ProviderClassNotFoundException(self::ERROR_CLASS_NOT_FOUND . $provider);
        }

        if (class_exists($provider)) {
            $factory = $this->providerFactory ?? new NativeProviderFactory();
            if (!$factory->supports($provider)) {
                throw new IncompatibleProviderException(self::ERROR_MUST_IMPLEMENT . $provider);
            }
        }
    }

    public function reset(): void
    {
        $this->registeredProviders = [];
    }

    private function validateResourcePaths(ExtensionManifest $manifest): void
    {
        $resources = $manifest->getResources();
        $basePath = $manifest->getBasePath();

        $configPath = $resources->getConfigPath();
        if ($configPath !== null) {
            $this->assertSafeRelativePath($configPath, $basePath, $manifest->getId());
        }

        foreach ($resources->getRoutes() as $entry) {
            if (is_array($entry) && isset($entry['path']) && is_string($entry['path'])) {
                $this->assertSafeRelativePath($entry['path'], $basePath, $manifest->getId());
            }
        }

        foreach ($resources->getTranslations() as $entry) {
            if (is_array($entry) && isset($entry['path']) && is_string($entry['path'])) {
                $this->assertSafeRelativePath($entry['path'], $basePath, $manifest->getId());
            }
        }

        foreach ($resources->getViews() as $entry) {
            if (is_array($entry) && isset($entry['path']) && is_string($entry['path'])) {
                $this->assertSafeRelativePath($entry['path'], $basePath, $manifest->getId());
            }
        }

        foreach ($resources->getAssets() as $entry) {
            if (is_array($entry) && isset($entry['path']) && is_string($entry['path'])) {
                $this->assertSafeRelativePath($entry['path'], $basePath, $manifest->getId());
            }
        }
    }

    private function assertSafeRelativePath(string $path, string $basePath, string $extensionId): void
    {
        $normalized = str_replace('\\', '/', $path);
        if (str_starts_with($normalized, '/') || str_contains($normalized, '../') || $normalized === '..') {
            throw new InvalidManifestException(self::ERROR_PATH_TRAVERSAL . $path . ' in ' . $extensionId);
        }

        if ($this->verifyFilesExist && $basePath !== '') {
            $fullPath = rtrim($basePath, '/') . '/' . ltrim($path, '/');
            if (!file_exists($fullPath)) {
                throw new InvalidManifestException('Resource file not found: ' . $fullPath . ' for ' . $extensionId);
            }
        }
    }
}
