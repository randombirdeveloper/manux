<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\AssetContribution;
use Framework\Contracts\Extension\AssetContributorInterface;
use Framework\Contracts\Extension\CommandContribution;
use Framework\Contracts\Extension\CommandContributorInterface;
use Framework\Contracts\Extension\ConfigContributorInterface;
use Framework\Contracts\Extension\ContributionCatalog;
use Framework\Contracts\Extension\EventContributorInterface;
use Framework\Contracts\Extension\ExtensionConfigSchemaInterface;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\HealthCheckContributorInterface;
use Framework\Contracts\Extension\MenuContributorInterface;
use Framework\Contracts\Extension\MiddlewareContribution;
use Framework\Contracts\Extension\MiddlewareContributorInterface;
use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\NavigationContribution;
use Framework\Contracts\Extension\PermissionContribution;
use Framework\Contracts\Extension\PermissionContributorInterface;
use Framework\Contracts\Extension\RequirementContributorInterface;
use Framework\Contracts\Extension\RouteContribution;
use Framework\Contracts\Extension\RouteContributorInterface;
use Framework\Contracts\Extension\ScheduleContributorInterface;
use Framework\Contracts\Extension\SeoContribution;
use Framework\Contracts\Extension\SeoContributorInterface;
use Framework\Contracts\Extension\SitemapContribution;
use Framework\Contracts\Extension\SitemapContributorInterface;
use Framework\Contracts\Extension\SlotContributorInterface;
use Framework\Contracts\Extension\StateConflictException;
use Framework\Contracts\Extension\TranslationContribution;
use Framework\Contracts\Extension\TranslationContributorInterface;
use Framework\Contracts\Extension\ViewContribution;
use Framework\Contracts\Extension\ViewContributorInterface;

final class ContributionAggregator
{
    private array $routes = [], $translations = [], $middlewares = [], $views = [];
    private array $assets = [], $commands = [], $listeners = [], $schedules = [];
    private array $migrations = [], $menus = [], $permissions = [], $slots = [];
    private array $configs = [], $healthChecks = [], $requirements = [], $configSchemas = [];
    private array $seo = [], $sitemaps = [], $registeredKeys = [], $globalRegistry = [];
    private DeclarativeContributionLoader $declarativeLoader;

    public function __construct(?DeclarativeContributionLoader $declarativeLoader = null)
    {
        $this->declarativeLoader = $declarativeLoader ?? new DeclarativeContributionLoader();
    }

    public function collectManifest(ExtensionManifest $manifest): void
    {
        $owner = $manifest->getId();
        if (empty($this->routes[$owner])) {
            foreach ($this->declarativeLoader->loadRoutes($manifest) as $r) { $this->addRoute($owner, $r); }
        }
        if (empty($this->translations[$owner])) {
            foreach ($this->declarativeLoader->loadTranslations($manifest) as $t) { $this->addTranslation($owner, $t); }
        }
        if (empty($this->views[$owner])) {
            foreach ($this->declarativeLoader->loadViews($manifest) as $v) { $this->addView($owner, $v); }
        }
        foreach ($this->declarativeLoader->loadAssets($manifest) as $a) { $this->addAsset($owner, $a); }
        foreach ($this->declarativeLoader->loadCommands($manifest) as $c) { $this->addCommand($owner, $c); }
        foreach ($this->declarativeLoader->loadMiddlewares($manifest) as $m) { $this->addMiddleware($owner, $m); }
        foreach ($this->declarativeLoader->loadPermissions($manifest) as $p) { $this->addPermission($owner, $p); }
        foreach ($this->declarativeLoader->loadMenus($manifest) as $m) { $this->addMenu($owner, $m); }
        foreach ($this->declarativeLoader->loadSeo($manifest) as $s) { $this->addSeo($owner, $s); }
        foreach ($this->declarativeLoader->loadSitemaps($manifest) as $sm) { $this->addSitemap($owner, $sm); }
        $contributions = $manifest->getContributions();
        if ($contributions->getListeners() !== []) { $this->listeners[$owner] = $contributions->getListeners(); }
        if ($contributions->getSchedules() !== []) { $this->schedules[$owner] = $contributions->getSchedules(); }
        if ($contributions->getHealthChecks() !== []) { $this->healthChecks[$owner] = $contributions->getHealthChecks(); }
        foreach ($manifest->getContributions()->getSlots() as $slotId => $slotDef) {
            $id = is_string($slotId) ? $slotId : (is_array($slotDef) ? ($slotDef['id'] ?? '') : '');
            if ($id !== '') {
                $this->isUnique($owner, 'slot', 'slot:' . $id);
            }
            $this->slots[$owner][$slotId] = $slotDef;
        }
    }

