<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin;

use App\Core\Container;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\UserBadgeRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Database\Connection;
use App\Plugins\ReputationStorePlugin\Controllers\ReputationStoreController;
use App\Plugins\ReputationStorePlugin\Controllers\AdminReputationStoreController;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\ReputationStorePlugin\Repositories\DatabaseReputationStoreRepository;
use App\Plugins\ReputationStorePlugin\Repositories\ReputationStoreRepositoryInterface;
use App\Plugins\ReputationStorePlugin\Services\ReputationStoreService;
use App\Events\Hook;

final class ReputationStorePlugin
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
        (new ReputationStorePluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
        (new ReputationStorePluginServiceProvider())->boot($container);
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
