<?php

declare(strict_types=1);

namespace Framework\Engine\Source;

use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\ManifestValidator;

final class ComposerExtensionSource implements ExtensionSourceInterface
{
    private string $vendorDir;
    private ManifestHydrator $hydrator;

    public function __construct(string $vendorDir, ?ManifestHydrator $hydrator = null)
    {
        $this->vendorDir = $vendorDir;
        $this->hydrator = $hydrator ?? new ManifestHydrator();
    }

    public function discover(): iterable
    {
        $installedFile = $this->vendorDir . '/composer/installed.json';
        if (!file_exists($installedFile)) {
            return [];
        }

        $raw = file_get_contents($installedFile);
        if ($raw === false) {
            return [];
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return [];
        }

        $packages = $data['packages'] ?? $data;
        if (!is_array($packages)) {
            return [];
        }

        $manifests = [];
        foreach ($packages as $pkg) {
            if (!is_array($pkg)) {
                continue;
            }

            $installPath = (string)($pkg['install-path'] ?? '');
            $packageDir = $installPath !== ''
                ? $this->vendorDir . '/composer/' . $installPath
                : $this->vendorDir . '/' . ($pkg['name'] ?? '');

            if (!is_dir($packageDir)) {
                continue;
            }

            $manifestFile = $packageDir . '/extension.json';
            if (file_exists($manifestFile)) {
                $manifestRaw = file_get_contents($manifestFile);
                if ($manifestRaw !== false) {
                    $manifestData = json_decode($manifestRaw, true);
                    if (is_array($manifestData)) {
                        ManifestValidator::validateRawManifest($manifestData);
                        $manifests[] = $this->hydrator->hydrate($manifestData, $packageDir);
                    }
                }
            }
        }

        return $manifests;
    }

    public function getFingerprint(): string
    {
        $installedFile = $this->vendorDir . '/composer/installed.json';
        if (!file_exists($installedFile)) {
            return 'composer-none';
        }
        return hash('xxh128', (string)filemtime($installedFile));
    }
}
