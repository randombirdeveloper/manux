<?php

declare(strict_types=1);

namespace Framework\Adapter\Source;

use Framework\Constants\ExtensionConstant;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Contracts\Extension\ExtensionType;

final class LocalDirectoryExtensionSource implements ExtensionSourceInterface
{
    private array $directories;

    public function __construct(array $directories)
    {
        $this->directories = $directories;
    }

    public function discover(): iterable
    {
        $manifests = [];
        foreach ($this->directories as $baseDir) {
            if (!is_dir($baseDir)) {
                continue;
            }

            $items = scandir($baseDir);
            if ($items === false) {
                continue;
            }

            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }

                $packageDir = $baseDir . DIRECTORY_SEPARATOR . $item;
                if (!is_dir($packageDir)) {
                    continue;
                }

                $manifestPath = $packageDir . DIRECTORY_SEPARATOR . ExtensionConstant::MANIFEST_FILENAME;
                if (!file_exists($manifestPath)) {
                    continue;
                }

                $raw = file_get_contents($manifestPath);
                if ($raw === false) {
                    continue;
                }

                $data = json_decode($raw, true);
                if (!is_array($data)) {
                    continue;
                }

                $manifests[] = $this->createManifestFromData($data, $packageDir);
            }
        }

        return $manifests;
    }

    public function getFingerprint(): string
    {
        $hashes = [];
        foreach ($this->directories as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $hashes[] = $dir . ':' . filemtime($dir);
            $items = scandir($dir);
            if ($items === false) {
                continue;
            }
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $pkg = $dir . DIRECTORY_SEPARATOR . $item;
                $manifest = $pkg . DIRECTORY_SEPARATOR . ExtensionConstant::MANIFEST_FILENAME;
                if (file_exists($manifest)) {
                    $hashes[] = $item . ':' . filemtime($manifest) . ':' . filesize($manifest);
                }
            }
        }
        return hash('xxh128', implode('|', $hashes));
    }

    private function createManifestFromData(array $data, string $packageDir): ExtensionManifest
    {
        $id = (string)($data[ExtensionConstant::KEY_ID] ?? '');
        $typeString = (string)($data[ExtensionConstant::KEY_TYPE] ?? ExtensionConstant::TYPE_MODULE);
        $type = ExtensionType::tryFrom($typeString) ?? ExtensionType::MODULE;
        $version = (string)($data[ExtensionConstant::KEY_VERSION] ?? '1.0.0');
        $contractVersion = (string)($data[ExtensionConstant::KEY_CONTRACT_VERSION] ?? '1.0');
        $providerClass = (string)($data[ExtensionConstant::KEY_PROVIDER] ?? '');
        $dependencies = (array)($data[ExtensionConstant::KEY_DEPENDENCIES] ?? []);
        $autoload = (array)($data[ExtensionConstant::KEY_AUTOLOAD] ?? []);
        $resources = (array)($data[ExtensionConstant::KEY_RESOURCES] ?? []);
        $name = (string)($data['name'] ?? $id);
        $requires = (array)($data['requires'] ?? []);
        $integrity = (array)($data['integrity'] ?? []);

        return new ExtensionManifest(
            $id,
            $type,
            $version,
            $contractVersion,
            $providerClass,
            $dependencies,
            $autoload,
            $resources,
            $packageDir,
            $name,
            $requires,
            $integrity
        );
    }
}
