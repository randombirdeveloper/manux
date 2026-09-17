<?php

declare(strict_types=1);

namespace Framework\Adapter\Source;

use Composer\InstalledVersions;
use Framework\Constants\ExtensionConstant;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Contracts\Extension\ExtensionType;

final class ComposerExtensionSource implements ExtensionSourceInterface
{
    public function discover(): iterable
    {
        $manifests = [];
        if (!class_exists(InstalledVersions::class)) {
            return $manifests;
        }

        $installed = InstalledVersions::getInstalledPackages();
        foreach ($installed as $package) {
            $path = InstalledVersions::getInstallPath($package);
            if ($path === null || !is_dir($path)) {
                continue;
            }

            $manifestPath = $path . DIRECTORY_SEPARATOR . ExtensionConstant::MANIFEST_FILENAME;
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

            $id = (string)($data[ExtensionConstant::KEY_ID] ?? '');
            $typeString = (string)($data[ExtensionConstant::KEY_TYPE] ?? ExtensionConstant::TYPE_PLUGIN);
            $type = ExtensionType::tryFrom($typeString) ?? ExtensionType::PLUGIN;
            $version = (string)($data[ExtensionConstant::KEY_VERSION] ?? '1.0.0');
            $contractVersion = (string)($data[ExtensionConstant::KEY_CONTRACT_VERSION] ?? '1.0');
            $providerClass = (string)($data[ExtensionConstant::KEY_PROVIDER] ?? '');
            $dependencies = (array)($data[ExtensionConstant::KEY_DEPENDENCIES] ?? []);
            $autoload = (array)($data[ExtensionConstant::KEY_AUTOLOAD] ?? []);
            $resources = (array)($data[ExtensionConstant::KEY_RESOURCES] ?? []);

            $manifests[] = new ExtensionManifest(
                $id,
                $type,
                $version,
                $contractVersion,
                $providerClass,
                $dependencies,
                $autoload,
                $resources,
                $path
            );
        }

        return $manifests;
    }

    public function getFingerprint(): string
    {
        if (class_exists(InstalledVersions::class)) {
            return (string)InstalledVersions::getRootPackage()['reference'];
        }
        return '';
    }
}
