<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Events\EventDispatcher;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Plugins\ForumOverviewPlugin\Components\ForumOverviewComponent;
use App\Plugins\ForumOverviewPlugin\Controllers\AdminForumOverviewController;
use App\Plugins\ForumOverviewPlugin\Controllers\ForumOverviewPublicController;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence\DatabaseOverviewQueryPort;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence\DatabaseOverviewSettingsRepository;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\DefaultOverviewAvatarProvider;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewCacheSubscriber;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewDataService;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewAvatarProviderInterface;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewQueryPortInterface;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewSettingsRepositoryInterface;
use App\View\Components\ComponentRegistry;
use App\View\SlotRegistry;
use App\View\TemplateEngine;
use Framework\Contracts\ServiceBinderInterface;
use Psr\Container\ContainerInterface;

final class ForumOverviewRegistrar
{
    private static bool $attached = false;

    public static function registerServices(mixed $container): void
    {
        if (!$container instanceof ServiceBinderInterface) {
            return;
        }

        $container->singleton(OverviewSettingsRepositoryInterface::class, function () use ($container) {
            $conn = ($container instanceof ContainerInterface && $container->has(Connection::class))
                ? $container->get(Connection::class)
                : (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : null);
            return new DatabaseOverviewSettingsRepository($conn);
        });

        $container->singleton(OverviewQueryPortInterface::class, function () use ($container) {
            $conn = ($container instanceof ContainerInterface && $container->has(Connection::class))
                ? $container->get(Connection::class)
                : (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : null);
            return new DatabaseOverviewQueryPort($conn);
        });

        $container->singleton(OverviewAvatarProviderInterface::class, function () {
            return new DefaultOverviewAvatarProvider();
        });

        $container->singleton(OverviewCacheSubscriber::class, function () {
            return new OverviewCacheSubscriber();
        });

        $container->singleton(OverviewDataService::class, function () use ($container) {
            $settingsRepo = ($container instanceof ContainerInterface && $container->has(OverviewSettingsRepositoryInterface::class))
                ? $container->get(OverviewSettingsRepositoryInterface::class)
                : new DatabaseOverviewSettingsRepository();

            $queryPort = ($container instanceof ContainerInterface && $container->has(OverviewQueryPortInterface::class))
                ? $container->get(OverviewQueryPortInterface::class)
                : new DatabaseOverviewQueryPort();

            $avatarProvider = ($container instanceof ContainerInterface && $container->has(OverviewAvatarProviderInterface::class))
                ? $container->get(OverviewAvatarProviderInterface::class)
                : new DefaultOverviewAvatarProvider();

            $cacheSubscriber = ($container instanceof ContainerInterface && $container->has(OverviewCacheSubscriber::class))
                ? $container->get(OverviewCacheSubscriber::class)
                : new OverviewCacheSubscriber();

            $cache = ($container instanceof ContainerInterface && $container->has(\Psr\SimpleCache\CacheInterface::class))
                ? $container->get(\Psr\SimpleCache\CacheInterface::class)
                : null;

            $templateEngine = ($container instanceof ContainerInterface && $container->has(TemplateEngine::class))
                ? $container->get(TemplateEngine::class)
                : null;

            return new OverviewDataService(
                $settingsRepo,
                $queryPort,
                $avatarProvider,
                $cacheSubscriber,
                $cache,
                $templateEngine
            );
        });

        $container->singleton(ForumOverviewComponent::class, function () use ($container) {
            $dataService = ($container instanceof ContainerInterface && $container->has(OverviewDataService::class))
                ? $container->get(OverviewDataService::class)
                : null;
            return new ForumOverviewComponent($dataService);
        });

        $container->singleton(AdminForumOverviewController::class, function () use ($container) {
            $dataService = ($container instanceof ContainerInterface && $container->has(OverviewDataService::class))
                ? $container->get(OverviewDataService::class)
                : (function_exists('app') && app()->has(OverviewDataService::class) ? app(OverviewDataService::class) : null);

            $translator = ($container instanceof ContainerInterface && $container->has(Translator::class))
                ? $container->get(Translator::class)
                : new Translator();

            $renderer = ($container instanceof ContainerInterface && $container->has(TemplateEngine::class))
                ? $container->get(TemplateEngine::class)
                : new TemplateEngine();

            $responder = ($container instanceof ContainerInterface && $container->has(AdminResponder::class))
                ? $container->get(AdminResponder::class)
                : new AdminResponder($renderer, $translator);

            $categoryRepo = ($container instanceof ContainerInterface && $container->has(CategoryRepositoryInterface::class))
                ? $container->get(CategoryRepositoryInterface::class)
                : null;

            return new AdminForumOverviewController(
                $dataService ?? new OverviewDataService(
                    new DatabaseOverviewSettingsRepository(),
                    new DatabaseOverviewQueryPort(),
                    new DefaultOverviewAvatarProvider()
                ),
                $responder,
                $translator,
                $categoryRepo
            );
        });

        $container->singleton(ForumOverviewPublicController::class, function () use ($container) {
            $dataService = ($container instanceof ContainerInterface && $container->has(OverviewDataService::class))
                ? $container->get(OverviewDataService::class)
                : (function_exists('app') && app()->has(OverviewDataService::class) ? app(OverviewDataService::class) : null);

            return new ForumOverviewPublicController(
                $dataService ?? new OverviewDataService(
                    new DatabaseOverviewSettingsRepository(),
                    new DatabaseOverviewQueryPort(),
                    new DefaultOverviewAvatarProvider()
                )
            );
        });
    }

