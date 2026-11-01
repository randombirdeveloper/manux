<?php

declare(strict_types=1);

namespace App\Plugins\PollPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use App\Domain\Enums\AdminNavGroup;
use App\Navigation\AdminNavItem;
use App\Navigation\AdminNavigationRegistry;
use App\Domain\Enums\SystemCapability;
use Framework\Contracts\Extension\MenuContributorInterface;

final class PollPluginServiceProvider implements FeatureProviderInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'polls',
                routeName: 'admin.polls',
                labelKey: 'admin.modules.polls.title',
                iconClass: 'fa-square-poll-vertical',
                group: AdminNavGroup::CONTENT,
                order: 10,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'poll',
                parentKey: 'content_tools',
            ),
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('poll', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Http\Controllers\Admin\AdminPollController::class, function () use ($context) {
            $polls = $context->has(\App\Modules\Forum\Domain\Repository\PollRepositoryInterface::class)
                ? $context->get(\App\Modules\Forum\Domain\Repository\PollRepositoryInterface::class)
                : null;
            $options = $context->has(\App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface::class)
                ? $context->get(\App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface::class)
                : null;
            $translator = $context->get(\App\I18n\Translator::class);
            $responder = $context->get(\App\Http\Responders\AdminResponder::class);

            return new \App\Http\Controllers\Admin\AdminPollController(
                new \App\Application\Admin\Polls\PollCommandService($polls, $options),
                new \App\Application\Admin\Polls\PollQueryService($polls, $options),
                $responder,
                $translator
            );
        });
        $context->singleton(\App\Http\Controllers\Api\V1\PollApiController::class, function () {
            return new \App\Http\Controllers\Api\V1\PollApiController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        PollPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }

        \App\View\SlotRegistry::register('thread.composer.after_content', \App\Plugins\PollPlugin\Components\ThreadPollComposerComponent::class, 10, [], 'poll');
        \App\View\SlotRegistry::register('thread.detail.header_actions', \App\Plugins\PollPlugin\Components\ThreadPollHeaderActionComponent::class, 10, [], 'poll');
        \App\View\SlotRegistry::register('thread.detail.before_posts', \App\Plugins\PollPlugin\Components\ThreadPollCardComponent::class, 10, [], 'poll');
        \App\View\SlotRegistry::register('thread.detail.modals', \App\Plugins\PollPlugin\Components\ThreadPollModalComponent::class, 10, [], 'poll');

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('thread_form_poll', function (): string {
            if (!PollPlugin::isAttached()) {
                return '';
            }

            $pollTitle = __('plugins.poll.create_poll');
            $questionLabel = __('plugins.poll.question');
            $optionsLabel = __('plugins.poll.options_placeholder');

            $qInput = \App\View\Form\ThemeInputRenderer::text('poll_question', '', ['placeholder' => $questionLabel]);
            $qGroup = \App\View\Form\ThemeInputRenderer::group($questionLabel, $qInput);

            $optInput = \App\View\Form\ThemeInputRenderer::textarea('poll_options', '', 3, ['placeholder' => $optionsLabel]);
            $optGroup = \App\View\Form\ThemeInputRenderer::group(__('plugins.poll.options'), $optInput, __('plugins.poll.options_help'));

            $multiCheck = \App\View\Form\ThemeInputRenderer::checkbox('poll_allow_multiple', false, ['label' => __('plugins.poll.allow_multiple')]);
            $multiGroup = \App\View\Form\ThemeInputRenderer::group('', $multiCheck);

            $content = $qGroup . $optGroup . $multiGroup;

            return \App\View\Form\ThemeInputRenderer::card($pollTitle, 'fa-solid fa-square-poll-vertical', $content);
        }, 10, 'poll');
    }

    public function detach(RuntimeContext $context): void
    {
        PollPlugin::setAttached(false);
        \App\View\SlotRegistry::unregisterOwner('poll');
        \App\View\Theme\ThemeHookEngine::getInstance()->removeByOwner('poll');
        AdminNavigationRegistry::getDefaultInstance()->removeByExtension('poll');
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('PollPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'poll'));

        $apiFile = \App\Core\Path::plugin('PollPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'poll'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'poll',
            \App\Core\Path::plugin('PollPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('PollPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('poll', 'plugin.poll', $viewDir, [
  0 => 'admin/polls/index',
  1 => 'admin/polls/add',
  2 => 'admin/polls/edit',
])];
        }

        return [];
    }
}
