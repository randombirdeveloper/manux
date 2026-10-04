<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\AssetContributorInterface;
use Framework\Contracts\Extension\CommandContributorInterface;
use Framework\Contracts\Extension\ConfigContributorInterface;
use Framework\Contracts\Extension\EventContributorInterface;
use Framework\Contracts\Extension\ExtensionConfigSchemaInterface;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\HealthCheckContributorInterface;
use Framework\Contracts\Extension\MenuContributorInterface;
use Framework\Contracts\Extension\MiddlewareContributorInterface;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\PermissionContributorInterface;
use Framework\Contracts\Extension\RequirementContributorInterface;
use Framework\Contracts\Extension\RouteContributorInterface;
use Framework\Contracts\Extension\ScheduleContributorInterface;
use Framework\Contracts\Extension\SlotContributorInterface;
use Framework\Contracts\Extension\TranslationContributorInterface;
use Framework\Contracts\Extension\ViewContributorInterface;

final class ContributionAggregator
{
    private array $routes = [];
    private array $translations = [];
    private array $middlewares = [];
    private array $views = [];
    private array $assets = [];
    private array $commands = [];
    private array $listeners = [];
    private array $schedules = [];
    private array $migrations = [];
    private array $menus = [];
    private array $permissions = [];
    private array $slots = [];
    private array $configs = [];
    private array $healthChecks = [];
    private array $requirements = [];
    private array $configSchemas = [];

    public function collect(string $extensionId, ExtensionProviderInterface $provider): void
    {
        if ($provider instanceof ConfigContributorInterface) {
            $this->configs[$extensionId] = $provider->configurations();
        }
        if ($provider instanceof HealthCheckContributorInterface) {
            $this->healthChecks[$extensionId] = $provider->healthChecks();
        }
        if ($provider instanceof RequirementContributorInterface) {
            $this->requirements[$extensionId] = $provider->checkRequirements();
        }
        if ($provider instanceof ExtensionConfigSchemaInterface) {
            $this->configSchemas[$extensionId] = $provider->getConfigSchema();
        }
        if ($provider instanceof RouteContributorInterface) {
            $this->appendItems($this->routes, $extensionId, $provider->routes());
        }
        if ($provider instanceof TranslationContributorInterface) {
            $this->appendItems($this->translations, $extensionId, $provider->translations());
        }
        if ($provider instanceof MiddlewareContributorInterface) {
            $this->appendItems($this->middlewares, $extensionId, $provider->middlewares());
        }
        if ($provider instanceof ViewContributorInterface) {
            $this->appendItems($this->views, $extensionId, $provider->views());
        }
        if ($provider instanceof AssetContributorInterface) {
            $this->assets[$extensionId] = $provider->assets();
        }
        if ($provider instanceof CommandContributorInterface) {
            $this->commands[$extensionId] = $provider->commands();
        }
        if ($provider instanceof EventContributorInterface) {
            $this->listeners[$extensionId] = $provider->listeners();
        }
        if ($provider instanceof ScheduleContributorInterface) {
            $this->schedules[$extensionId] = $provider->schedules();
        }
        if ($provider instanceof MigrationContributorInterface) {
            $this->migrations[$extensionId] = $provider->migrations();
        }
        if ($provider instanceof MenuContributorInterface) {
            $this->appendItems($this->menus, $extensionId, $provider->menuItems());
        }
        if ($provider instanceof PermissionContributorInterface) {
            $this->appendItems($this->permissions, $extensionId, $provider->permissions());
        }
        if ($provider instanceof SlotContributorInterface) {
            $this->appendItems($this->slots, $extensionId, $provider->slots());
        }
    }

    public function remove(string $extensionId): void
    {
        unset(
            $this->routes[$extensionId],
            $this->translations[$extensionId],
            $this->middlewares[$extensionId],
            $this->views[$extensionId],
            $this->assets[$extensionId],
            $this->commands[$extensionId],
            $this->listeners[$extensionId],
            $this->schedules[$extensionId],
            $this->migrations[$extensionId],
            $this->menus[$extensionId],
            $this->permissions[$extensionId],
            $this->slots[$extensionId],
            $this->configs[$extensionId],
            $this->healthChecks[$extensionId],
            $this->requirements[$extensionId],
            $this->configSchemas[$extensionId]
        );
    }

    public function getRoutes(string $extensionId): array
    {
        return $this->routes[$extensionId] ?? [];
    }

    public function getAllRoutes(): array
    {
        return $this->flattenList($this->routes);
    }

    public function getAllTranslations(): array
    {
        return $this->flattenList($this->translations);
    }

    public function getAllMiddlewares(): array
    {
        return $this->flattenList($this->middlewares);
    }

    public function getAllViews(): array
    {
        return $this->flattenList($this->views);
    }

    public function getAllAssets(): array
    {
        return $this->assets;
    }

    public function getAllCommands(): array
    {
        return $this->flattenList($this->commands);
    }

    public function getAllListeners(): array
    {
        $all = [];
        foreach ($this->listeners as $extensionListeners) {
            foreach ($extensionListeners as $event => $listener) {
                $all[$event][] = $listener;
            }
        }
        return $all;
    }

    public function getAllSchedules(): array
    {
        return $this->flattenList($this->schedules);
    }

    public function getAllMigrations(): array
    {
        return $this->migrations;
    }

    public function getAllMenus(): array
    {
        return $this->flattenList($this->menus);
    }

    public function getAllPermissions(): array
    {
        return $this->flattenList($this->permissions);
    }

    public function getAllSlots(): array
    {
        return $this->flattenList($this->slots);
    }

    public function getAllConfigs(): array
    {
        return $this->configs;
    }

    public function getAllHealthChecks(): array
    {
        return $this->healthChecks;
    }

    public function getAllRequirements(): array
    {
        return $this->requirements;
    }

    public function getAllConfigSchemas(): array
    {
        return $this->configSchemas;
    }

    public function reset(): void
    {
        $this->routes = [];
        $this->translations = [];
        $this->middlewares = [];
        $this->views = [];
        $this->assets = [];
        $this->commands = [];
        $this->listeners = [];
        $this->schedules = [];
        $this->migrations = [];
        $this->menus = [];
        $this->permissions = [];
        $this->slots = [];
        $this->configs = [];
        $this->healthChecks = [];
        $this->requirements = [];
        $this->configSchemas = [];
    }

    private function appendItems(array &$target, string $extensionId, iterable $items): void
    {
        foreach ($items as $item) {
            $target[$extensionId][] = $item;
        }
    }

    private function flattenList(array $groupedItems): array
    {
        $all = [];
        foreach ($groupedItems as $extensionItems) {
            foreach ($extensionItems as $item) {
                $all[] = $item;
            }
        }
        return $all;
    }
}