    public function collect(string $extensionId, ExtensionProviderInterface $provider): void
    {
        if ($provider instanceof ConfigContributorInterface) { $this->configs[$extensionId] = $provider->configurations(); }
        if ($provider instanceof HealthCheckContributorInterface) { $this->healthChecks[$extensionId] = $provider->healthChecks(); }
        if ($provider instanceof RequirementContributorInterface) { $this->requirements[$extensionId] = $provider->checkRequirements(); }
        if ($provider instanceof ExtensionConfigSchemaInterface) { $this->configSchemas[$extensionId] = $provider->getConfigSchema(); }
        if ($provider instanceof EventContributorInterface) { $this->listeners[$extensionId] = $provider->listeners(); }
        if ($provider instanceof ScheduleContributorInterface) { $this->schedules[$extensionId] = $provider->schedules(); }
        if ($provider instanceof MigrationContributorInterface) { $this->migrations[$extensionId] = $provider->migrations(); }
        if ($provider instanceof SlotContributorInterface) {
            $slots = $provider->slots();
            $slotsArray = is_array($slots) ? $slots : iterator_to_array($slots);
            foreach ($slotsArray as $slotId => $slotDef) {
                $id = is_string($slotId) ? $slotId : (is_array($slotDef) ? ($slotDef['id'] ?? '') : '');
                if ($id !== '') {
                    $this->isUnique($extensionId, 'slot', 'slot:' . $id);
                }
            }
            $this->slots[$extensionId] = array_merge($this->slots[$extensionId] ?? [], $slotsArray);
        }
        if ($provider instanceof RouteContributorInterface || method_exists($provider, 'routes')) {
            foreach ($provider->routes() as $r) {
                $r instanceof RouteContribution ? $this->addRoute($extensionId, $r) : $this->routes[$extensionId][] = $r;
            }
        }
        if ($provider instanceof TranslationContributorInterface || method_exists($provider, 'translations')) {
            foreach ($provider->translations() as $t) {
                $t instanceof TranslationContribution ? $this->addTranslation($extensionId, $t) : $this->translations[$extensionId][] = $t;
            }
        }
        if ($provider instanceof MiddlewareContributorInterface || method_exists($provider, 'middlewares')) {
            foreach ($provider->middlewares() as $m) {
                $m instanceof MiddlewareContribution ? $this->addMiddleware($extensionId, $m) : $this->middlewares[$extensionId][] = $m;
            }
        }
        if ($provider instanceof ViewContributorInterface || method_exists($provider, 'views')) {
            foreach ($provider->views() as $v) {
                $v instanceof ViewContribution ? $this->addView($extensionId, $v) : $this->views[$extensionId][] = $v;
            }
        }
        if ($provider instanceof AssetContributorInterface) {
            foreach ($provider->assets() as $a) { if ($a instanceof AssetContribution) { $this->addAsset($extensionId, $a); } }
        }
        if ($provider instanceof CommandContributorInterface) {
            foreach ($provider->commands() as $cmd) {
                $c = $cmd instanceof CommandContribution ? $cmd : new CommandContribution((string)$cmd, (string)$cmd, $extensionId);
                $this->addCommand($extensionId, $c);
            }
        }
        if ($provider instanceof MenuContributorInterface || method_exists($provider, 'menuItems')) {
            foreach ($provider->menuItems() as $menu) {
                $menu instanceof NavigationContribution ? $this->addMenu($extensionId, $menu) : $this->menus[$extensionId][] = $menu;
            }
        }
        if ($provider instanceof PermissionContributorInterface) {
            foreach ($provider->permissions() as $perm) { if ($perm instanceof PermissionContribution) { $this->addPermission($extensionId, $perm); } }
        }
        if ($provider instanceof SeoContributorInterface) {
            foreach ($provider->seo() as $seo) { if ($seo instanceof SeoContribution) { $this->addSeo($extensionId, $seo); } }
        }
        if ($provider instanceof SitemapContributorInterface) {
            foreach ($provider->sitemaps() as $sm) { if ($sm instanceof SitemapContribution) { $this->addSitemap($extensionId, $sm); } }
        }
    }

