<?php

declare(strict_types=1);

namespace Framework\Adapter\Source;

use Composer\InstalledVersions;
use Framework\Constants\ExtensionConstant;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Engine\ManifestHydrator;

final class ComposerExtensionSource implements ExtensionSourceInterface
{
    private ManifestHydrator $hydrator;

    public function __construct(?ManifestHydrator $hydrator = null)
    {
        $this->hydrator = $hydrator ?? new ManifestHydrator();
    }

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

            $manifests[] = $this->hydrator->hydrate($data, $path);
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
