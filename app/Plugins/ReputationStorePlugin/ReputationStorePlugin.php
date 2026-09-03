<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin;

use App\Core\Container;
use App\Plugins\PluginInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Plugins\ReputationStorePlugin\Controllers\ReputationStoreController;
use App\Plugins\ReputationStorePlugin\Repositories\DatabaseReputationStoreRepository;
use App\Plugins\ReputationStorePlugin\Repositories\ReputationStoreRepositoryInterface;
use App\Plugins\ReputationStorePlugin\Services\ReputationStoreService;
use App\Events\Hook;

final class ReputationStorePlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.reputation_store.name');
    }

    public function getSlug(): string
    {
        return 'reputation_store';
    }

    public function getVersion(): string
    {
        return '2.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.reputation_store.author');
    }

    public function getDescription(): string
    {
        return __('plugins.reputation_store.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(ReputationStoreRepositoryInterface::class, function () use ($container) {
            return new DatabaseReputationStoreRepository($container->get(Connection::class));
        });
        $container->singleton(ReputationStoreService::class, function () use ($container) {
            return new ReputationStoreService(
                $container->get(ReputationStoreRepositoryInterface::class),
                $container->get(EntityStoreInterface::class)
            );
        });
        $container->singleton(ReputationStoreController::class, function () use ($container) {
            return new ReputationStoreController($container->get(ReputationStoreService::class));
        });
        Hook::addAction('thread.created', function (object $event) use ($container): void {
            $userId = (int)($event->user_id ?? 0);
            if ($userId > 0 && $container->has(EntityStoreInterface::class)) {
                $container->get(ReputationStoreService::class)->record($userId, 'thread_created');
            }
        });
        Hook::addAction('post.created', function (object $post) use ($container): void {
            $userId = (int)($post->user_id ?? 0);
            if ($userId > 0 && $container->has(EntityStoreInterface::class)) {
                $container->get(ReputationStoreService::class)->record($userId, 'post_created');
            }
        });
        Hook::addAction('vote.cast', function (object $vote) use ($container): void {
            $userId = (int)($vote->user_id ?? 0);
            if ($userId > 0 && $container->has(EntityStoreInterface::class)) {
                $container->get(ReputationStoreService::class)->record($userId, 'vote_cast');
            }
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [];
    }
}
