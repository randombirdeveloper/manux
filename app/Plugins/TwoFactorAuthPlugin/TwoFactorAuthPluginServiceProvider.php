<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin;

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

final class TwoFactorAuthPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
    public function migrations(): array
    {
        return [
            \App\Plugins\TwoFactorAuthPlugin\Migrations\CreateUserTwoFactorAuthTable::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('two_factor_auth', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService::class, function () use ($context) {
            $repo = $context->has(\App\Modules\IdentityAccess\Domain\Repository\TwoFactorAuthRepositoryInterface::class)
                ? $context->get(\App\Modules\IdentityAccess\Domain\Repository\TwoFactorAuthRepositoryInterface::class)
                : null;
            return new \App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService($repo);
        });

        $context->singleton(\App\Contracts\Auth\TwoFactorTotpGateway::class, function () use ($context) {
            return $context->get(\App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService::class);
        });

        $context->singleton(\App\Plugins\TwoFactorAuthPlugin\Controllers\TwoFactorAuthController::class, function () use ($context) {
            return new \App\Plugins\TwoFactorAuthPlugin\Controllers\TwoFactorAuthController(null, null, $context->get(\App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService::class));
        });
    }

    public function boot(RuntimeContext $context): void
    {
        TwoFactorAuthPlugin::setAttached(true);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('TwoFactorAuthPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'two_factor_auth'));

        $apiFile = \App\Core\Path::plugin('TwoFactorAuthPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'two_factor_auth'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('TwoFactorAuthPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('two_factor_auth', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('TwoFactorAuthPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('two_factor_auth', 'plugin.two-factor-auth', $viewDir, [
  0 => 'auth/2fa_setup',
])];
        }

        return [];
    }
}
