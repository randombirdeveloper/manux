<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class ExtensionManifest
{
    private string $id;
    private string $name;
    private ExtensionType $type;
    private string $version;
    private string $contractVersion;
    private string $providerClass;
    private bool $sharedProvider;
    private array $activation;
    private array $dependencies;
    private array $autoload;
    private ManifestResources $resources;
    private ManifestContributions $contributions;
    private array $admin;
    private array $capabilities;
    private array $requires;
    private array $integrity;
    private array $migration;
    private string $basePath;
    private string $author;
    private string $description;
    private ?array $theme;

    public function __construct(
        string $id,
        string|ExtensionType $name,
        ExtensionType|string $type = ExtensionType::MODULE,
        string $version = '1.0.0',
        string $contractVersion = '4.0',
        string|array $providerClass = '',
        array|ManifestResources $activation = ['mode' => 'default', 'mutable' => true],
        array|ManifestContributions $dependencies = [],
        ?ManifestResources $resources = null,
        ?ManifestContributions $contributions = null,
        array $autoload = [],
        array $admin = [],
        array $capabilities = [],
        array $requires = [],
        array $integrity = [],
        string $basePath = '',
        bool $sharedProvider = false,
        array $migration = [],
        string $author = '',
        string $description = '',
        ?array $theme = null
    ) {
        if ($name instanceof ExtensionType) {
            $this->id = $id;
            $this->name = $id;
            $this->type = $name;
            $this->version = is_string($type) ? $type : '1.0.0';
            $this->contractVersion = $version;
            $this->providerClass = is_string($contractVersion) ? $contractVersion : (is_string($providerClass) ? $providerClass : '');
            $this->activation = ['mode' => 'default', 'mutable' => true];
            $this->dependencies = is_array($providerClass) ? $providerClass : (is_array($activation) && !isset($activation['mode']) ? $activation : (is_array($dependencies) ? $dependencies : []));
            $this->resources = $resources ?? new ManifestResources();
            $this->contributions = $contributions ?? new ManifestContributions();
        } else {
            $this->id = $id;
            $this->name = $name !== '' ? $name : $id;
            $this->type = $type instanceof ExtensionType ? $type : (ExtensionType::tryFrom((string)$type) ?? ExtensionType::MODULE);
            $this->version = $version;
            $this->contractVersion = $contractVersion;
            $this->providerClass = is_string($providerClass) ? $providerClass : '';
            $this->activation = is_array($activation) ? $activation : ['mode' => 'default', 'mutable' => true];
            $this->dependencies = is_array($dependencies) ? $dependencies : [];
            $this->resources = $resources instanceof ManifestResources ? $resources : ($activation instanceof ManifestResources ? $activation : new ManifestResources());
            $this->contributions = $contributions instanceof ManifestContributions ? $contributions : ($dependencies instanceof ManifestContributions ? $dependencies : new ManifestContributions());
        }
        $this->autoload = $autoload;
        $this->admin = $admin;
        $this->capabilities = $capabilities;
        $this->requires = $requires;
        $this->integrity = $integrity;
        $this->basePath = $basePath;
        $this->sharedProvider = $sharedProvider;
        $this->migration = $migration;
        $this->author = $author;
        $this->description = $description;
        $this->theme = $theme;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): ExtensionType
    {
        return $this->type;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    public function getContractVersion(): string
    {
        return $this->contractVersion;
    }

    public function getProviderClass(): string
    {
        return $this->providerClass;
    }

    public function isSharedProvider(): bool
    {
        return $this->sharedProvider;
    }

    public function getActivation(): array
    {
        return $this->activation;
    }

    public function getActivationPolicy(): ActivationPolicy
    {
        $mode = (string)($this->activation['mode'] ?? 'opt_in');
        return ActivationPolicy::fromString($mode);
    }

    public function getActivationMode(): string
    {
        return (string)($this->activation['mode'] ?? 'opt_in');
    }

    public function isMutable(): bool
    {
        if ($this->getActivationMode() === 'always') {
            return false;
        }
        return (bool)($this->activation['mutable'] ?? true);
    }

    public function getDependencies(): array
    {
        return $this->dependencies;
    }

    public function getRequiredDependencies(): array
    {
        return (array)($this->dependencies['required'] ?? []);
    }

    public function getOptionalDependencies(): array
    {
        return (array)($this->dependencies['optional'] ?? []);
    }

    public function getConflicts(): array
    {
        return (array)($this->dependencies['conflicts'] ?? []);
    }

    public function getAutoload(): array
    {
        return $this->autoload;
    }

    public function getResources(): ManifestResources
    {
        return $this->resources;
    }

    public function getContributions(): ManifestContributions
    {
        return $this->contributions;
    }

    public function getConfigResource(): ?string
    {
        return $this->resources->getConfigPath();
    }

    public function getAdmin(): array
    {
        return $this->admin;
    }

    public function getSettingsRoute(): ?string
    {
        $route = $this->admin['settingsRoute'] ?? ($this->admin['settings_route'] ?? null);
        return is_string($route) && $route !== '' ? $route : null;
    }

    public function getCapabilities(): array
    {
        return $this->capabilities;
    }

    public function hasCapability(string $capability): bool
    {
        return in_array($capability, $this->capabilities, true);
    }

    public function getRequires(): array
    {
        return $this->requires;
    }

    public function getIntegrity(): array
    {
        return $this->integrity;
    }

    public function getMigration(): array
    {
        return $this->migration;
    }

    public function hasMigration(): bool
    {
        return !empty($this->migration);
    }

    public function getMigrationFeatures(): array
    {
        return (array)($this->migration['features'] ?? []);
    }

    public function getMigrationConsumer(): ?string
    {
        return isset($this->migration['consumer']) && is_string($this->migration['consumer'])
            ? $this->migration['consumer']
            : null;
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getTheme(): ?array
    {
        return $this->theme;
    }

    public function withBasePath(string $basePath): self
    {
        $clone = clone $this;
        $clone->basePath = $basePath;
        return $clone;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'author' => $this->author,
            'description' => $this->description,
            'type' => $this->type->value,
            'version' => $this->version,
            'contractVersion' => $this->contractVersion,
            'provider' => $this->providerClass,
            'sharedProvider' => $this->sharedProvider,
            'activation' => $this->activation,
            'capabilities' => $this->capabilities,
            'dependencies' => $this->dependencies,
            'requires' => $this->requires,
            'autoload' => $this->autoload,
            'resources' => $this->resources->toArray(),
            'contributions' => $this->contributions->toArray(),
            'admin' => $this->admin,
            'integrity' => $this->integrity,
            'migration' => $this->migration,
            'theme' => $this->theme,
            'basePath' => $this->basePath,
        ];
    }
}