    public static function bootServices(mixed $container = null): void
    {
        $resolvedContainer = $container instanceof ContainerInterface
            ? $container
            : (function_exists('app') ? app() : Container::getInstance());

        self::$attached = true;

        if (class_exists(\App\Core\View\ViewRegistry::class) && class_exists(\App\Core\View\ViewSource::class)) {
            \App\Core\View\ViewRegistry::getDefaultInstance()->registerSource(
                new \App\Core\View\ViewSource(
                    'forum_overview',
                    'plugin.forum_overview',
                    __DIR__ . '/Resources/views',
                    ['forum-overview', 'forum_overview']
                )
            );
        }

        ComponentRegistry::getInstance()->register(new ForumOverviewComponent(), 'forum_overview');

        SlotRegistry::register(
            'layout.home.lead',
            ForumOverviewComponent::class,
            10,
            ['is_lead_slot' => true],
            'forum_overview'
        );

        if ($resolvedContainer instanceof ContainerInterface && $resolvedContainer->has(EventDispatcher::class)) {
            $dispatcher = $resolvedContainer->get(EventDispatcher::class);

            $events = [
                \App\Domain\Events\PostCreatedEvent::class,
                \App\Domain\Events\ThreadUpdatedEvent::class,
                \App\Domain\Events\ThreadDeletedEvent::class,
                \App\Domain\Events\UserRegisteredEvent::class,
                \App\Domain\Events\UserBannedEvent::class,
                \App\Domain\Events\VoteReceivedEvent::class,
                \App\Domain\Events\SolutionAcceptedEvent::class,
            ];

            $lazyListener = static function (object $event) use ($resolvedContainer): void {
                $subscriber = $resolvedContainer->has(OverviewCacheSubscriber::class)
                    ? $resolvedContainer->get(OverviewCacheSubscriber::class)
                    : new OverviewCacheSubscriber();
                $subscriber->handle($event);
            };

            foreach ($events as $eventClass) {
                $dispatcher->listen($eventClass, $lazyListener);
            }
        }
    }

    public static function detachServices(): void
    {
        self::$attached = false;
        SlotRegistry::unregisterOwner('forum_overview');
        ComponentRegistry::getInstance()->unregisterOwner('forum_overview');
        if (class_exists(\App\Core\View\ViewRegistry::class)) {
            \App\Core\View\ViewRegistry::getDefaultInstance()->unregisterPlugin('forum_overview');
        }
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }
}
