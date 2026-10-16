<?php

declare(strict_types=1);

namespace App\Plugins\UserBlockPlugin;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use App\Modules\Engagement\Domain\Repository\UserBlockRepositoryInterface;
use App\Plugins\UserBlockPlugin\Controllers\AdminBlockSettingsController;
use App\Plugins\UserBlockPlugin\Controllers\UserBlockApiController;
use App\Plugins\UserBlockPlugin\Services\UserBlockManager;
use App\Settings\SettingsSchemaManager;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class UserBlockPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('user_block', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(UserBlockManager::class, static function ($c): UserBlockManager {
            $repo = $c->has(UserBlockRepositoryInterface::class)
                ? $c->get(UserBlockRepositoryInterface::class)
                : null;
            $settings = $c->has(SettingsSchemaManager::class)
                ? $c->get(SettingsSchemaManager::class)
                : null;
            return new UserBlockManager($repo, $settings);
        });

        $context->singleton(UserBlockApiController::class, static function ($c): UserBlockApiController {
            $manager = $c->has(UserBlockManager::class)
                ? $c->get(UserBlockManager::class)
                : null;
            return new UserBlockApiController($manager);
        });

        $context->singleton(AdminBlockSettingsController::class, static function (): AdminBlockSettingsController {
            return new AdminBlockSettingsController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        UserBlockPlugin::setAttached(true);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('UserBlockPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'user_block'));

        $apiFile = \App\Core\Path::plugin('UserBlockPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'user_block'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('UserBlockPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('user_block', $locale, $group, [], $file);
                }
            }
        }

        return $sources;
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('UserBlockPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('user_block', 'plugin.user_block', $viewDir, [
  0 => 'admin/blocks/settings',
])];
        }

        return [];
    }
}
