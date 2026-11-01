<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Infrastructure\Persistence\EntityManagerBadgeRepository;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\PurchaseRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\QuestProgressRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\QuestRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\ShopRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\StreakRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\UserBadgeRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\UserBlockRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Shared\Domain\Clock\ClockInterface;
use Framework\Contracts\Extension\RegistrationContext;

final class EngagementRepositoryRegistrar
{
    public static function register(RegistrationContext $context): void
    {
        $context->singleton(PostReactionRepositoryInterface::class, function () use ($context) {
            return new DatabasePostReactionRepository(
                $context->get(Connection::class),
                $context->get(ClockInterface::class)
            );
        });

        $context->singleton(StreakRepositoryInterface::class, function () use ($context) {
            return new DatabaseStreakRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(ShopRepositoryInterface::class, function () use ($context) {
            return new DatabaseShopRepository($context->get(Connection::class));
        });

        $context->singleton(PurchaseRepositoryInterface::class, function () use ($context) {
            return new DatabasePurchaseRepository($context->get(Connection::class));
        });

        $context->singleton(QuestRepositoryInterface::class, function () use ($context) {
            return new DatabaseQuestRepository($context->get(Connection::class));
        });

        $context->singleton(UserBadgeRepositoryInterface::class, function () use ($context) {
            return new DatabaseUserBadgeRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(QuestProgressRepositoryInterface::class, function () use ($context) {
            return new DatabaseQuestProgressRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(VoteRepositoryInterface::class, function () use ($context) {
            return new DatabaseVoteRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(BadgeRepositoryInterface::class, function () use ($context) {
            return new EntityManagerBadgeRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(UserBlockRepositoryInterface::class, function () use ($context) {
            return new DatabaseUserBlockRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\Engagement\Application\Port\LeaderboardQueryPortInterface::class, function () use ($context) {
            return new DatabaseLeaderboardQueryPort($context->get(Connection::class));
        });

        $context->singleton(\App\Modules\Engagement\Application\Port\ContinueHubQueryPortInterface::class, function () use ($context) {
            $em = $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null;
            return new DatabaseContinueHubQueryPort($em);
        });

        $context->singleton(\App\Modules\Engagement\Application\Service\ContinueHubQueryService::class, function () use ($context) {
            return new \App\Modules\Engagement\Application\Service\ContinueHubQueryService(
                $context->get(\App\Modules\Engagement\Application\Port\ContinueHubQueryPortInterface::class)
            );
        });

        $context->singleton(\App\Modules\Engagement\Application\Port\ClubPersistencePortInterface::class, function () use ($context) {
            $em = $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null;
            return new DatabaseClubPersistencePort($em);
        });

        $context->singleton(\App\Modules\Engagement\Application\Service\ClubService::class, function () use ($context) {
            return new \App\Modules\Engagement\Application\Service\ClubService(
                $context->get(\App\Modules\Engagement\Application\Port\ClubPersistencePortInterface::class)
            );
        });

        $context->singleton(\App\Domain\Repositories\UserFollowRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerUserFollowRepository(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });

        $context->singleton(\App\Domain\Repositories\UserFriendshipRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerUserFriendshipRepository(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });

        $context->singleton(\App\Domain\Repositories\ProfileVisitorRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerProfileVisitorRepository(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });
    }
}
