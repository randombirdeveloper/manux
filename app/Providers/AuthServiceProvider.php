<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Modules\IdentityAccess\Domain\Repository\OAuthIdentityRepositoryInterface;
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
    public function register(?\Framework\Contracts\Extension\RegistrationContext $context = null): void
    {
        if ($context instanceof \App\Core\Container) {
            $this->container = $context;
        }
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

        $this->container->singleton(\App\Application\Auth\PasswordPolicyService::class, function () {
            return new \App\Application\Auth\PasswordPolicyService($this->container->get(\App\I18n\Translator::class));
        });

        $this->container->singleton(\App\Application\Auth\RememberLoginService::class, function () {
            return new \App\Application\Auth\RememberLoginService(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RememberLoginTokenRepositoryInterface::class)
            );
        });

        $this->container->singleton(\App\Application\Auth\EmailVerificationService::class, function () {
            return new \App\Application\Auth\EmailVerificationService(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\EmailVerificationTokenRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $this->container->has(\App\Notifications\MailerInterface::class) ? $this->container->get(\App\Notifications\MailerInterface::class) : null,
                $this->container->get(\App\I18n\Translator::class)
            );
        });

        $this->container->singleton(\App\Application\Auth\RegistrationFlowService::class, function () {
            return new \App\Application\Auth\RegistrationFlowService(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $this->container->get(\App\Application\Auth\PasswordPolicyService::class),
                $this->container->get(\App\Settings\SettingsSchemaManager::class),
                $this->container->get(\App\Application\Contracts\SessionAuthenticatorInterface::class),
                $this->container->get(\App\Cqrs\Outbox\OutboxDispatcher::class),
                $this->container->get(\App\Application\Auth\EmailVerificationService::class),
                $this->container->get(\App\I18n\Translator::class)
            );
        });

        $this->container->singleton(\App\Application\Auth\AuthenticationFlowService::class, function () {
            return new \App\Application\Auth\AuthenticationFlowService(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $this->container->get(\App\Application\Contracts\SessionAuthenticatorInterface::class),
                $this->container->get(\App\Application\Auth\RememberLoginService::class),
                $this->container->has(\App\Application\Contracts\LoginSecurityInterface::class) ? $this->container->get(\App\Application\Contracts\LoginSecurityInterface::class) : null,
                $this->container->get(\App\Settings\SettingsSchemaManager::class),
                $this->container->get(\App\I18n\Translator::class)
            );
        });

        $this->container->singleton(\App\Http\Middlewares\RememberLoginMiddleware::class, function () {
            return new \App\Http\Middlewares\RememberLoginMiddleware(
                $this->container->get(\App\Application\Auth\RememberLoginService::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $this->container->get(\App\Application\Contracts\SessionAuthenticatorInterface::class)
            );
        });
    }
}
