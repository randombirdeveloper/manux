<?php

declare(strict_types=1);

namespace App\Plugins\SecurityEnhancementsPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class SecurityEnhancementsPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('security_enhancements', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        if (!$context->has(\App\Modules\IdentityAccess\Domain\Repository\LoginSecurityRepositoryInterface::class)) {
            $context->singleton(\App\Modules\IdentityAccess\Domain\Repository\LoginSecurityRepositoryInterface::class, function () {
                return new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseLoginSecurityRepository();
            });
        }
        $context->singleton(\App\Application\Contracts\LoginSecurityInterface::class, function () use ($context) {
            return new \App\Plugins\SecurityEnhancementsPlugin\Services\LoginSecurityService($context->get(\App\Modules\IdentityAccess\Domain\Repository\LoginSecurityRepositoryInterface::class));
        });
        $context->singleton(\App\Plugins\SecurityEnhancementsPlugin\Controllers\SecuritySessionController::class, function () use ($context) {
            return new \App\Plugins\SecurityEnhancementsPlugin\Controllers\SecuritySessionController($context->get(\App\Application\Contracts\LoginSecurityInterface::class));
        });
    }

    public function boot(RuntimeContext $context): void
    {
        SecurityEnhancementsPlugin::setAttached(true);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('SecurityEnhancementsPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'security_enhancements'));

        $apiFile = \App\Core\Path::plugin('SecurityEnhancementsPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'security_enhancements'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('SecurityEnhancementsPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('security_enhancements', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('SecurityEnhancementsPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('security_enhancements', 'plugin.security_enhancements', $viewDir, [
])];
        }

        return [];
    }
}
