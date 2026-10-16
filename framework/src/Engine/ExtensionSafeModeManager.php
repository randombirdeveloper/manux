<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionType;
use Throwable;

final class ExtensionSafeModeManager
{
    private bool $safeModeForced = false;
    private array $faultedExtensions = [];
    private array $faultCounts = [];
    private int $faultThreshold;

    public function __construct(?bool $safeModeForced = null, int $faultThreshold = 1)
    {
        $this->faultThreshold = max(1, $faultThreshold);
        if ($safeModeForced !== null) {
            $this->safeModeForced = $safeModeForced;
        } else {
            $envVal = (string)($_ENV['DISABLE_EXTENSIONS'] ?? getenv('DISABLE_EXTENSIONS') ?: 'false');
            $this->safeModeForced = in_array(strtolower(trim($envVal)), ['1', 'true', 'yes', 'on'], true);
        }
    }

    public function isSafeModeActive(): bool
    {
        return $this->safeModeForced;
    }

    public function setSafeMode(bool $enabled): void
    {
        $this->safeModeForced = $enabled;
    }

    public function recordExtensionFault(string $extensionId, Throwable $error): void
    {
        $count = ($this->faultCounts[$extensionId] ?? 0) + 1;
        $this->faultCounts[$extensionId] = $count;

        if ($count >= $this->faultThreshold) {
            $this->faultedExtensions[$extensionId] = [
                'extension_id' => $extensionId,
                'error' => $error->getMessage(),
                'fault_count' => $count,
                'timestamp' => time(),
            ];
        }
    }

    public function clearExtensionFault(string $extensionId): void
    {
        unset($this->faultedExtensions[$extensionId], $this->faultCounts[$extensionId]);
    }

    public function getFaultedExtensions(): array
    {
        return $this->faultedExtensions;
    }

    public function isExtensionFaulted(string $extensionId): bool
    {
        return isset($this->faultedExtensions[$extensionId]);
    }

    public function getHealthReport(): array
    {
        return [
            'safe_mode_active' => $this->safeModeForced,
            'fault_threshold' => $this->faultThreshold,
            'faulted_count' => count($this->faultedExtensions),
            'faulted_extensions' => $this->faultedExtensions,
            'fault_counts' => $this->faultCounts,
        ];
    }

    public function filterManifests(array $manifests): array
    {
        $filtered = [];

        foreach ($manifests as $key => $manifest) {
            if (!$manifest instanceof ExtensionManifest) {
                continue;
            }

            $extId = $manifest->getId();
            if ($this->isExtensionFaulted($extId) && $manifest->getType() !== ExtensionType::MODULE) {
                continue;
            }

            if ($this->safeModeForced && $manifest->getType() === ExtensionType::PLUGIN) {
                continue;
            }

            $filtered[$key] = $manifest;
        }

        return $filtered;
    }
}
