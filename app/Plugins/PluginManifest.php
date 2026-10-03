<?php

declare(strict_types=1);

namespace App\Plugins;

use InvalidArgumentException;

final class PluginManifest
{
    private string $id;
    private string $name;
    private string $type;
    private string $version;
    private string $contractVersion;
    private string $minFrameworkVersion;
    private array $capabilities;
    private ?string $checksum;
    private ?string $signature;
    private ?string $provider;
    private array $dependencies;
    private array $resources;
    private ?string $manifestPath;

    public function __construct(
        string $id,
        string $name,
        string $type = 'plugin',
        string $version = '1.0.0',
        string $contractVersion = '1.0',
        string $minFrameworkVersion = '1.0.0',
        array $capabilities = [],
        ?string $checksum = null,
        ?string $signature = null,
        ?string $provider = null,
        array $dependencies = [],
        array $resources = [],
        ?string $manifestPath = null
    ) {
        $this->id = $id;
        $this->name = $name !== '' ? $name : $id;
        $this->type = $type;
        $this->version = $version;
        $this->contractVersion = $contractVersion;
        $this->minFrameworkVersion = $minFrameworkVersion;
        $this->capabilities = $this->normalizeCapabilities($capabilities);
        $this->checksum = $checksum;
        $this->signature = $signature;
        $this->provider = $provider;
        $this->dependencies = $dependencies;
        $this->resources = $resources;
        $this->manifestPath = $manifestPath;
    }

    public static function fromFile(string $jsonFilePath): self
    {
        if (!file_exists($jsonFilePath)) {
            throw new InvalidArgumentException("Manifest file not found: {$jsonFilePath}");
        }

        $raw = file_get_contents($jsonFilePath);
        $data = json_decode((string)$raw, true);
        if (!is_array($data)) {
            throw new InvalidArgumentException("Invalid JSON in manifest file: {$jsonFilePath}");
        }

        return self::fromArray($data, $jsonFilePath);
    }

    public static function fromArray(array $data, ?string $manifestPath = null): self
    {
        $id = (string)($data['id'] ?? '');
        $name = (string)($data['name'] ?? $id);
        $type = (string)($data['type'] ?? 'plugin');
        $version = (string)($data['version'] ?? '1.0.0');
        $contractVersion = (string)($data['contractVersion'] ?? '1.0');
        $minFrameworkVersion = (string)($data['minFrameworkVersion'] ?? '1.0.0');
        $capabilities = (array)($data['capabilities'] ?? []);
        $checksum = isset($data['checksum']) ? (string)$data['checksum'] : null;
        $signature = isset($data['signature']) ? (string)$data['signature'] : null;
        $provider = isset($data['provider']) ? (string)$data['provider'] : null;
        $dependencies = (array)($data['dependencies'] ?? []);
        $resources = (array)($data['resources'] ?? []);

        return new self(
            $id,
            $name,
            $type,
            $version,
            $contractVersion,
            $minFrameworkVersion,
            $capabilities,
            $checksum,
            $signature,
            $provider,
            $dependencies,
            $resources,
            $manifestPath
        );
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): string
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

    public function getMinFrameworkVersion(): string
    {
        return $this->minFrameworkVersion;
    }

    public function getCapabilities(): array
    {
        return $this->capabilities;
    }

    public function hasCapability(PluginCapability|string $capability): bool
    {
        $targetValue = $capability instanceof PluginCapability ? $capability->value : $capability;
        foreach ($this->capabilities as $cap) {
            if ($cap->value === $targetValue) {
                return true;
            }
        }

        return false;
    }

    public function getChecksum(): ?string
    {
        return $this->checksum;
    }

    public function getSignature(): ?string
    {
        return $this->signature;
    }

    public function getProvider(): ?string
    {
        return $this->provider;
    }

    public function getDependencies(): array
    {
        return $this->dependencies;
    }

    public function getResources(): array
    {
        return $this->resources;
    }

    public function getManifestPath(): ?string
    {
        return $this->manifestPath;
    }

    public function isCompatibleWith(string $frameworkVersion): bool
    {
        return version_compare($frameworkVersion, $this->minFrameworkVersion, '>=');
    }

    public function computeChecksum(string $pluginBasePath): string
    {
        $files = [];
        if (is_dir($pluginBasePath)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($pluginBasePath, \RecursiveDirectoryIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getFilename() !== 'extension.json') {
                    $files[] = $file->getPathname();
                }
            }
        }

        sort($files);
        $hashes = [];
        foreach ($files as $filePath) {
            $relPath = substr($filePath, strlen($pluginBasePath));
            $hashes[] = $relPath . ':' . hash_file('sha256', $filePath);
        }

        return hash('sha256', implode("\n", $hashes));
    }

    public function verifyChecksum(string $pluginBasePath): bool
    {
        if ($this->checksum === null || $this->checksum === '') {
            return true;
        }

        return hash_equals($this->checksum, $this->computeChecksum($pluginBasePath));
    }

    private function normalizeCapabilities(array $raw): array
    {
        $normalized = [];
        foreach ($raw as $item) {
            if ($item instanceof PluginCapability) {
                $normalized[$item->value] = $item;
            } elseif (is_string($item)) {
                $enum = PluginCapability::tryFrom($item);
                if ($enum !== null) {
                    $normalized[$enum->value] = $enum;
                }
            }
        }

        return array_values($normalized);
    }
}
