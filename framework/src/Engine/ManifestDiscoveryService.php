<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Contracts\Extension\ProviderFactoryInterface;

final class ManifestDiscoveryService
{
    private array $sources = [];
    private ManifestValidator $validator;

    public function __construct(
        array $sources = [],
        ?ManifestValidator $validator = null,
        ?ProviderFactoryInterface $providerFactory = null
    ) {
        $this->sources = $sources;
        $this->validator = $validator ?? new ManifestValidator($providerFactory);
    }

    public function addSource(ExtensionSourceInterface $source): self
    {
        $this->sources[] = $source;
        return $this;
    }

    public function getSources(): array
    {
        return $this->sources;
    }

    public function discover(bool $persistCache = false): array
    {
        $manifests = [];
        $existingIds = [];
        $this->validator->reset();
        $autoloader = ExtensionAutoloader::getInstance();

        foreach ($this->sources as $source) {
            if (!$source instanceof ExtensionSourceInterface) {
                continue;
            }
            foreach ($source->discover() as $manifest) {
                if (!$manifest instanceof ExtensionManifest) {
                    continue;
                }
                $autoload = $manifest->getAutoload();
                if (isset($autoload['psr-4']) && is_array($autoload['psr-4'])) {
                    foreach ($autoload['psr-4'] as $prefix => $path) {
                        $autoloader->addPsr4((string)$prefix, (string)$path, $manifest->getBasePath());
                    }
                }
                $this->validator->validate($manifest, $existingIds);
                $existingIds[] = $manifest->getId();
                $manifests[$manifest->getId()] = $manifest;
            }
        }

        if ($persistCache) {
            $autoloader->persistCache();
        }

        return $manifests;
    }

    public function buildCatalog(): ExtensionCatalog
    {
        $catalog = new ExtensionCatalog();
        foreach ($this->discover() as $manifest) {
            $catalog->add($manifest);
        }
        return $catalog;
    }

    public function getFingerprint(): string
    {
        $hashes = [];
        foreach ($this->sources as $source) {
            if ($source instanceof ExtensionSourceInterface) {
                $hashes[] = $source->getFingerprint();
            }
        }
        return hash('xxh128', implode('|', $hashes));
    }
}
