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
use App\Settings\SettingsSchemaManager;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

final class AiAssistantPlugin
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
        (new AiAssistantPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        (new AiAssistantPluginServiceProvider())->boot($container);
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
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
