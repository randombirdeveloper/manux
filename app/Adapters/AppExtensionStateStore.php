<?php

declare(strict_types=1);

namespace App\Adapters;

use App\Core\Container;
use App\Plugins\PluginManager;
use App\Settings\SettingsSchemaManager;
use Framework\Contracts\Extension\ExtensionStateStoreInterface;

final class AppExtensionStateStore implements ExtensionStateStoreInterface
{
    private const DEFAULT_ACTIVE_MODULES = [
        'forum',
        'identity_access',
        'operations',
        'experience',
        'engagement',
        'moderation',
        'messaging',
        'discovery',
    ];

    private ?Container $container;
    private string $stateFilePath;
    private int $revision = 1;
    private array $activeIds = [];
    private array $discoveredIds = [];

    public function __construct(?Container $container = null, ?string $stateFilePath = null, ?array $defaultActive = null)
    {
        $this->container = $container;
        $this->stateFilePath = $stateFilePath ?? \App\Core\Path::storage('framework/extension_state.json');
        $this->activeIds = $defaultActive ?? self::DEFAULT_ACTIVE_MODULES;

        $this->loadState();
    }

    public function setDiscoveredExtensionIds(array $ids): void
    {
        $this->discoveredIds = array_values(array_unique(array_filter($ids, 'is_string')));
    }

    public function getDiscoveredExtensionIds(): array
    {
        return $this->discoveredIds;
    }

    public function getActiveExtensionIds(): array
    {
        $active = $this->activeIds;
        $envOverlay = $_ENV['EXTENSIONS_ENABLED'] ?? getenv('EXTENSIONS_ENABLED');
        if (is_string($envOverlay) && trim($envOverlay) !== '') {
            $envIds = array_filter(array_map('trim', explode(',', $envOverlay)));
            $active = array_merge($active, $envIds);
        }
        return array_values(array_unique($active));
    }

    public function getRevision(): int
    {
        return $this->revision;
    }

    public function activate(string $extensionId): int
    {
        $dir = dirname($this->stateFilePath);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new \RuntimeException("Failed to create directory for extension state: {$dir}");
        }

        $lockPath = $this->stateFilePath . '.lock';
        $lockFp = fopen($lockPath, 'c+');
        if ($lockFp !== false) {
            flock($lockFp, LOCK_EX);
        }

        try {
            $this->loadState();
            if (!in_array($extensionId, $this->activeIds, true)) {
                $this->activeIds[] = $extensionId;
                $this->revision++;
                $this->persistState();
            }
            return $this->revision;
        } finally {
            if ($lockFp !== false) {
                flock($lockFp, LOCK_UN);
                fclose($lockFp);
            }
        }
    }

    public function deactivate(string $extensionId): int
    {
        $dir = dirname($this->stateFilePath);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new \RuntimeException("Failed to create directory for extension state: {$dir}");
        }

        $lockPath = $this->stateFilePath . '.lock';
        $lockFp = fopen($lockPath, 'c+');
        if ($lockFp !== false) {
            flock($lockFp, LOCK_EX);
        }

        try {
            $this->loadState();
            $key = array_search($extensionId, $this->activeIds, true);
            if ($key !== false) {
                unset($this->activeIds[$key]);
                $this->activeIds = array_values($this->activeIds);
                $this->revision++;
                $this->persistState();
            }
            return $this->revision;
        } finally {
            if ($lockFp !== false) {
                flock($lockFp, LOCK_UN);
                fclose($lockFp);
            }
        }
    }

    public function isExtensionActive(string $extensionId): bool
    {
        return in_array($extensionId, $this->activeIds, true);
    }

    public function commit(string $scope, int $expectedRevision, array $activeExtensionIds): bool
    {
        $dir = dirname($this->stateFilePath);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new \RuntimeException("Failed to create directory for extension state: {$dir}");
        }

        $lockPath = $this->stateFilePath . '.lock';
        $lockFp = fopen($lockPath, 'c+');
        if ($lockFp === false || !flock($lockFp, LOCK_EX)) {
            if ($lockFp !== false) {
                fclose($lockFp);
            }
            throw new \RuntimeException('Failed to acquire extension state lock.');
        }

        try {
            $this->loadState();
            if ($this->revision !== $expectedRevision) {
                throw new \Framework\Contracts\Extension\StateConflictException(
                    "State conflict: expected revision {$expectedRevision}, found {$this->revision}"
                );
            }

            $this->activeIds = array_values(array_unique(array_filter($activeExtensionIds, 'is_string')));
            $this->revision++;
            $this->persistState();

            return true;
        } finally {
            flock($lockFp, LOCK_UN);
            fclose($lockFp);
        }
    }

    private function loadState(): void
    {
        if (file_exists($this->stateFilePath)) {
            $raw = file_get_contents($this->stateFilePath);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $this->revision = (int)($decoded['revision'] ?? 1);
                    if (isset($decoded['active']) && is_array($decoded['active'])) {
                        $this->activeIds = array_values(array_filter($decoded['active'], 'is_string'));
                    }
                }
            }
            return;
        }

        $container = $this->container ?? (class_exists(Container::class) ? Container::getInstance() : null);
        if ($container !== null && $container->has(SettingsSchemaManager::class)) {
            try {
                $settings = $container->get(SettingsSchemaManager::class);
                $raw = $settings->getSetting('disabled_plugins', '[]');
                $disabled = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
                if (is_array($disabled)) {
                    $this->activeIds = array_values(array_diff($this->activeIds, array_filter($disabled, 'is_string')));
                }
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    private function persistState(): void
    {
        $dir = dirname($this->stateFilePath);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new \RuntimeException("Failed to create directory for extension state: {$dir}");
        }

        $payload = [
            'revision' => $this->revision,
            'active' => array_values(array_unique($this->activeIds)),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT);
        if ($json === false) {
            throw new \RuntimeException('Failed to encode extension state to JSON.');
        }

        $tmpFile = $this->stateFilePath . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (file_put_contents($tmpFile, $json, LOCK_EX) === false) {
            throw new \RuntimeException("Failed to write temporary extension state file: {$tmpFile}");
        }

        if (!rename($tmpFile, $this->stateFilePath)) {
            @unlink($tmpFile);
            throw new \RuntimeException("Failed to atomically replace extension state file: {$this->stateFilePath}");
        }
    }
}
