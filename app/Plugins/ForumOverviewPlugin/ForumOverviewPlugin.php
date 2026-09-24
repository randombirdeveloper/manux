<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Events\EventDispatcher;
use App\Http\Router;
use App\Plugins\ConfigurablePluginInterface;
use App\Plugins\ForumOverviewPlugin\Components\ForumOverviewComponent;
use App\Plugins\ForumOverviewPlugin\Controllers\AdminForumOverviewController;
use App\Plugins\ForumOverviewPlugin\Controllers\ForumOverviewPublicController;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence\DatabaseOverviewQueryPort;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence\DatabaseOverviewSettingsRepository;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\DefaultOverviewAvatarProvider;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewCacheSubscriber;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewDataService;
use App\Plugins\ForumOverviewPlugin\Migrations\CreateForumOverviewSettingsTable;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewAvatarProviderInterface;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewQueryPortInterface;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewSettingsRepositoryInterface;
use App\Plugins\PluginInterface;
use App\View\Components\ComponentRegistry;
use App\View\SlotRegistry;

class ForumOverviewPlugin implements PluginInterface, ConfigurablePluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.forum_overview.name');
    }

    public function getSlug(): string
    {
        return 'forum_overview';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.forum_overview.author');
    }

    public function getDescription(): string
    {
        return __('plugins.forum_overview.description');
    }

    public function getSettingsRouteName(): string
    {
        return 'admin.plugins.forum_overview';
    }

    public function register(Container $container): void
    {
        $container->singleton(OverviewSettingsRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new DatabaseOverviewSettingsRepository($conn);
        });

        $container->singleton(OverviewQueryPortInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new DatabaseOverviewQueryPort($conn);
        });

        $container->singleton(OverviewAvatarProviderInterface::class, function () {
            return new DefaultOverviewAvatarProvider();
        });

        $container->singleton(OverviewCacheSubscriber::class, function () {
            return new OverviewCacheSubscriber();
        });

        $container->singleton(OverviewDataService::class, function () use ($container) {
            return new OverviewDataService(
                $container->get(OverviewSettingsRepositoryInterface::class),
                $container->get(OverviewQueryPortInterface::class),
                $container->get(OverviewAvatarProviderInterface::class),
                $container->get(OverviewCacheSubscriber::class)
            );
        });

        $container->singleton(ForumOverviewComponent::class, function () use ($container) {
            return new ForumOverviewComponent($container->get(OverviewDataService::class));
        });

        $container->singleton(AdminForumOverviewController::class, function () use ($container) {
            $translator = $container->has(\App\I18n\Translator::class)
                ? $container->get(\App\I18n\Translator::class)
                : new \App\I18n\Translator();
            $renderer = $container->has(\App\View\TemplateEngine::class)
                ? $container->get(\App\View\TemplateEngine::class)
                : new \App\View\TemplateEngine();
            $responder = $container->has(\App\Http\Responders\AdminResponder::class)
                ? $container->get(\App\Http\Responders\AdminResponder::class)
                : new \App\Http\Responders\AdminResponder($renderer, $translator);
            return new AdminForumOverviewController(
                $container->get(OverviewDataService::class),
                $responder,
                $translator
            );
        });

        $container->singleton(ForumOverviewPublicController::class, function () use ($container) {
            return new ForumOverviewPublicController($container->get(OverviewDataService::class));
        });
    }

    public function attach(?Container $container = null): void
    {
        $this->boot($container ?? (function_exists('app') ? app() : Container::getInstance()));
    }

    public function boot(Container $container): void
    {
        if (self::$attached) {
            if ($container->has(Router::class)) {
                $this->registerRoutes($container->get(Router::class));
            }
            return;
        }

        self::$attached = true;

        if (class_exists(\App\Core\View\ViewRegistry::class) && class_exists(\App\Core\View\ViewSource::class)) {
            \App\Core\View\ViewRegistry::getDefaultInstance()->registerSource(
                new \App\Core\View\ViewSource('forum_overview', 'plugin.forum_overview', __DIR__ . '/Resources/views', ['forum-overview', 'forum_overview'])
            );
        }

        $component = $container->has(ForumOverviewComponent::class)
            ? $container->get(ForumOverviewComponent::class)
            : new ForumOverviewComponent();

        ComponentRegistry::getInstance()->register($component, 'forum_overview');

        SlotRegistry::register(
            'layout.home.lead',
            ForumOverviewComponent::class,
            10,
            ['is_lead_slot' => true],
            'forum_overview'
        );

        if ($container->has(EventDispatcher::class)) {
            $dispatcher = $container->get(EventDispatcher::class);
            $subscriber = $container->has(OverviewCacheSubscriber::class)
                ? $container->get(OverviewCacheSubscriber::class)
                : new OverviewCacheSubscriber();

            $events = [
                \App\Domain\Events\PostCreatedEvent::class,
                \App\Domain\Events\ThreadUpdatedEvent::class,
                \App\Domain\Events\ThreadDeletedEvent::class,
                \App\Domain\Events\UserRegisteredEvent::class,
                \App\Domain\Events\UserBannedEvent::class,
                \App\Domain\Events\VoteReceivedEvent::class,
                \App\Domain\Events\SolutionAcceptedEvent::class,
            ];

            foreach ($events as $eventClass) {
                if (class_exists($eventClass)) {
                    $dispatcher->listen($eventClass, [$subscriber, 'handle']);
                }
            }
        }

        if ($container->has(Router::class)) {
            $router = $container->get(Router::class);
            $this->registerRoutes($router);
        }
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $router->get('/admin/plugins/forum-overview', [AdminForumOverviewController::class, 'index']);
        $router->post('/admin/plugins/forum-overview', [AdminForumOverviewController::class, 'update']);
        $router->delete('/admin/plugins/forum-overview/settings', [AdminForumOverviewController::class, 'reset']);
        $router->get('/overview/fragment', [ForumOverviewPublicController::class, 'fragment']);
    }

    public function detach(): void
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

    public function getMigrations(): array
    {
        return [
            CreateForumOverviewSettingsTable::class,
        ];
    }
}
