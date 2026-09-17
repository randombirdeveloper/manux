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

    public function __construct(
        string $id,
        ExtensionType $type,
        string $version,
        string $contractVersion,
        string $providerClass,
        array $dependencies = [],
        array $autoload = [],
        array $resources = [],
        string $basePath = ''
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
    }

    public function getId(): string
    {
        return $this->id;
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

    public function getAutoload(): array
    {
        return $this->autoload;
    }

    public function getResources(): array
    {
        return $this->resources;
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'version' => $this->version,
            'contractVersion' => $this->contractVersion,
            'provider' => $this->providerClass,
            'dependencies' => $this->dependencies,
            'autoload' => $this->autoload,
            'resources' => $this->resources,
            'basePath' => $this->basePath,
        ];
    }
}
