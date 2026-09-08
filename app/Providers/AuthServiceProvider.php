<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Application\Contracts\OAuthIdentityRepositoryInterface;
use App\Application\Auth\OAuthAccountLinker;
use App\Auth\Contracts\OAuthProviderResolverInterface;
use App\Auth\Contracts\PermissionCheckerInterface;
use App\Auth\Gate;
use App\Auth\Policies\ThreadPolicy;
use App\Auth\RbacEngine;
use App\Core\ServiceProvider;
use App\Domain\Entities\Thread;
use App\Infrastructure\Authorization\EntityManagerPrincipalAuthorization;
use App\Infrastructure\OAuth\DefaultOAuthProviderResolver;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(RbacEngine::class, function () {
            return new RbacEngine(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface::class)
            );
        });

        $this->container->singleton(PermissionCheckerInterface::class, function () {
            return $this->container->get(RbacEngine::class);
        });

        $this->container->singleton(PrincipalAuthorizationInterface::class, function () {
            return new EntityManagerPrincipalAuthorization(
                $this->container->get(EntityStoreInterface::class),
                $this->container->get(PermissionCheckerInterface::class)
            );
        });

        $this->container->singleton(Gate::class, function () {
            Gate::definePolicy(Thread::class, new ThreadPolicy());
            return new Gate();
        });

        $this->container->singleton(OAuthProviderResolverInterface::class, function () {
            return new DefaultOAuthProviderResolver($this->container->get(HttpClientInterface::class));
        });

        $this->container->singleton(OAuthAccountLinker::class, function () {
            return new OAuthAccountLinker(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface::class),
                $this->container->get(OAuthIdentityRepositoryInterface::class),
                $this->container->has(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    ? $this->container->get(\App\Shared\Application\Transaction\TransactionManagerInterface::class)
                    : null
            );
        });
    }
}
