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
    }
}
