<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\AssetContributorInterface;
use Framework\Contracts\Extension\CommandContributorInterface;
use Framework\Contracts\Extension\EventContributorInterface;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\MenuContributorInterface;
use Framework\Contracts\Extension\MiddlewareContributorInterface;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\PermissionContributorInterface;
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

    public function collect(string $extensionId, ExtensionProviderInterface $provider): void
    {
        if ($provider instanceof RouteContributorInterface) {
            foreach ($provider->routes() as $route) {
                $this->routes[$extensionId][] = $route;
            }
        }

        if ($provider instanceof TranslationContributorInterface) {
            foreach ($provider->translations() as $translation) {
                $this->translations[$extensionId][] = $translation;
            }
        }

        if ($provider instanceof MiddlewareContributorInterface) {
            foreach ($provider->middlewares() as $middleware) {
                $this->middlewares[$extensionId][] = $middleware;
            }
        }

        if ($provider instanceof ViewContributorInterface) {
            foreach ($provider->views() as $view) {
                $this->views[$extensionId][] = $view;
            }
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
            foreach ($provider->menuItems() as $item) {
                $this->menus[$extensionId][] = $item;
            }
        }

        if ($provider instanceof PermissionContributorInterface) {
            foreach ($provider->permissions() as $perm) {
                $this->permissions[$extensionId][] = $perm;
            }
        }

        if ($provider instanceof SlotContributorInterface) {
            foreach ($provider->slots() as $slot) {
                $this->slots[$extensionId][] = $slot;
            }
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
            $this->slots[$extensionId]
        );
    }

    public function getRoutes(string $extensionId): array
    {
        return $this->routes[$extensionId] ?? [];
    }

    public function getAllRoutes(): array
    {
        $all = [];
        foreach ($this->routes as $extensionRoutes) {
            foreach ($extensionRoutes as $route) {
                $all[] = $route;
            }
        }
        return $all;
    }

    public function getAllTranslations(): array
    {
        $all = [];
        foreach ($this->translations as $extensionTranslations) {
            foreach ($extensionTranslations as $translation) {
                $all[] = $translation;
            }
        }
        return $all;
    }

    public function getAllMiddlewares(): array
    {
        $all = [];
        foreach ($this->middlewares as $extensionMiddlewares) {
            foreach ($extensionMiddlewares as $middleware) {
                $all[] = $middleware;
            }
        }
        return $all;
    }

    public function getAllViews(): array
    {
        $all = [];
        foreach ($this->views as $extensionViews) {
            foreach ($extensionViews as $view) {
                $all[] = $view;
            }
        }
        return $all;
    }

    public function getAllAssets(): array
    {
        return $this->assets;
    }

    public function getAllCommands(): array
    {
        $all = [];
        foreach ($this->commands as $extensionCommands) {
            foreach ($extensionCommands as $cmd) {
                $all[] = $cmd;
            }
        }
        return $all;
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
        $all = [];
        foreach ($this->schedules as $extensionSchedules) {
            foreach ($extensionSchedules as $sched) {
                $all[] = $sched;
            }
        }
        return $all;
    }

    public function getAllMigrations(): array
    {
        return $this->migrations;
    }

    public function getAllMenus(): array
    {
        $all = [];
        foreach ($this->menus as $extensionMenus) {
            foreach ($extensionMenus as $menu) {
                $all[] = $menu;
            }
        }
        return $all;
    }

    public function getAllPermissions(): array
    {
        $all = [];
        foreach ($this->permissions as $extensionPermissions) {
            foreach ($extensionPermissions as $perm) {
                $all[] = $perm;
            }
        }
        return $all;
    }

    public function getAllSlots(): array
    {
        $all = [];
        foreach ($this->slots as $extensionSlots) {
            foreach ($extensionSlots as $slot) {
                $all[] = $slot;
            }
        }
        return $all;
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
    }
}
