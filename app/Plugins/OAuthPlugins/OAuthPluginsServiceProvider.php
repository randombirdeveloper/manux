<?php

declare(strict_types=1);

namespace App\Plugins\OAuthPlugins;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class OAuthPluginsServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('oauth_google', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\OAuthPlugins\Controllers\AdminOAuthSettingsController::class, function () {
            return new \App\Plugins\OAuthPlugins\Controllers\AdminOAuthSettingsController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        GoogleAuthPlugin::setAttached(true);
        GithubAuthPlugin::setAttached(true);
        DiscordAuthPlugin::setAttached(true);
        FacebookAuthPlugin::setAttached(true);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('OAuthPlugins', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'oauth_google'));

        $apiFile = \App\Core\Path::plugin('OAuthPlugins', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'oauth_google'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('OAuthPlugins', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('oauth_google', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('OAuthPlugins', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('oauth_google', 'plugin.oauth_google', $viewDir, [
  0 => 'admin/oauth/settings',
])];
        }

        return [];
    }
}
