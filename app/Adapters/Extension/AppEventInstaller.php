<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Events\Hook;
use Framework\Contracts\Extension\ContributionInstallerInterface;
use Psr\Container\ContainerInterface;

final class AppEventInstaller implements ContributionInstallerInterface
{
    public function __construct(private readonly ContainerInterface $container)
    {
    }

    public function install(string $extensionId, array $contributions): void
    {
        foreach ($contributions as $eventName => $definition) {
            $entry = is_array($definition) ? $definition : ['listener' => $definition];
            $event = is_string($eventName) ? $eventName : (string)($entry['event'] ?? '');
            $callback = $this->resolveCallback($entry['listener'] ?? $entry['service'] ?? null, (string)($entry['method'] ?? 'handle'));
            if ($event === '' || $callback === null) {
                continue;
            }
            $priority = (int)($entry['priority'] ?? 10);
            if (($entry['type'] ?? 'action') === 'filter') {
                Hook::addFilter($event, $callback, $priority, $extensionId);
            } else {
                Hook::addAction($event, $callback, $priority, $extensionId);
            }
        }
    }

    public function uninstall(string $extensionId): void
    {
        Hook::removeHooksByOwner($extensionId);
    }

    private function resolveCallback(mixed $listener, string $method): ?callable
    {
        if (is_callable($listener)) {
            return $listener;
        }
        if (is_array($listener) && count($listener) === 2) {
            $service = $this->resolveService($listener[0]);
            return $service !== null && is_callable([$service, $listener[1]]) ? [$service, $listener[1]] : null;
        }
        $service = $this->resolveService($listener);
        return $service !== null && is_callable([$service, $method]) ? [$service, $method] : null;
    }

    private function resolveService(mixed $service): ?object
    {
        if (is_object($service)) {
            return $service;
        }
        if (!is_string($service) || $service === '') {
            return null;
        }
        if ($this->container->has($service)) {
            $resolved = $this->container->get($service);
            return is_object($resolved) ? $resolved : null;
        }
        if (method_exists($this->container, 'make')) {
            try {
                $resolved = $this->container->make($service);
                return is_object($resolved) ? $resolved : null;
            } catch (\Throwable) {
                return null;
            }
        }
        return null;
    }
}
