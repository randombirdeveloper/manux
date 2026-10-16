<?php

declare(strict_types=1);

namespace App\Plugins\PollPlugin;

use App\Core\Container;
use App\Http\Controllers\Admin\AdminPollController;
use App\Http\Controllers\Api\V1\PollApiController;
use App\Http\Router;
use App\View\Form\ThemeInputRenderer;
use App\View\Theme\ThemeHookEngine;

class PollPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.poll.name');
    }

    public function getSlug(): string
    {
        return 'poll';
    }

    public function getVersion(): string
    {
        return '1.1.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.poll.author');
    }

    public function getDescription(): string
    {
        return __('plugins.poll.description');
    }

    public function register(Container $container): void
    {
        (new PollPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new PollPluginServiceProvider())->boot($container);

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

        $router->get('/admin/polls', [AdminPollController::class, 'index']);
        $router->get('/admin/polls/add', [AdminPollController::class, 'add']);
        $router->post('/admin/polls', [AdminPollController::class, 'store']);
        $router->get('/admin/polls/edit/{id}', [AdminPollController::class, 'edit']);
        $router->post('/admin/polls/update/{id}', [AdminPollController::class, 'update']);
        $router->post('/admin/polls/delete/{id}', [AdminPollController::class, 'destroy']);
        $router->post('/api/v1/polls/{id}/vote', [PollApiController::class, 'vote']);
        $router->get('/api/v1/polls/{id}/results', [PollApiController::class, 'results']);
        $router->get('/api/v1/polls/{id}', [PollApiController::class, 'show']);
        $router->get('/api/v1/threads/{threadId}/poll', [PollApiController::class, 'showForThread']);
        $router->post('/api/v1/threads/{threadId}/poll', [PollApiController::class, 'createForThread']);
        $router->patch('/api/v1/threads/{threadId}/poll', [PollApiController::class, 'updateForThread']);
        $router->post('/api/v1/threads/{threadId}/poll/close', [PollApiController::class, 'closeForThread']);
        $router->post('/api/v1/threads/{threadId}/poll/reopen', [PollApiController::class, 'reopenForThread']);
        $router->delete('/api/v1/threads/{threadId}/poll', [PollApiController::class, 'deleteForThread']);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function detach(): void
    {
        self::$attached = false;
        \App\View\SlotRegistry::unregisterOwner('poll');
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
