<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Engine\ContributionAggregator;

final class ContributionInstallerRegistry
{
    private array $installers = [];

    public function registerInstaller(
        string $key,
        string $contributorInterface,
        string $method,
        ContributionInstallerInterface $installer,
        int $priority = 100
    ): self {
        $this->installers[$key] = [
            'installer' => $installer,
            'contributorInterface' => $contributorInterface,
            'method' => $method,
            'priority' => $priority,
        ];
        return $this;
    }

    public function getInstaller(string $key): ?ContributionInstallerInterface
    {
        return $this->installers[$key]['installer'] ?? null;
    }

    public function installAll(string $extensionId, ExtensionProviderInterface $provider): void
    {
        $ordered = $this->getOrderedInstallers();

        foreach ($ordered as $definition) {
            $interface = $definition['contributorInterface'];
            $method = $definition['method'];
            $installer = $definition['installer'];

            if ($provider instanceof $interface && method_exists($provider, $method)) {
                $contributions = (array)$provider->$method();
                if (!empty($contributions)) {
                    $installer->install($extensionId, $contributions);
                }
            }
        }
    }

    public function installFromAggregator(ContributionAggregator $aggregator, array $activeExtensionIds): void
    {
        $ordered = $this->getOrderedInstallers();

        foreach ($ordered as $definition) {
            $key = $definition['key'];
            $installer = $definition['installer'];
            $getter = 'get' . ucfirst($key);
            if (!method_exists($aggregator, $getter)) {
                continue;
            }
            $all = $aggregator->$getter();
            if (!is_array($all)) {
                continue;
            }
            foreach ($activeExtensionIds as $extensionId) {
                $contributions = (array)($all[$extensionId] ?? []);
                if (!empty($contributions)) {
                    $installer->install($extensionId, $contributions);
                }
            }
        }
    }

    public function uninstallAll(string $extensionId): void
    {
        $ordered = array_reverse($this->getOrderedInstallers());
        foreach ($ordered as $definition) {
            $installer = $definition['installer'];
            $installer->uninstall($extensionId);
        }
    }

    private function getOrderedInstallers(): array
    {
        $list = [];
        foreach ($this->installers as $key => $item) {
            $list[] = array_merge(['key' => $key], $item);
        }

        usort($list, static function (array $a, array $b): int {
            if ($a['priority'] === $b['priority']) {
                return strcmp($a['key'], $b['key']);
            }
            return $a['priority'] <=> $b['priority'];
        });

        return $list;
    }
}
