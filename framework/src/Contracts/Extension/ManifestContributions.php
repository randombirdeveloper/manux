<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class ManifestContributions
{
    private array $commands;
    private array $middlewares;
    private array $listeners;
    private array $permissions;
    private array $menus;
    private array $schedules;
    private array $slots;
    private array $healthChecks;
    private array $seo;
    private array $sitemaps;

    public function __construct(
        array $commands = [],
        array $middlewares = [],
        array $listeners = [],
        array $permissions = [],
        array $menus = [],
        array $schedules = [],
        array $slots = [],
        array $healthChecks = [],
        array $seo = [],
        array $sitemaps = []
    ) {
        $this->commands = $commands;
        $this->middlewares = $middlewares;
        $this->listeners = $listeners;
        $this->permissions = $permissions;
        $this->menus = $menus;
        $this->schedules = $schedules;
        $this->slots = $slots;
        $this->healthChecks = $healthChecks;
        $this->seo = $seo;
        $this->sitemaps = $sitemaps;
    }

    public function getCommands(): array
    {
        return $this->commands;
    }

    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    public function getListeners(): array
    {
        return $this->listeners;
    }

    public function getPermissions(): array
    {
        return $this->permissions;
    }

    public function getMenus(): array
    {
        return $this->menus;
    }

    public function getSchedules(): array
    {
        return $this->schedules;
    }

    public function getSlots(): array
    {
        return $this->slots;
    }

    public function getHealthChecks(): array
    {
        return $this->healthChecks;
    }

    public function getSeo(): array
    {
        return $this->seo;
    }

    public function getSitemaps(): array
    {
        return $this->sitemaps;
    }

    public function toArray(): array
    {
        return [
            'commands' => $this->commands,
            'middlewares' => $this->middlewares,
            'listeners' => $this->listeners,
            'permissions' => $this->permissions,
            'menus' => $this->menus,
            'schedules' => $this->schedules,
            'slots' => $this->slots,
            'healthChecks' => $this->healthChecks,
            'seo' => $this->seo,
            'sitemaps' => $this->sitemaps,
        ];
    }
}
