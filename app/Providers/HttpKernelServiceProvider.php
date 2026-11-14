<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\Container;
use App\Core\Routing\Contracts\RouteParameterTransformerInterface;
use App\Core\ServiceProvider;
use App\Http\Routing\RoutePolicyRegistry;
use App\Http\Security\CspNonceProvider;
use App\Services\UserRouteParameterTransformer;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class HttpKernelServiceProvider extends ServiceProvider implements ExtensionProviderInterface
{
    public function register(?RegistrationContext $context = null): void
    {
        if ($context instanceof Container) {
            $this->container = $context;
        }

        $this->container->singleton(
            RouteParameterTransformerInterface::class,
            UserRouteParameterTransformer::class
        );

        $this->container->singleton(RoutePolicyRegistry::class, RoutePolicyRegistry::class);
        $this->container->singleton(CspNonceProvider::class, fn () => new CspNonceProvider());
    }

    public function boot(?RuntimeContext $context = null): void
    {
    }
}
