<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Infrastructure\Persistence\EntityManagerAuditLogRepository;
use App\Infrastructure\Persistence\EntityManagerSettingsRepository;
use App\Modules\Operations\Domain\Repository\AnnouncementRepositoryInterface;
use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface;
use App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface;
use App\Modules\Operations\Domain\Repository\FirewallRepositoryInterface;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Modules\Operations\Domain\Repository\WebhookDeliveryRepositoryInterface;
use App\Modules\Operations\Domain\Repository\WebhookRepositoryInterface;
use Framework\Contracts\Extension\RegistrationContext;

final class OperationsRepositoryRegistrar
{
    public static function register(RegistrationContext $context): void
    {
        $context->singleton(AuditLogRepositoryInterface::class, function () use ($context) {
            return new EntityManagerAuditLogRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(FailedJobRepositoryInterface::class, function () use ($context) {
            return new EntityFailedJobRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(WebhookDeliveryRepositoryInterface::class, function () use ($context) {
            return new DatabaseWebhookDeliveryRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(WebhookRepositoryInterface::class, function () use ($context) {
            return new DatabaseWebhookRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(AnnouncementRepositoryInterface::class, function () use ($context) {
            return new DatabaseAnnouncementRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(FirewallRepositoryInterface::class, function () use ($context) {
            return new DatabaseFirewallRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(SettingsRepositoryInterface::class, function () use ($context) {
            return new EntityManagerSettingsRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(OutboxRepositoryInterface::class, function () use ($context) {
            return new DatabaseOutboxRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(LocalizationPolicyRepositoryInterface::class, function () use ($context) {
            return new DatabaseLocalizationPolicyRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Application\Contracts\BackupManagerInterface::class, function () {
            return new \App\Infrastructure\Services\BackupManager();
        });
    }
}
