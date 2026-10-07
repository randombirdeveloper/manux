<?php

declare(strict_types=1);

namespace App\Application\Admin\Plugins;

use App\Plugins\ConfigurablePluginInterface;
use App\Plugins\PluginManager;
use App\Services\Extension\ExtensionPackageInstaller;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Engine\ExtensionAutoloader;

final class PluginAdminService
{
    private ExtensionStateRepositoryInterface $stateStore;
    private ExtensionPackageInstaller $installer;

    public function __construct(
        private readonly ?PluginManager $pluginManager = null,
        ?ExtensionStateRepositoryInterface $stateStore = null,
        ?ExtensionPackageInstaller $installer = null
    ) {
        $this->stateStore = $stateStore ?? $this->resolveStateStore();
        $this->installer = $installer ?? new ExtensionPackageInstaller();
    }

    private function resolveStateStore(): ExtensionStateRepositoryInterface
    {
        $container = \App\Core\Container::getInstance();
        if ($container->has(ExtensionStateRepositoryInterface::class)) {
            return $container->get(ExtensionStateRepositoryInterface::class);
        }
        return new \Framework\Adapter\State\InMemoryExtensionStateStore();
    }

    public function getPlugins(): array
    {
        $plugins = [];
        $seenIds = [];

        if ($this->pluginManager !== null) {
            $loaded = $this->pluginManager->getLoadedPlugins();
            foreach ($loaded as $key => $p) {
                $version = (is_object($p) && method_exists($p, 'getVersion')) ? (string)$p->getVersion() : '1.0.0';
                $author = (is_object($p) && method_exists($p, 'getAuthor')) ? (string)$p->getAuthor() : 'Forum Team';
                $name = (is_object($p) && method_exists($p, 'getName')) ? (string)$p->getName() : (string)$p;
                $slug = (is_object($p) && method_exists($p, 'getSlug')) ? (string)$p->getSlug() : (is_string($key) ? $key : $name);
                $status = ($this->pluginManager->isAttached($slug) && $this->pluginManager->isAttached($name)) ? 'active' : 'inactive';
                $manifest = $this->pluginManager->getManifest($slug) ?? $this->pluginManager->getManifest($name);
                $capabilities = $manifest !== null ? $manifest->getCapabilities() : [];
                $capData = [];
                foreach ($capabilities as $cap) {
                    $capData[] = [
                        'value' => $cap->value,
                        'label' => $cap->label(),
                        'badge_color' => $cap->badgeColor(),
                    ];
                }
                $settingsRoute = ($p instanceof ConfigurablePluginInterface) ? $p->getSettingsRouteName() : null;

                $seenIds[$slug] = true;
                $seenIds[$name] = true;

                $plugins[] = [
                    'id' => $slug,
                    'name' => $name,
                    'version' => $version,
                    'author' => $author,
                    'status' => $status,
                    'settings_route' => $settingsRoute,
                    'contract_version' => $manifest?->getContractVersion() ?? '1.0',
                    'min_framework_version' => $manifest?->getMinFrameworkVersion() ?? '1.0.0',
                    'capabilities' => $capData,
                    'has_checksum' => $manifest?->getChecksum() !== null,
                    'trust_status' => ($manifest?->getChecksum() !== null || $manifest?->getSignature() !== null) ? 'verified' : 'unverified',
                    'type' => 'plugin',
                ];
            }
        }

        $extensionDirs = [
            \App\Core\Path::base('extensions/official'),
            \App\Core\Path::base('plugins'),
            \App\Core\Path::app('Plugins'),
        ];

        $snapshot = $this->stateStore->read(ExtensionScope::global());
        $activeExtIds = $snapshot->getActiveIds();

        foreach ($extensionDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $subDirs = glob($dir . '/*', GLOB_ONLYDIR) ?: [];
            foreach ($subDirs as $subDir) {
                $manifestFile = $subDir . DIRECTORY_SEPARATOR . 'extension.json';
                if (!file_exists($manifestFile)) {
                    continue;
                }
                $data = json_decode((string)file_get_contents($manifestFile), true);
                if (!is_array($data) || empty($data['id'])) {
                    continue;
                }

                $extId = (string)$data['id'];
                if (isset($seenIds[$extId])) {
                    continue;
                }
                $seenIds[$extId] = true;

                $isActive = in_array($extId, $activeExtIds, true);
                $plugins[] = [
                    'id' => $extId,
                    'name' => (string)($data['name'] ?? $extId),
                    'version' => (string)($data['version'] ?? '1.0.0'),
                    'author' => (string)($data['author'] ?? 'Manux Official'),
                    'status' => $isActive ? 'active' : 'inactive',
                    'settings_route' => null,
                    'contract_version' => (string)($data['contractVersion'] ?? '2.0'),
                    'min_framework_version' => (string)($data['requires']['framework'] ?? '2.2.0'),
                    'capabilities' => [],
                    'has_checksum' => !empty($data['integrity']['payloadDigest']),
                    'trust_status' => !empty($data['integrity']['signature']) ? 'verified' : 'official',
                    'type' => (string)($data['type'] ?? 'extension'),
                ];
            }
        }

        return $plugins;
    }

    public function getPlugin(string $nameOrSlug): ?array
    {
        $plugins = $this->getPlugins();
        $normalized = str_replace(['_', '-'], '', strtolower($nameOrSlug));
        foreach ($plugins as $plugin) {
            $normId = str_replace(['_', '-'], '', strtolower($plugin['id']));
            $normName = str_replace(['_', '-'], '', strtolower($plugin['name']));
            if ($plugin['id'] === $nameOrSlug || $plugin['name'] === $nameOrSlug || $normId === $normalized || $normName === $normalized) {
                return $plugin;
            }
        }
        return null;
    }

    public function enablePlugin(string $name): void
    {
        if ($this->pluginManager !== null) {
            $this->pluginManager->attachPlugin($name);
        }
        $snapshot = $this->stateStore->read(ExtensionScope::global());
        $overrides = $snapshot->getOverrides();
        $overrides[$name] = true;
        $this->stateStore->commit(ExtensionScope::global(), $snapshot->getRevision(), $overrides);
        ExtensionAutoloader::getInstance()->clearCache();
    }

    public function disablePlugin(string $name): void
    {
        if ($this->pluginManager !== null) {
            $this->pluginManager->detachPlugin($name);
        }
        $snapshot = $this->stateStore->read(ExtensionScope::global());
        $overrides = $snapshot->getOverrides();
        $overrides[$name] = false;
        $this->stateStore->commit(ExtensionScope::global(), $snapshot->getRevision(), $overrides);
        ExtensionAutoloader::getInstance()->clearCache();
    }

    public function togglePlugin(string $name): void
    {
        $plugin = $this->getPlugin($name);
        if ($plugin !== null && $plugin['status'] === 'active') {
            $this->disablePlugin($name);
        } else {
            $this->enablePlugin($name);
        }
    }

    public function uninstallPlugin(string $name, bool $purgeData = false): void
    {
        if ($this->pluginManager !== null) {
            $this->pluginManager->uninstallPlugin($name, $purgeData);
        }
        $this->disablePlugin($name);
        $this->installer->uninstall($name, $purgeData);
        ExtensionAutoloader::getInstance()->clearCache();
    }
}
