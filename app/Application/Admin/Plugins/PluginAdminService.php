<?php

declare(strict_types=1);

namespace App\Application\Admin\Plugins;

use App\Core\Path;
use App\Plugins\ConfigurablePluginInterface;
use App\Plugins\PluginManager;
use App\Services\Extension\ExtensionPackageInstaller;
use Framework\Adapter\State\InMemoryExtensionStateStore;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Engine\ExtensionAutoloader;
use Framework\Engine\ExtensionStateResolver;
use Framework\Engine\ManifestHydrator;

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
        return new InMemoryExtensionStateStore();
    }

    public function getPlugins(): array
    {
        $manifestMap = $this->loadAllManifests();
        $resolver = new ExtensionStateResolver($this->stateStore);
        $resolvedSnapshot = $resolver->resolve(array_values($manifestMap), ExtensionScope::global());
        $activeExtIds = $resolvedSnapshot->getActiveIds();
        $overrides = $resolvedSnapshot->getOverrides();

        $plugins = [];
        $seenIds = [];

        if ($this->pluginManager !== null) {
            $loaded = $this->pluginManager->getLoadedPlugins();
            foreach ($loaded as $key => $p) {
                $version = (is_object($p) && method_exists($p, 'getVersion')) ? (string)$p->getVersion() : '1.0.0';
                $author = (is_object($p) && method_exists($p, 'getAuthor')) ? (string)$p->getAuthor() : 'Forum Team';
                $name = (is_object($p) && method_exists($p, 'getName')) ? (string)$p->getName() : (string)$p;
                $slug = (is_object($p) && method_exists($p, 'getSlug')) ? (string)$p->getSlug() : (is_string($key) ? $key : $name);

                $manifest = $manifestMap[$slug] ?? ($manifestMap[$name] ?? null);
                if ($manifest !== null) {
                    $isActive = in_array($manifest->getId(), $activeExtIds, true) || $this->pluginManager->isAttached($slug);
                } else {
                    $isActive = $this->pluginManager->isAttached($slug) && $this->pluginManager->isAttached($name);
                }

                $status = $isActive ? 'active' : 'inactive';
                $legacyManifest = $this->pluginManager->getManifest($slug) ?? $this->pluginManager->getManifest($name);
                $capabilities = $legacyManifest !== null ? $legacyManifest->getCapabilities() : [];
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
                if ($manifest !== null) {
                    $seenIds[$manifest->getId()] = true;
                }

                $plugins[] = [
                    'id' => $manifest?->getId() ?? $slug,
                    'name' => $name,
                    'version' => $version,
                    'author' => $author,
                    'status' => $status,
                    'activation_mode' => $manifest?->getActivationMode() ?? ($isActive ? 'always' : 'opt_in'),
                    'is_mutable' => $manifest?->isMutable() ?? true,
                    'is_override' => $manifest !== null && array_key_exists($manifest->getId(), $overrides),
                    'settings_route' => $settingsRoute,
                    'contract_version' => $manifest?->getContractVersion() ?? ($legacyManifest?->getContractVersion() ?? '1.0'),
                    'min_framework_version' => (string)($manifest?->getRequires()['framework'] ?? ($legacyManifest?->getMinFrameworkVersion() ?? '1.0.0')),
                    'capabilities' => $capData,
                    'has_checksum' => $legacyManifest?->getChecksum() !== null,
                    'trust_status' => ($legacyManifest?->getChecksum() !== null || $legacyManifest?->getSignature() !== null) ? 'verified' : 'unverified',
                    'type' => $manifest?->getType()->value ?? 'plugin',
                ];
            }
        }

        foreach ($manifestMap as $extId => $manifest) {
            if (isset($seenIds[$extId])) {
                continue;
            }
            $seenIds[$extId] = true;

            $isActive = in_array($extId, $activeExtIds, true);
            $mode = $manifest->getActivationMode();
            $isMutable = $manifest->isMutable();
            $hasOverride = array_key_exists($extId, $overrides);
            $integrity = $manifest->getIntegrity();

            $plugins[] = [
                'id' => $extId,
                'name' => $manifest->getName(),
                'version' => $manifest->getVersion(),
                'author' => 'Manux Official',
                'status' => $isActive ? 'active' : 'inactive',
                'activation_mode' => $mode,
                'is_mutable' => $isMutable,
                'is_override' => $hasOverride,
                'settings_route' => null,
                'contract_version' => $manifest->getContractVersion(),
                'min_framework_version' => (string)($manifest->getRequires()['framework'] ?? '2.0.0'),
                'capabilities' => [],
                'has_checksum' => !empty($integrity['payloadDigest']),
                'trust_status' => !empty($integrity['signature']) ? 'verified' : 'official',
                'type' => $manifest->getType()->value,
            ];
        }

        return $plugins;
    }

    private function loadAllManifests(): array
    {
        $extensionDirs = [
            Path::base('extensions/official'),
            Path::base('plugins'),
            Path::app('Plugins'),
        ];

        $hydrator = new ManifestHydrator();
        $manifests = [];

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
                $raw = file_get_contents($manifestFile);
                if ($raw === false) {
                    continue;
                }
                $data = json_decode($raw, true);
                if (!is_array($data) || empty($data['id'])) {
                    continue;
                }
                $extId = (string)$data['id'];
                if (isset($manifests[$extId])) {
                    continue;
                }
                try {
                    $manifests[$extId] = $hydrator->hydrate($data, $subDir);
                } catch (\Throwable) {
                    continue;
                }
            }
        }

        return $manifests;
    }

    private function findManifest(string $name): ?ExtensionManifest
    {
        $all = $this->loadAllManifests();
        if (isset($all[$name])) {
            return $all[$name];
        }
        $normalized = str_replace(['_', '-'], '', strtolower($name));
        foreach ($all as $id => $manifest) {
            $normId = str_replace(['_', '-'], '', strtolower($id));
            $normName = str_replace(['_', '-'], '', strtolower($manifest->getName()));
            if ($normId === $normalized || $normName === $normalized) {
                return $manifest;
            }
        }
        return null;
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
        $manifest = $this->findManifest($name);
        if ($manifest !== null && ($manifest->getActivationMode() === 'always' || !$manifest->isMutable())) {
            return;
        }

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
