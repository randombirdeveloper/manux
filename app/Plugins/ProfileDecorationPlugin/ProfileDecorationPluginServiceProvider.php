<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class ProfileDecorationPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('profile_decoration', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\ProfileDecorationPlugin\Services\DecorationService::class, function () {
            return new \App\Plugins\ProfileDecorationPlugin\Services\DecorationService();
        });
        $context->singleton(\App\Plugins\ProfileDecorationPlugin\Controllers\AdminAvatarFrameController::class, function () {
            return new \App\Plugins\ProfileDecorationPlugin\Controllers\AdminAvatarFrameController();
        });
        $context->singleton(\App\Plugins\ProfileDecorationPlugin\Controllers\ProfileDecorationApiController::class, function () {
            return new \App\Plugins\ProfileDecorationPlugin\Controllers\ProfileDecorationApiController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        ProfileDecorationPlugin::setAttached(true);

        \App\View\SlotRegistry::register('user.avatar', \App\Plugins\ProfileDecorationPlugin\Components\AvatarFrameComponent::class);
        \App\View\SlotRegistry::register('profile.header', \App\Plugins\ProfileDecorationPlugin\Components\ProfileBannerComponent::class);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('ProfileDecorationPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'profile_decoration'));

        $apiFile = \App\Core\Path::plugin('ProfileDecorationPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'profile_decoration'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('ProfileDecorationPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('profile_decoration', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('ProfileDecorationPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('profile_decoration', 'plugin.profile_decoration', $viewDir, [
  0 => 'admin/avatar_frames/index',
  1 => 'admin/avatar_frames/edit',
])];
        }

        return [];
    }
}
