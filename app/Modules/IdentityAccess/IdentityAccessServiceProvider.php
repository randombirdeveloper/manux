<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Modules\IdentityAccess\Infrastructure\Persistence\IdentityAccessRepositoryRegistrar;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class IdentityAccessServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('identity_access', FeatureType::MODULE, self::class, 20);
    }

    public function register(RegistrationContext $context): void
    {
        IdentityAccessRepositoryRegistrar::register($context);

        $context->singleton(\App\Application\Contracts\CredentialVerificationServiceInterface::class, function () use ($context) {
            return new \App\Modules\IdentityAccess\Application\Service\CredentialVerificationService(
                $context->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $context->get(\App\Modules\IdentityAccess\Domain\Repository\LegacyPasswordRepositoryInterface::class)
            );
        });

        $context->singleton(\App\Modules\IdentityAccess\Application\Service\CredentialVerificationService::class, function () use ($context) {
            return $context->get(\App\Application\Contracts\CredentialVerificationServiceInterface::class);
        });
    }

    public function boot(RuntimeContext $context): void
    {
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\FileLoader::path('routes.identity_access.web');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, null));

        $apiFile = \App\Core\FileLoader::path('routes.identity_access.api');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, null));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::app("Modules/IdentityAccess/Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('identity_access', $locale, $group, [], $file);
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
        return [];
    }
}