    public function reset(): void
    {
        $this->routes = $this->translations = $this->middlewares = $this->views = [];
        $this->assets = $this->commands = $this->listeners = $this->schedules = [];
        $this->migrations = $this->menus = $this->permissions = $this->slots = [];
        $this->configs = $this->healthChecks = $this->requirements = $this->configSchemas = [];
        $this->seo = $this->sitemaps = $this->registeredKeys = $this->globalRegistry = [];
    }

    public function remove(string $owner): void
    {
        unset(
            $this->routes[$owner], $this->translations[$owner], $this->middlewares[$owner], $this->views[$owner],
            $this->assets[$owner], $this->commands[$owner], $this->listeners[$owner], $this->schedules[$owner],
            $this->migrations[$owner], $this->menus[$owner], $this->permissions[$owner], $this->slots[$owner],
            $this->configs[$owner], $this->healthChecks[$owner], $this->requirements[$owner],
            $this->configSchemas[$owner], $this->seo[$owner], $this->sitemaps[$owner]
        );

        foreach ($this->globalRegistry as $type => $entries) {
            foreach ($entries as $k => $registeredOwner) {
                if ($registeredOwner === $owner) { unset($this->globalRegistry[$type][$k]); }
            }
        }
    }

    public function getRoutes(?string $owner = null): array { return $owner !== null ? ($this->routes[$owner] ?? []) : $this->routes; }
    public function getAllRoutes(): array { return $this->flatten($this->routes); }
    public function getTranslations(?string $owner = null): array { return $owner !== null ? ($this->translations[$owner] ?? []) : $this->translations; }
    public function getAllTranslations(): array { return $this->flatten($this->translations); }
    public function getMiddlewares(?string $owner = null): array { return $owner !== null ? ($this->middlewares[$owner] ?? []) : $this->middlewares; }
    public function getAllMiddlewares(): array { return $this->flatten($this->middlewares); }
    public function getViews(?string $owner = null): array { return $owner !== null ? ($this->views[$owner] ?? []) : $this->views; }
    public function getAllViews(): array { return $this->flatten($this->views); }
    public function getAssets(): array { return $this->assets; }
    public function getCommands(): array { return $this->commands; }
    public function getListeners(): array { return $this->listeners; }
    public function getSchedules(): array { return $this->schedules; }
    public function getMigrations(): array { return $this->migrations; }
    public function getMenus(): array { return $this->menus; }
    public function getPermissions(): array { return $this->permissions; }
    public function getSlots(): array { return $this->slots; }
    public function getConfigs(): array { return $this->configs; }
    public function getHealthChecks(): array { return $this->healthChecks; }
    public function getRequirements(): array { return $this->requirements; }
    public function getConfigSchemas(): array { return $this->configSchemas; }
    public function getSeo(): array { return $this->seo; }
    public function getSitemaps(): array { return $this->sitemaps; }

    public function buildCatalog(): ContributionCatalog
    {
        return new ContributionCatalog(
            [], $this->getAllRoutes(), $this->getAllMiddlewares(), $this->getAllViews(),
            $this->getAllTranslations(), $this->assets, $this->commands, $this->listeners,
            $this->schedules, $this->permissions, $this->menus, $this->slots,
            $this->healthChecks, $this->seo, $this->sitemaps, $this->migrations
        );
    }

