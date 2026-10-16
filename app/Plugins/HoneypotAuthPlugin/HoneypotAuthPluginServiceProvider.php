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

final class HoneypotAuthPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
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
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('HoneypotAuthPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('honeypot', $locale, $group, [], $file);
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
