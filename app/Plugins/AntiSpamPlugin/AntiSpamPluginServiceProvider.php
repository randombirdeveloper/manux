<?php

declare(strict_types=1);

namespace App\Plugins\AntiSpamPlugin;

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

final class AntiSpamPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'antispam',
                routeName: 'admin.antispam',
                labelKey: 'plugins.antispam.title',
                iconClass: 'fa-user-shield',
                group: AdminNavGroup::SYSTEM,
                order: 20,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'anti_spam',
                parentKey: 'security_group',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('anti_spam', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\AntiSpamPlugin\Services\Gd2CaptchaGenerator::class, function () {
            return new \App\Plugins\AntiSpamPlugin\Services\Gd2CaptchaGenerator();
        });
        $context->singleton(\App\Plugins\AntiSpamPlugin\Services\RateLimitGuard::class, function () {
            return new \App\Plugins\AntiSpamPlugin\Services\RateLimitGuard();
        });
        $context->singleton(\App\Plugins\AntiSpamPlugin\Services\AbuseFingerprintDetector::class, function () {
            return new \App\Plugins\AntiSpamPlugin\Services\AbuseFingerprintDetector();
        });
        $context->singleton(\App\Plugins\AntiSpamPlugin\Controllers\AdminAntiSpamController::class, function () {
            return new \App\Plugins\AntiSpamPlugin\Controllers\AdminAntiSpamController();
        });
        $context->singleton(\App\Plugins\AntiSpamPlugin\Controllers\CaptchaApiController::class, function () {
            return new \App\Plugins\AntiSpamPlugin\Controllers\CaptchaApiController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        AntiSpamPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('AntiSpamPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'anti_spam'));

        $apiFile = \App\Core\Path::plugin('AntiSpamPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'anti_spam'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'anti_spam',
            \App\Core\Path::plugin('AntiSpamPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('AntiSpamPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('anti_spam', 'plugin.anti_spam', $viewDir, [
  0 => 'admin/antispam/index',
])];
        }

        return [];
    }
}
