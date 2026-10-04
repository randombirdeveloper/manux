<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class ExtensionManifest
{
    private string $id;
    private ExtensionType $type;
    private string $version;
    private string $contractVersion;
    private string $providerClass;
    private array $dependencies;
    private array $autoload;
    private array $resources;
    private string $basePath;
    private string $name;
    private array $requires;
    private array $integrity;

    public function __construct(
        string $id,
        ExtensionType $type,
        string $version,
        string $contractVersion,
        string $providerClass,
        array $dependencies = [],
        array $autoload = [],
        array $resources = [],
        string $basePath = '',
        string $name = '',
        array $requires = [],
        array $integrity = []
    ) {
        $this->id = $id;
        $this->type = $type;
        $this->version = $version;
        $this->contractVersion = $contractVersion;
        $this->providerClass = $providerClass;
        $this->dependencies = $dependencies;
        $this->autoload = $autoload;
        $this->resources = $resources;
        $this->basePath = $basePath;
        $this->name = $name !== '' ? $name : $id;
        $this->requires = $requires;
        $this->integrity = $integrity;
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

    public function getRequires(): array
    {
        return $this->requires;
    }

    public function getIntegrity(): array
    {
        return $this->integrity;
    }

    public function getAutoload(): array
    {
        return $this->autoload;
    }

    public function getResources(): array
    {
        return $this->resources;
    }

    public function getConfigResource(): ?string
    {
        return isset($this->resources['config']) && is_string($this->resources['config']) ? $this->resources['config'] : null;
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'version' => $this->version,
            'contractVersion' => $this->contractVersion,
            'provider' => $this->providerClass,
            'dependencies' => $this->dependencies,
            'requires' => $this->requires,
            'autoload' => $this->autoload,
            'resources' => $this->resources,
            'integrity' => $this->integrity,
            'basePath' => $this->basePath,
        ];
    }
}

