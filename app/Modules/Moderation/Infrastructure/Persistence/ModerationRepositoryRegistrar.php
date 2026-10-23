<?php

declare(strict_types=1);

namespace App\Modules\Moderation\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Infrastructure\Persistence\EntityReportRepository;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseUserBlockRepository;
use App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\UserBlockRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface;
use Framework\Contracts\Extension\RegistrationContext;

final class ModerationRepositoryRegistrar
{
    public static function register(RegistrationContext $context): void
    {
        $context->singleton(ReportRepositoryInterface::class, function () use ($context) {
            return new EntityReportRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(WarningRepositoryInterface::class, function () use ($context) {
            return new DatabaseWarningRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(UserBlockRepositoryInterface::class, function () use ($context) {
            return new DatabaseUserBlockRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(WarningReasonRepositoryInterface::class, function () use ($context) {
            return new DatabaseWarningReasonRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\Moderation\Application\Service\InlineModerationService::class, function () use ($context) {
            return new \App\Modules\Moderation\Application\Service\InlineModerationService(
                $context->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class),
                $context->get(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class),
                $context->has(\App\Security\AuditLoggerInterface::class) ? $context->get(\App\Security\AuditLoggerInterface::class) : null,
                $context->has(\App\Modules\Forum\Domain\Repository\ThreadRedirectRepositoryInterface::class) ? $context->get(\App\Modules\Forum\Domain\Repository\ThreadRedirectRepositoryInterface::class) : null
            );
        });

        $context->singleton(\App\Modules\Moderation\Application\Service\SpamCleanerService::class, function () use ($context) {
            return new \App\Modules\Moderation\Application\Service\SpamCleanerService(
                $context->has(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class) ? $context->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class) : null,
                $context->has(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class) ? $context->get(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class) : null,
                $context->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class) ? $context->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class) : null,
                $context->has(\App\Security\AuditLoggerInterface::class) ? $context->get(\App\Security\AuditLoggerInterface::class) : null,
                $context->get(EntityStoreInterface::class)
            );
        });

        $context->singleton(\App\Modules\Moderation\Application\Service\GraduatedWarningActionService::class, function () use ($context) {
            return new \App\Modules\Moderation\Application\Service\GraduatedWarningActionService(
                $context->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class) ? $context->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class) : null,
                $context->has(\App\Security\AuditLoggerInterface::class) ? $context->get(\App\Security\AuditLoggerInterface::class) : null,
                $context->get(EntityStoreInterface::class)
            );
        });

        $context->singleton(\App\Modules\Moderation\Application\Service\ApprovalQueueService::class, function () use ($context) {
            return new \App\Modules\Moderation\Application\Service\ApprovalQueueService(
                $context->has(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class) ? $context->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class) : null,
                $context->has(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class) ? $context->get(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class) : null,
                $context->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class) ? $context->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class) : null,
                $context->has(\App\Security\AuditLoggerInterface::class) ? $context->get(\App\Security\AuditLoggerInterface::class) : null
            );
        });
    }
}
