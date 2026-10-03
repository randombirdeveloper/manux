<?php

declare(strict_types=1);

namespace App\Plugins\PollPlugin;

use App\Core\Container;
use App\Http\Controllers\Admin\AdminPollController;
use App\Http\Controllers\Api\V1\PollApiController;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\View\Form\ThemeInputRenderer;
use App\View\Theme\ThemeHookEngine;

class PollPlugin implements PluginInterface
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
        $container->singleton(AdminPollController::class, function (Container $c) {
            $polls = $c->has(\App\Modules\Forum\Domain\Repository\PollRepositoryInterface::class)
                ? $c->get(\App\Modules\Forum\Domain\Repository\PollRepositoryInterface::class)
                : null;
            $options = $c->has(\App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface::class)
                ? $c->get(\App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface::class)
                : null;
            $translator = $c->get(\App\I18n\Translator::class);
            $responder = $c->get(\App\Http\Responders\AdminResponder::class);

            return new AdminPollController(
                new \App\Application\Admin\Polls\PollCommandService($polls, $options),
                new \App\Application\Admin\Polls\PollQueryService($polls, $options),
                $responder,
                $translator
            );
        });
        $container->singleton(PollApiController::class, function () {
            return new PollApiController();
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        \App\View\SlotRegistry::register('thread.composer.after_content', \App\Plugins\PollPlugin\Components\ThreadPollComposerComponent::class, 10, [], 'poll');
        \App\View\SlotRegistry::register('thread.detail.header_actions', \App\Plugins\PollPlugin\Components\ThreadPollHeaderActionComponent::class, 10, [], 'poll');
        \App\View\SlotRegistry::register('thread.detail.before_posts', \App\Plugins\PollPlugin\Components\ThreadPollCardComponent::class, 10, [], 'poll');
        \App\View\SlotRegistry::register('thread.detail.modals', \App\Plugins\PollPlugin\Components\ThreadPollModalComponent::class, 10, [], 'poll');

        ThemeHookEngine::getInstance()->addHook('thread_form_poll', function (): string {
            if (!self::$attached) {
                return '';
            }

            $pollTitle = __('plugins.poll.create_poll');
            $questionLabel = __('plugins.poll.question');
            $optionsLabel = __('plugins.poll.options_placeholder');

            $qInput = ThemeInputRenderer::text('poll_question', '', ['placeholder' => $questionLabel]);
            $qGroup = ThemeInputRenderer::group($questionLabel, $qInput);

            $optInput = ThemeInputRenderer::textarea('poll_options', '', 3, ['placeholder' => $optionsLabel]);
            $optGroup = ThemeInputRenderer::group(__('plugins.poll.options'), $optInput, __('plugins.poll.options_help'));

            $multiCheck = ThemeInputRenderer::checkbox('poll_allow_multiple', false, ['label' => __('plugins.poll.allow_multiple')]);

            $content = $qGroup . $optGroup . '<div class="mt-2">' . $multiCheck . '</div>';

            return ThemeInputRenderer::card($pollTitle, 'fa-solid fa-square-poll-vertical', $content);
        });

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
