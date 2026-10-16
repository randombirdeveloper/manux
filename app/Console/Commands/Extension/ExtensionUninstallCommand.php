<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Console\CommandInterface;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\Extension\ExtensionType;
use Framework\Engine\ExtensionAutoloader;
use Framework\Engine\ManifestDiscoveryService;

final class ExtensionUninstallCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:uninstall';
    }

    public function getDescription(): string
    {
        return 'Uninstall an extension and optionally purge its stored state';
    }

    public function execute(array $args): int
    {
        $targetId = null;
        $purge = in_array('--purge', $args, true);

        foreach ($args as $arg) {
            $arg = trim((string)$arg);
            if ($arg !== '' && !str_starts_with($arg, '-')) {
                $targetId = $arg;
                break;
            }
        }

        if ($targetId === null) {
            $out = 'Error: Extension ID is required. Usage: php console extension:uninstall <id> [--purge]' . PHP_EOL;
            echo $out;
            return 1;
        }

        $sources = (new ExtensionSourceFactory())->createSources();
        $discovery = new ManifestDiscoveryService($sources);
        $manifests = $discovery->discover();

        $manifest = null;
        foreach ($manifests as $m) {
            if ($m->getId() === $targetId) {
                $manifest = $m;
                break;
            }
        }

        if ($manifest === null) {
            echo sprintf('Error: Extension [%s] not found in catalog.%s', $targetId, PHP_EOL);
            return 1;
        }

        $basePath = realpath($manifest->getBasePath());
        $isDeletable = false;
        if ($basePath !== false) {
            $normalized = str_replace('\\', '/', $basePath);
            if (str_contains($normalized, '/extensions/installed/') || str_contains($normalized, '/extensions/local/')) {
                $isDeletable = true;
            }
            if ($manifest->getType() === ExtensionType::THEME
                && str_contains($normalized, '/themes/')
                && !in_array($manifest->getId(), ['theme_default', 'theme_light', 'theme_zenith'], true)) {
                $isDeletable = true;
            }
        }

        if (!$isDeletable) {
            echo sprintf('Error: Extension [%s] is a core platform/module/builtin component and cannot be uninstalled.%s', $targetId, PHP_EOL);
            return 1;
        }

        $container = \App\Core\Container::getInstance();
        if ($container->has(ExtensionStateRepositoryInterface::class)) {
            $stateRepo = $container->get(ExtensionStateRepositoryInterface::class);
            $scope = ExtensionScope::global();
            $stateRepo->saveState($scope, $targetId, false);
        }

        if ($basePath !== false && is_dir($basePath)) {
            $this->recursiveDelete($basePath);
        }

        ExtensionAutoloader::getInstance()->clearCache();
        echo sprintf('Extension [%s] uninstalled successfully.%s', $targetId, PHP_EOL);
        return 0;
    }

    private function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->recursiveDelete($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
