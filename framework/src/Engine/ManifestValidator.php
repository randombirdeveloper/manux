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
    private const REQUIRED_FIELDS = [
        'id', 'name', 'type', 'version', 'contractVersion', 'activation', 'dependencies',
        'requires', 'autoload', 'resources', 'contributions', 'capabilities',
    ];
    private const RESOURCE_FIELDS = ['config', 'routes', 'translations', 'views', 'assets'];
    private const CONTRIBUTION_FIELDS = [
        'commands', 'middlewares', 'listeners', 'permissions', 'menus', 'schedules',
        'slots', 'healthChecks', 'seo', 'sitemaps',
    ];
    private const ERROR_EMPTY_ID = 'Extension manifest id must not be empty.';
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

        if (preg_match('/^[a-z][a-z0-9_]*$/', $id) !== 1) {
            throw new InvalidManifestException('Extension manifest id must be lowercase snake_case: ' . $id);
        }

        if ($manifest->getContractVersion() !== '4.0') {
            throw new InvalidManifestException('Extension manifest contractVersion must be 4.0. Found: ' . $manifest->getContractVersion() . ' for ' . $id);
        }

        if (in_array($id, $existingIds, true)) {
            throw new DuplicateExtensionException(self::ERROR_DUPLICATE_ID . $id);
        }

        if ($manifest->getActivationMode() === 'always' && $manifest->isMutable()) {
            throw new InvalidManifestException(self::ERROR_ALWAYS_MUST_BE_IMMUTABLE . $id);
        }

        $provider = trim($manifest->getProviderClass());
        if ($provider !== '') {
            if (!$manifest->isSharedProvider() && isset($this->registeredProviders[$provider]) && !str_starts_with($provider, 'Tests\\') && !str_starts_with($provider, 'Framework\\Dummy')) {
                throw new InvalidManifestException(self::ERROR_DUPLICATE_PROVIDER . $provider . ' (used by ' . $this->registeredProviders[$provider] . ' and ' . $id . ')');
            }
            $this->registeredProviders[$provider] = $id;

            if ($this->requireClassExists && !class_exists($provider)) {
                throw new ProviderClassNotFoundException(self::ERROR_CLASS_NOT_FOUND . $provider);
            }

            if (class_exists($provider, $this->requireClassExists)) {
                $factory = $this->providerFactory ?? new NativeProviderFactory();
                if (!$factory->supports($provider)) {
                    throw new IncompatibleProviderException(self::ERROR_MUST_IMPLEMENT . $provider);
                }
            }
        }

        $this->validateResourcePaths($manifest);
    }

    public static function validateRawManifest(array $data): void
    {
        $allowedFields = [
            'id', 'name', 'type', 'version', 'contractVersion', 'author', 'description',
            'provider', 'sharedProvider', 'activation', 'dependencies', 'requires',
            'autoload', 'resources', 'contributions', 'capabilities', 'integrity',
            'migration', 'theme', 'admin', 'basePath',
        ];

        foreach (array_keys($data) as $key) {
            if (!in_array($key, $allowedFields, true)) {
                throw new InvalidManifestException('Unknown field in extension manifest: ' . $key);
            }
        }

        foreach (self::REQUIRED_FIELDS as $field) {
            if (!array_key_exists($field, $data)) {
                throw new InvalidManifestException('Missing required extension manifest field: ' . $field);
            }
        }

        if (($data['contractVersion'] ?? null) !== '4.0') {
            throw new InvalidManifestException('Extension manifest contractVersion must be 4.0.');
        }

        if (!in_array($data['type'] ?? null, ['plugin', 'theme', 'module', 'platform'], true)) {
            throw new InvalidManifestException('Extension manifest type is invalid.');
        }

        if (isset($data['resources']) && (!is_array($data['resources']) || ($data['resources'] !== [] && array_is_list($data['resources'])))) {
            throw new InvalidManifestException('Field "resources" must be an object.');
        }

        if (isset($data['contributions']) && (!is_array($data['contributions']) || ($data['contributions'] !== [] && array_is_list($data['contributions'])))) {
            throw new InvalidManifestException('Field "contributions" must be an object.');
        }

        self::validateObjectKeys((array)$data['resources'], self::RESOURCE_FIELDS, 'resources');
        self::validateObjectKeys((array)$data['contributions'], self::CONTRIBUTION_FIELDS, 'contributions');
        self::validateResourceEntries((array)$data['resources']);
        self::validateSlotEntries((array)($data['contributions']['slots'] ?? []));

        if (!is_array($data['capabilities']) || !self::containsOnlyStrings($data['capabilities'])) {
            throw new InvalidManifestException('Field "capabilities" must be a list of strings.');
        }

        if (($data['type'] ?? null) === 'theme') {
            ThemeManifestRules::validate($data);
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

    private static function validateObjectKeys(array $object, array $allowed, string $field): void
    {
        foreach (array_keys($object) as $key) {
            if (!in_array($key, $allowed, true)) {
                throw new InvalidManifestException('Unknown field in extension manifest ' . $field . ': ' . $key);
            }
        }
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $object)) {
                throw new InvalidManifestException('Missing field in extension manifest ' . $field . ': ' . $key);
            }
        }
    }

    private static function validateResourceEntries(array $resources): void
    {
        if (isset($resources['config']) && $resources['config'] !== null) {
            self::validateResourceEntry($resources['config'], 'config');
        }

        foreach (['routes', 'translations', 'views', 'assets'] as $type) {
            $entries = $resources[$type] ?? [];
            if (!is_array($entries)) {
                throw new InvalidManifestException('Resource field must be a list: ' . $type);
            }
            foreach ($entries as $entry) {
                self::validateResourceEntry($entry, $type);
            }
        }
    }

    private static function validateResourceEntry(mixed $entry, string $type): void
    {
        if (!is_array($entry) || !isset($entry['path']) || !is_string($entry['path']) || $entry['path'] === '') {
            throw new InvalidManifestException('Resource entry must contain a non-empty path: ' . $type);
        }

        $registration = $entry['registration'] ?? 'declarative';
        if (!in_array($registration, ['declarative', 'provider'], true)) {
            throw new InvalidManifestException('Resource registration must be declarative or provider: ' . $type);
        }
    }

    private static function validateSlotEntries(array $entries): void
    {
        foreach ($entries as $entry) {
            if (!is_array($entry) || !is_string($entry['slot'] ?? null) || !is_string($entry['template'] ?? null)) {
                throw new InvalidManifestException('Slot contributions require slot and template identifiers.');
            }
            foreach (array_keys($entry) as $field) {
                if (!in_array($field, ['slot', 'template', 'priority', 'props'], true)) {
                    throw new InvalidManifestException('Unknown slot contribution field: ' . $field);
                }
            }
            if (isset($entry['priority']) && !is_int($entry['priority'])) {
                throw new InvalidManifestException('Slot contribution priority must be an integer.');
            }
            if (isset($entry['props']) && !is_array($entry['props'])) {
                throw new InvalidManifestException('Slot contribution props must be an object.');
            }
        }
    }

    private static function containsOnlyStrings(array $values): bool
    {
        foreach ($values as $value) {
            if (!is_string($value) || $value === '') {
                return false;
            }
        }
        return true;
    }

}
