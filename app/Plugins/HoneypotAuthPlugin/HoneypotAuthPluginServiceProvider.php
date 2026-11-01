<?php

declare(strict_types=1);

namespace App\Plugins\HoneypotAuthPlugin;

use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use App\Domain\Enums\AdminNavGroup;
use App\Navigation\AdminNavItem;
use App\Navigation\AdminNavigationRegistry;
use App\Domain\Enums\SystemCapability;
use Framework\Contracts\Extension\MenuContributorInterface;

final class HoneypotAuthPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'honeypot',
                routeName: 'admin.honeypot',
                labelKey: 'admin.modules.honeypot.title',
                iconClass: 'fa-shield-virus',
                group: AdminNavGroup::SYSTEM,
                order: 15,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'honeypot',
                parentKey: 'security_group',
            ),
        ];
    }
    public function migrations(): array
    {
        return [
            \App\Plugins\HoneypotAuthPlugin\Migrations\CreateHoneypotLoginsTable::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('honeypot', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\HoneypotAuthPlugin\Controllers\FakeAdminLoginController::class, function () {
            return new \App\Plugins\HoneypotAuthPlugin\Controllers\FakeAdminLoginController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        HoneypotAuthPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('HoneypotAuthPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'honeypot'));

        $apiFile = \App\Core\Path::plugin('HoneypotAuthPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'honeypot'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'honeypot',
            \App\Core\Path::plugin('HoneypotAuthPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('HoneypotAuthPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('honeypot', 'plugin.honeypot', $viewDir, [
  0 => 'admin/honeypot/index',
  1 => 'admin/login/honeypot',
])];
        }

        return [];
    }
}
