<?php

declare(strict_types=1);

namespace App\Plugins\BadgePlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class BadgePluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('badge', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Http\Controllers\Admin\AdminBadgeController::class);
        $context->singleton(\App\Plugins\BadgePlugin\Services\BadgeRuleEvaluator::class);
        $context->singleton(\App\Plugins\BadgePlugin\Services\BadgeRecalculationService::class);
    }

    public function boot(RuntimeContext $context): void
    {
        BadgePlugin::setAttached(true);

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('user_profile_badges', function (array $badges = []): string {
            if (!BadgePlugin::isAttached() || empty($badges)) {
                return '';
            }

            return \App\Core\FileLoader::capture('plugin.badge.views.badge_list', ['badges' => $badges]);
        });
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('BadgePlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'badge'));

        $apiFile = \App\Core\Path::plugin('BadgePlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'badge'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('BadgePlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('badge', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('BadgePlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('badge', 'plugin.badge', $viewDir, [
  0 => 'admin/badges/index',
  1 => 'admin/badges/add',
  2 => 'admin/badges/edit',
])];
        }

        return [];
    }
}
