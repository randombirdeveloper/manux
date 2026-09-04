<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin;

use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class TwoFactorAuthPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('two-factor-auth', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(Container $container): void
    {
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = __DIR__ . '/Infrastructure/Http/Routes/web.php';
        if (file_exists($webFile)) {
            $routes = require $webFile;
            if (is_array($routes)) {
                foreach ($routes as $route) {
                    if ($route instanceof RouteDefinition) {
                        $definitions[] = $route;
                    } elseif (is_array($route)) {
                        $definitions[] = RouteDefinition::fromArray($route, RouteScope::WEB, 'two-factor-auth');
                    }
                }
            }
        }

        $apiFile = __DIR__ . '/Infrastructure/Http/Routes/api.php';
        if (file_exists($apiFile)) {
            $routes = require $apiFile;
            if (is_array($routes)) {
                foreach ($routes as $route) {
                    if ($route instanceof RouteDefinition) {
                        $definitions[] = $route;
                    } elseif (is_array($route)) {
                        $definitions[] = RouteDefinition::fromArray($route, RouteScope::API, 'two-factor-auth');
                    }
                }
            }
        }

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = ['en', 'tr', 'de'];
        foreach ($locales as $locale) {
            $dir = __DIR__ . "/Resources/lang/{$locale}";
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('two-factor-auth', $locale, $group, [], $file);
                }
            }
        }

        return $sources;
    }

    public function middlewares(): array
    {
        return [
            new \App\Core\Http\MiddlewareDefinition(
                'two_factor',
                \App\Plugins\TwoFactorAuthPlugin\Infrastructure\Http\Middleware\TwoFactorMiddleware::class,
                'web'
            ),
        ];
    }

    public function views(): array
    {
        $viewDir = __DIR__ . '/Resources/views';
        if (is_dir($viewDir)) {
            return [new ViewSource('two-factor-auth', 'plugin.two-factor-auth', $viewDir, array (
  0 => 'auth/2fa_setup',
))];
        }

        return [];
    }
}
