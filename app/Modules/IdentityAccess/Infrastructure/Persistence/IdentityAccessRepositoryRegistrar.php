<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\Repositories\DatabaseEmailVerificationTokenRepository;
use App\Database\Repositories\DatabaseRememberLoginTokenRepository;
use App\Infrastructure\Persistence\EntityManagerPermissionRepository;
use App\Infrastructure\Persistence\EntityManagerRoleRepository;
use App\Infrastructure\Persistence\EntityManagerTenantMembershipRepository;
use App\Infrastructure\Persistence\EntityManagerTenantRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Infrastructure\Persistence\EntityOAuthIdentityRepository;
use App\Modules\IdentityAccess\Domain\Repository\EmailVerificationTokenRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\HoneypotRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\LoginSecurityRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\OAuthIdentityRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\PasswordResetRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RecoveryCodeRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RememberLoginTokenRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\TenantMembershipRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\TenantRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\TwoFactorAuthRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserSessionRepositoryInterface;
use Framework\Contracts\Extension\RegistrationContext;

final class IdentityAccessRepositoryRegistrar
{
    public static function register(RegistrationContext $context): void
    {
        $context->singleton(UserSessionRepositoryInterface::class, function () use ($context) {
            return new DatabaseUserSessionRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(TenantRepositoryInterface::class, function () use ($context) {
            return new EntityManagerTenantRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(TenantMembershipRepositoryInterface::class, function () use ($context) {
            return new EntityManagerTenantMembershipRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(RolePermissionRepositoryInterface::class, function () use ($context) {
            return new DatabaseRolePermissionRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(PasswordResetRepositoryInterface::class, function () use ($context) {
            return new DatabasePasswordResetRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(RecoveryCodeRepositoryInterface::class, function () use ($context) {
            return new DatabaseRecoveryCodeRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(OAuthIdentityRepositoryInterface::class, function () use ($context) {
            return new EntityOAuthIdentityRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(UserRepositoryInterface::class, function () use ($context) {
            return new EntityManagerUserRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(RoleRepositoryInterface::class, function () use ($context) {
            return new EntityManagerRoleRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(PermissionRepositoryInterface::class, function () use ($context) {
            return new EntityManagerPermissionRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(TwoFactorAuthRepositoryInterface::class, function () use ($context) {
            return new DatabaseTwoFactorAuthRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(LoginSecurityRepositoryInterface::class, function () use ($context) {
            return new DatabaseLoginSecurityRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(HoneypotRepositoryInterface::class, function () use ($context) {
            return new DatabaseHoneypotRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(EmailVerificationTokenRepositoryInterface::class, function () use ($context) {
            return new DatabaseEmailVerificationTokenRepository($context->get(Connection::class));
        });

        $context->singleton(RememberLoginTokenRepositoryInterface::class, function () use ($context) {
            return new DatabaseRememberLoginTokenRepository($context->get(Connection::class));
        });

        $context->singleton(\App\Domain\Repositories\TokenRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerTokenRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\IdentityAccess\Domain\Repository\RoleTranslationRepositoryInterface::class, function () use ($context) {
            return new DatabaseRoleTranslationRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\IdentityAccess\Domain\Repository\RoleInheritanceRepositoryInterface::class, function () use ($context) {
            return new DatabaseRoleInheritanceRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\IdentityAccess\Domain\Repository\LegacyPasswordRepositoryInterface::class, function () use ($context) {
            return new DatabaseLegacyPasswordRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\IdentityAccess\Application\Service\NodePermissionAnalyzerService::class, function () use ($context) {
            return new \App\Modules\IdentityAccess\Application\Service\NodePermissionAnalyzerService(
                $context->get(EntityStoreInterface::class)
            );
        });

        $context->singleton(\App\Modules\IdentityAccess\Application\Service\PermissionCombinationService::class, function () use ($context) {
            return new \App\Modules\IdentityAccess\Application\Service\PermissionCombinationService(
                $context->get(\App\Modules\IdentityAccess\Application\Service\NodePermissionAnalyzerService::class),
                $context->get(EntityStoreInterface::class)
            );
        });

        $context->singleton(\App\Modules\IdentityAccess\Application\Service\VisualPermissionMatrixService::class, function () use ($context) {
            return new \App\Modules\IdentityAccess\Application\Service\VisualPermissionMatrixService(
                $context->get(\App\Modules\IdentityAccess\Application\Service\NodePermissionAnalyzerService::class),
                $context->get(\App\Modules\IdentityAccess\Application\Service\PermissionCombinationService::class)
            );
        });

        $context->singleton(\App\Modules\IdentityAccess\Application\Service\UserCriteriaEvaluator::class, function () {
            return new \App\Modules\IdentityAccess\Application\Service\UserCriteriaEvaluator();
        });

        $context->singleton(\App\Modules\IdentityAccess\Application\Service\UserGroupPromotionService::class, function () use ($context) {
            return new \App\Modules\IdentityAccess\Application\Service\UserGroupPromotionService(
                $context->get(UserRepositoryInterface::class),
                $context->has(\App\Security\AuditLoggerInterface::class) ? $context->get(\App\Security\AuditLoggerInterface::class) : null,
                $context->get(EntityStoreInterface::class)
            );
        });

        $context->singleton(\App\Modules\IdentityAccess\Application\Service\UserUpgradeService::class, function () use ($context) {
            return new \App\Modules\IdentityAccess\Application\Service\UserUpgradeService(
                $context->get(UserRepositoryInterface::class),
                $context->has(\App\Security\AuditLoggerInterface::class) ? $context->get(\App\Security\AuditLoggerInterface::class) : null,
                $context->get(EntityStoreInterface::class)
            );
        });

        $context->singleton(\App\Domain\Repositories\UserPrivacySettingRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerUserPrivacySettingRepository(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });

        $context->singleton(\App\Domain\Repositories\PendingEmailChangeRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerPendingEmailChangeRepository(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });
    }
}