    private function flatten(array $items): array { return array_merge(...array_values($items) ?: [[]]); }

    private function addRoute(string $owner, RouteContribution $route): void
    {
        $r = $route->getOwner() !== '' ? $route : $route->withOwner($owner);
        if ($this->isUnique($owner, 'route', 'route:' . $r->getMethod() . ':' . $r->getPath() . ':' . $r->getScope())) {
            $this->routes[$owner][] = $r;
        }
    }

    private function addTranslation(string $owner, TranslationContribution $translation): void
    {
        $t = $translation->getOwner() !== '' ? $translation : $translation->withOwner($owner);
        if ($this->isUnique($owner, 'translation', 'translation:' . $t->getNamespace())) { $this->translations[$owner][] = $t; }
    }

    private function addView(string $owner, ViewContribution $view): void
    {
        $v = $view->getOwner() !== '' ? $view : $view->withOwner($owner);
        if ($this->isUnique($owner, 'view', 'view:' . $v->getNamespace())) { $this->views[$owner][] = $v; }
    }

    private function addAsset(string $owner, AssetContribution $asset): void
    {
        $a = $asset->getOwner() !== '' ? $asset : $asset->withOwner($owner);
        if ($this->isUnique($owner, 'asset', 'asset:' . $a->getHandle())) { $this->assets[$owner][] = $a; }
    }

    private function addCommand(string $owner, CommandContribution $command): void
    {
        $c = $command->getOwner() !== '' ? $command : $command->withOwner($owner);
        if ($this->isUnique($owner, 'command', 'command:' . $c->getName())) { $this->commands[$owner][] = $c; }
    }

    private function addMiddleware(string $owner, MiddlewareContribution $middleware): void
    {
        $m = $middleware->getOwner() !== '' ? $middleware : $middleware->withOwner($owner);
        if ($this->isUnique($owner, 'middleware', 'middleware:' . $m->getAlias())) { $this->middlewares[$owner][] = $m; }
    }

    private function addPermission(string $owner, PermissionContribution $permission): void
    {
        $p = $permission->getOwner() !== '' ? $permission : $permission->withOwner($owner);
        if ($this->isUnique($owner, 'permission', 'permission:' . $p->getKey())) { $this->permissions[$owner][] = $p; }
    }

    private function addMenu(string $owner, NavigationContribution $menu): void
    {
        $this->menus[$owner][] = $menu->getOwner() !== '' ? $menu : $menu->withOwner($owner);
    }

    private function addSeo(string $owner, SeoContribution $seo): void
    {
        $s = $seo->getOwner() !== '' ? $seo : $seo->withOwner($owner);
        if ($this->isUnique($owner, 'seo', 'seo:' . $s->getRoutePattern())) { $this->seo[$owner][] = $s; }
    }

    private function addSitemap(string $owner, SitemapContribution $sitemap): void
    {
        $sm = $sitemap->getOwner() !== '' ? $sitemap : $sitemap->withOwner($owner);
        if ($this->isUnique($owner, 'sitemap', 'sitemap:' . $sm->getSection())) { $this->sitemaps[$owner][] = $sm; }
    }

    private function isUnique(string $owner, string $type, string $key): bool
    {
        if (in_array($type, ['route', 'command', 'asset', 'permission', 'shortcode'], true)) {
            if (isset($this->globalRegistry[$type][$key])) {
                $existingOwner = $this->globalRegistry[$type][$key];
                if ($existingOwner !== $owner) {
                    throw new StateConflictException(sprintf('Collision detected for contribution [%s] with identifier [%s]: already registered by [%s], attempted by [%s].', $type, $key, $existingOwner, $owner));
                }
                return false;
            }
            $this->globalRegistry[$type][$key] = $owner;
        }

        $identity = $owner . ':' . $type . ':' . $key;
        if (isset($this->registeredKeys[$identity])) {
            return false;
        }
        return $this->registeredKeys[$identity] = true;
    }
}
