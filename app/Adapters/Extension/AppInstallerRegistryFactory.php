<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Adapters\AppRouteInstaller;
use App\Core\Container;
use App\Http\Router;
use Framework\Contracts\Extension\AssetContributorInterface;
use Framework\Contracts\Extension\CommandContributorInterface;
use Framework\Contracts\Extension\ConfigContributorInterface;
use Framework\Contracts\Extension\EventContributorInterface;
use Framework\Contracts\Extension\HealthCheckContributorInterface;
use Framework\Contracts\Extension\MenuContributorInterface;
use Framework\Contracts\Extension\MiddlewareContributorInterface;
use Framework\Contracts\Extension\PermissionContributorInterface;
use Framework\Contracts\Extension\RouteContributorInterface;
use Framework\Contracts\Extension\ScheduleContributorInterface;
use Framework\Contracts\Extension\SeoContributorInterface;
use Framework\Contracts\Extension\SitemapContributorInterface;
use Framework\Contracts\Extension\SlotContributorInterface;
use Framework\Contracts\Extension\TranslationContributorInterface;
use Framework\Contracts\Extension\ViewContributorInterface;
use Framework\Contracts\RouterInterface;
use Framework\Engine\Installer\AssetInstaller;
use Framework\Engine\Installer\CommandInstaller;
use Framework\Engine\Installer\ConfigInstaller;
use Framework\Engine\Installer\ContributionInstallerRegistry;
use Framework\Engine\Installer\EventInstaller;
use Framework\Engine\Installer\HealthCheckInstaller;
use Framework\Engine\Installer\MenuInstaller;
use Framework\Engine\Installer\MiddlewareInstaller;
use Framework\Engine\Installer\PermissionInstaller;
use Framework\Engine\Installer\ScheduleInstaller;
use Framework\Engine\Installer\SeoInstaller;
use Framework\Engine\Installer\SitemapInstaller;
use Framework\Engine\Installer\SlotInstaller;
use Framework\Engine\Installer\TranslationInstaller;
use Framework\Engine\Installer\ViewInstaller;

final class AppInstallerRegistryFactory
{
    public function createRegistry(Container $container, ?RouterInterface $router = null): ContributionInstallerRegistry
    {
        $registry = new ContributionInstallerRegistry();

        $resolvedRouter = $router ?? ($container->has(Router::class) ? $container->get(Router::class) : null);
        if ($resolvedRouter instanceof RouterInterface) {
            $registry->registerInstaller('routes', RouteContributorInterface::class, 'routes', new AppRouteInstaller($resolvedRouter), 10);
        }

        $registry->registerInstaller('configs', ConfigContributorInterface::class, 'configurations', new ConfigInstaller(), 5);
        $registry->registerInstaller('translations', TranslationContributorInterface::class, 'translations', new TranslationInstaller(), 20);
        $registry->registerInstaller('views', ViewContributorInterface::class, 'views', new ViewInstaller(), 30);
        $registry->registerInstaller('middlewares', MiddlewareContributorInterface::class, 'middlewares', new MiddlewareInstaller(null, $container), 40);
        $registry->registerInstaller('assets', AssetContributorInterface::class, 'assets', new AssetInstaller(), 50);
        $registry->registerInstaller('commands', CommandContributorInterface::class, 'commands', new CommandInstaller(), 60);
        $registry->registerInstaller('listeners', EventContributorInterface::class, 'listeners', new EventInstaller(), 70);
        PermissionInstaller::setHooks(
            installHook: function (string $extensionId, array $contributions): void {
                $registry = \App\Security\PermissionRegistry::getInstance();
                foreach ($contributions as $item) {
                    if (is_object($item) && enum_exists($item::class)) {
                        $registry->registerEnum($item::class, $extensionId);
                    } elseif (is_string($item) && enum_exists($item)) {
                        $registry->registerEnum($item, $extensionId);
                    } else {
                        $registry->registerContribution($item, $extensionId);
                    }
                }
            },
            uninstallHook: function (string $extensionId): void {
                \App\Security\PermissionRegistry::getInstance()->unregisterOwner($extensionId);
            }
        );
        $registry->registerInstaller('permissions', PermissionContributorInterface::class, 'permissions', new PermissionInstaller(), 90);
        $registry->registerInstaller('menus', MenuContributorInterface::class, 'menuItems', new MenuInstaller(), 100);
        $registry->registerInstaller('slots', SlotContributorInterface::class, 'slots', new SlotInstaller(), 110);
        $registry->registerInstaller('healthChecks', HealthCheckContributorInterface::class, 'healthChecks', new HealthCheckInstaller(), 120);
        $registry->registerInstaller('seo', SeoContributorInterface::class, 'seo', new SeoInstaller(), 130);
        $registry->registerInstaller('sitemaps', SitemapContributorInterface::class, 'sitemaps', new SitemapInstaller(), 140);

        return $registry;
    }
}
