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
use Framework\Engine\Installer\CommandInstaller;
use Framework\Engine\Installer\ConfigInstaller;
use Framework\Engine\Installer\ContributionInstallerRegistry;
use Framework\Engine\Installer\HealthCheckInstaller;
use Framework\Engine\Installer\MenuInstaller;
use Framework\Engine\Installer\MiddlewareInstaller;
use Framework\Engine\Installer\PermissionInstaller;
use Framework\Engine\Installer\ScheduleInstaller;
use Framework\Engine\Installer\SeoInstaller;
use Framework\Engine\Installer\SitemapInstaller;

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
        $registry->registerInstaller(
            'translations',
            TranslationContributorInterface::class,
            'translations',
            new AppTranslationInstaller(\App\Core\I18n\TranslationSourceRegistry::getDefaultInstance()),
            8
        );
        $registry->registerInstaller(
            'views',
            ViewContributorInterface::class,
            'views',
            new AppViewInstaller(\App\Core\View\ViewRegistry::getDefaultInstance()),
            30
        );
        $registry->registerInstaller('middlewares', MiddlewareContributorInterface::class, 'middlewares', new MiddlewareInstaller(null, $container), 40);
        $registry->registerInstaller(
            'assets',
            AssetContributorInterface::class,
            'assets',
            new AppAssetInstaller(\App\View\Theme\StyleLoader::getInstance()),
            50
        );
        $registry->registerInstaller('commands', CommandContributorInterface::class, 'commands', new CommandInstaller(), 60);
        $registry->registerInstaller('listeners', EventContributorInterface::class, 'listeners', new AppEventInstaller($container), 70);
        $registry->registerInstaller(
            'schedules',
            ScheduleContributorInterface::class,
            'schedules',
            new ScheduleInstaller(
                installHook: static function (string $extensionId, array $contributions): void {
                    $taskRegistry = \App\Plugins\Registry\ScheduledTaskRegistry::getInstance();
                    foreach ($contributions as $taskName => $taskConfig) {
                        if (is_callable($taskConfig)) {
                            $taskRegistry->registerTask($extensionId, (string)$taskName, $taskConfig);
                        } elseif (is_array($taskConfig) && isset($taskConfig['handler']) && is_callable($taskConfig['handler'])) {
                            $taskRegistry->registerTask(
                                $extensionId,
                                (string)$taskName,
                                $taskConfig['handler'],
                                (string)($taskConfig['expression'] ?? '* * * * *')
                            );
                        }
                    }
                },
                uninstallHook: static function (string $extensionId): void {
                    \App\Plugins\Registry\ScheduledTaskRegistry::getInstance()->unregisterOwner($extensionId);
                }
            ),
            80
        );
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
        $registry->registerInstaller(
            'menus',
            MenuContributorInterface::class,
            'menuItems',
            new MenuInstaller(
                installHook: static function (string $extensionId, array $contributions): void {
                    $navRegistry = \App\Navigation\AdminNavigationRegistry::getDefaultInstance();
                    foreach ($contributions as $contribution) {
                        if ($contribution instanceof \App\Navigation\AdminNavItem || $contribution instanceof \Framework\Contracts\Extension\NavigationContribution || is_array($contribution)) {
                            $navRegistry->registerContribution($contribution, $extensionId);
                        }
                    }
                },
                uninstallHook: static function (string $extensionId): void {
                    \App\Navigation\AdminNavigationRegistry::getDefaultInstance()->removeByExtension($extensionId);
                }
            ),
            100
        );
        $registry->registerInstaller('slots', SlotContributorInterface::class, 'slots', new AppSlotInstaller(), 110);
        $registry->registerInstaller('healthChecks', HealthCheckContributorInterface::class, 'healthChecks', new HealthCheckInstaller(), 120);
        $registry->registerInstaller('seo', SeoContributorInterface::class, 'seo', new SeoInstaller(), 130);
        $registry->registerInstaller('sitemaps', SitemapContributorInterface::class, 'sitemaps', new SitemapInstaller(), 140);

        return $registry;
    }
}
