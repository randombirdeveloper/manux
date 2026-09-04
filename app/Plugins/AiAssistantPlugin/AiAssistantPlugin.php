<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin;

use App\Application\Contracts\HttpClientInterface;
use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\Queries\GetThreadDetailHandler;
use App\Events\Hook;
use App\Logging\Logger;
use App\Plugins\AiAssistantPlugin\Commands\SummarizeThreadCommand;
use App\Plugins\AiAssistantPlugin\Commands\SummarizeThreadHandler;
use App\Plugins\AiAssistantPlugin\Controllers\AiAssistantController;
use App\Plugins\AiAssistantPlugin\Controllers\AdminAiSettingsController;
use App\Plugins\AiAssistantPlugin\Migrations\CreateAiSummariesTable;
use App\Plugins\AiAssistantPlugin\Repositories\AiSummaryRepositoryInterface;
use App\Plugins\AiAssistantPlugin\Repositories\DatabaseAiSummaryRepository;
use App\Plugins\AiAssistantPlugin\Services\AiProviderInterface;
use App\Plugins\AiAssistantPlugin\Services\ClaudeProvider;
use App\Plugins\AiAssistantPlugin\Services\OllamaProvider;
use App\Plugins\AiAssistantPlugin\Services\OpenAiProvider;
use App\Plugins\AiAssistantPlugin\Subscribers\AutoTagSubscriber;
use App\Plugins\PluginInterface;
use App\Settings\SettingsSchemaManager;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

final class AiAssistantPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.ai_assistant.name');
    }

    public function getSlug(): string
    {
        return 'ai_assistant';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.ai_assistant.author');
    }

    public function getDescription(): string
    {
        return __('plugins.ai_assistant.description');
    }

    public function register(Container $container): void
    {
        $config = require dirname(__DIR__, 3) . '/config/ai.php';
        $settings = $container->has(SettingsSchemaManager::class)
            ? $container->get(SettingsSchemaManager::class)
            : ($container->has(\App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class)
                ? new SettingsSchemaManager($container->get(\App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class))
                : new SettingsSchemaManager());
        $providerName = (string)$settings->getSetting('ai_provider', $config['provider'] ?? 'ollama');
        $providerConfig = is_array($config['providers'][$providerName] ?? null) ? $config['providers'][$providerName] : [];
        $configuredModel = (string)$settings->getSetting('ai_model', '');
        $configuredEndpoint = (string)$settings->getSetting('ai_endpoint', '');
        $configuredKey = (string)$settings->getSetting('ai_api_key', '');
        if ($configuredModel !== '') {
            $providerConfig['model'] = $configuredModel;
        }
        if ($configuredEndpoint !== '') {
            $providerConfig['endpoint'] = $configuredEndpoint;
        }
        if ($configuredKey !== '') {
            $providerConfig['api_key'] = $configuredKey;
        }
        $container->singleton(AiProviderInterface::class, function () use ($container, $providerName, $providerConfig) {
            $http = $container->get(HttpClientInterface::class);
            return match ($providerName) {
                'openai' => new OpenAiProvider($http, $providerConfig),
                'claude' => new ClaudeProvider($http, $providerConfig),
                default => new OllamaProvider($http, $providerConfig),
            };
        });
        $container->singleton(AiSummaryRepositoryInterface::class, function () use ($container) {
            return new DatabaseAiSummaryRepository(
                $container->has(\App\Application\Contracts\EntityStoreInterface::class)
                    ? $container->get(\App\Application\Contracts\EntityStoreInterface::class)
                    : null
            );
        });

        $container->singleton(SummarizeThreadHandler::class, function () use ($container, $providerName, $providerConfig) {
            $threads = $container->has(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class)
                ? $container->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class)
                : null;
            $posts = $container->has(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class)
                ? $container->get(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class)
                : null;

            return new SummarizeThreadHandler(
                new GetThreadDetailHandler($threads, $posts),
                $container->get(AiProviderInterface::class),
                $container->get(AiSummaryRepositoryInterface::class),
                array_merge($providerConfig, ['provider' => $providerName])
            );
        });

        if ($container->has(CommandBus::class)) {
            $container->get(CommandBus::class)->register(SummarizeThreadCommand::class, SummarizeThreadHandler::class);
        }

        $container->singleton(AiAssistantController::class, function () use ($container) {
            return new AiAssistantController($container->get(CommandBus::class));
        });

        $container->singleton(AdminAiSettingsController::class, fn() => new AdminAiSettingsController(
            $settings,
            $container->get(AdminResponder::class),
            $container->get(Translator::class)
        ));

        if ((bool)$settings->getSetting('ai_auto_tag_enabled', $config['auto_tag_enabled'] ?? false)) {
            Hook::addAction('thread.created', function (object $event) use ($container): void {
                if (!$container->has(\App\Modules\Forum\Domain\Repository\TagRepositoryInterface::class) || !$container->has(Logger::class)) {
                    return;
                }
                if (!$event instanceof \App\Modules\Forum\Domain\Event\ThreadCreated) {
                    return;
                }
                $subscriber = new AutoTagSubscriber(
                    $container->get(\App\Modules\Forum\Domain\Repository\TagRepositoryInterface::class),
                    $container->get(\App\Modules\Forum\Domain\Repository\ThreadTagRepositoryInterface::class),
                    $container->get(AiProviderInterface::class),
                    $container->get(Logger::class)
                );
                $subscriber->onThreadCreated($event);
            });
        }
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
        return [CreateAiSummariesTable::class];
    }
}
