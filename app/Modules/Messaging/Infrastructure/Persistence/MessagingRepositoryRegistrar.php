<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Infrastructure\Persistence\EntityManagerConversationRepository;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\DigestDeliveryRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\DirectMessageRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NewsletterRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationPreferenceRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use Framework\Contracts\Extension\RegistrationContext;

final class MessagingRepositoryRegistrar
{
    public static function register(RegistrationContext $context): void
    {
        $context->singleton(ConversationMessageRepositoryInterface::class, function () use ($context) {
            return new DatabaseConversationMessageRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(NotificationPreferenceRepositoryInterface::class, function () use ($context) {
            return new DatabaseNotificationPreferenceRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(DigestDeliveryRepositoryInterface::class, function () use ($context) {
            return new DatabaseDigestDeliveryRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(ConversationRepositoryInterface::class, function () use ($context) {
            return new EntityManagerConversationRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(NotificationRepositoryInterface::class, function () use ($context) {
            return new EntityManagerNotificationRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(DirectMessageRepositoryInterface::class, function () use ($context) {
            return new DatabaseDirectMessageRepository($context->get(Connection::class));
        });

        $context->singleton(NewsletterRepositoryInterface::class, function () use ($context) {
            return new DatabaseNewsletterRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\Messaging\Application\Port\NotificationQueryPortInterface::class, function () use ($context) {
            return new DatabaseNotificationQueryPort(
                $context->get(Connection::class),
                $context->get(EntityStoreInterface::class)
            );
        });

        $context->singleton(\App\Modules\Messaging\Application\Port\NotificationCommandPortInterface::class, function () use ($context) {
            return new DatabaseNotificationCommandPort(
                $context->get(Connection::class),
                $context->get(EntityStoreInterface::class)
            );
        });
    }
}
