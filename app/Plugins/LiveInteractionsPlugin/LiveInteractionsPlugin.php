<?php

declare(strict_types=1);

namespace App\Plugins\LiveInteractionsPlugin;

use App\Core\Container;
use App\Plugins\LiveInteractionsPlugin\Controllers\LiveInteractionsController;
use App\Realtime\BroadcastManager;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Domain\Entities\Post;
use App\Events\Hook;

final class LiveInteractionsPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.live_interactions.name');
    }

    public function getSlug(): string
    {
        return 'live_interactions';
    }

    public function getVersion(): string
    {
        return '2.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.live_interactions.author');
    }

    public function getDescription(): string
    {
        return __('plugins.live_interactions.description');
    }

    public function register(Container $container): void
    {
        (new LiveInteractionsPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
        (new LiveInteractionsPluginServiceProvider())->boot($container);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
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
