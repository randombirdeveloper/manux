<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin;

use Framework\Contracts\Extension\MigrationContributorInterface;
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

final class AiAssistantPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface, MenuContributorInterface
{
    public function menuItems(): iterable
    {
        return [
            new AdminNavItem(
                key: 'ai_assistant',
                routeName: 'admin.ai_assistant',
                labelKey: 'plugins.ai_assistant.settings_title',
                iconClass: 'fa-wand-magic-sparkles',
                group: AdminNavGroup::SYSTEM,
                order: 26,
                permission: SystemCapability::SETTINGS_VIEW->value,
                extensionNamespace: 'ai_assistant',
                parentKey: 'system_tools_group',
            ),
        ];
    }
    public function migrations(): array
    {
        return [
            \App\Plugins\AiAssistantPlugin\Migrations\CreateAiSummariesTable::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('ai_assistant', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $resolveSettings = static function () use ($context): \App\Settings\SettingsSchemaManager {
            return $context->has(\App\Settings\SettingsSchemaManager::class)
                ? $context->get(\App\Settings\SettingsSchemaManager::class)
                : ($context->has(\App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class)
                    ? new \App\Settings\SettingsSchemaManager($context->get(\App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class))
                    : new \App\Settings\SettingsSchemaManager());
        };

        $resolveProviderConfig = static function () use ($resolveSettings): array {
            $config = (array)\App\Core\Config::get('ai', []);
            $settings = $resolveSettings();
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
            return [$providerName, $providerConfig];
        };

        $context->singleton(\App\Plugins\AiAssistantPlugin\Services\AiProviderInterface::class, function () use ($context, $resolveProviderConfig) {
            [$providerName, $providerConfig] = $resolveProviderConfig();
            $normalizedProvider = strtolower(trim($providerName));
            if ($normalizedProvider === 'local' || $normalizedProvider === 'heuristic') {
                return new \App\Plugins\AiAssistantPlugin\Services\LocalHeuristicAiProvider($providerConfig);
            }
            $http = $context->get(\App\Application\Contracts\HttpClientInterface::class);
            if ($normalizedProvider === 'openai' && trim((string)($providerConfig['api_key'] ?? '')) === '') {
                return new \App\Plugins\AiAssistantPlugin\Services\LocalHeuristicAiProvider($providerConfig);
            }
            if ($normalizedProvider === 'claude' && trim((string)($providerConfig['api_key'] ?? '')) === '') {
                return new \App\Plugins\AiAssistantPlugin\Services\LocalHeuristicAiProvider($providerConfig);
            }
            return match ($normalizedProvider) {
                'openai' => new \App\Plugins\AiAssistantPlugin\Services\OpenAiProvider($http, $providerConfig),
                'claude' => new \App\Plugins\AiAssistantPlugin\Services\ClaudeProvider($http, $providerConfig),
                default => new \App\Plugins\AiAssistantPlugin\Services\OllamaProvider($http, $providerConfig),
            };
        });
        $context->singleton(\App\Plugins\AiAssistantPlugin\Repositories\AiSummaryRepositoryInterface::class, function () use ($context) {
            return new \App\Plugins\AiAssistantPlugin\Repositories\DatabaseAiSummaryRepository(
                $context->has(\App\Application\Contracts\EntityStoreInterface::class)
                    ? $context->get(\App\Application\Contracts\EntityStoreInterface::class)
                    : null
            );
        });
        $context->singleton(\App\Plugins\AiAssistantPlugin\Commands\SummarizeThreadHandler::class, function () use ($context, $resolveProviderConfig) {
            [$providerName, $providerConfig] = $resolveProviderConfig();
            $threads = $context->has(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class)
                ? $context->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class)
                : null;
            $posts = $context->has(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class)
                ? $context->get(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class)
                : null;
            return new \App\Plugins\AiAssistantPlugin\Commands\SummarizeThreadHandler(
                new \App\Cqrs\Queries\GetThreadDetailHandler($threads, $posts),
                $context->get(\App\Plugins\AiAssistantPlugin\Services\AiProviderInterface::class),
                $context->get(\App\Plugins\AiAssistantPlugin\Repositories\AiSummaryRepositoryInterface::class),
                array_merge($providerConfig, ['provider' => $providerName])
            );
        });
        if ($context->has(\App\Cqrs\CommandBus::class)) {
            $context->get(\App\Cqrs\CommandBus::class)->register(
                \App\Plugins\AiAssistantPlugin\Commands\SummarizeThreadCommand::class,
                \App\Plugins\AiAssistantPlugin\Commands\SummarizeThreadHandler::class
            );
        }
        $context->singleton(\App\Plugins\AiAssistantPlugin\Controllers\AiAssistantController::class, function () use ($context) {
            return new \App\Plugins\AiAssistantPlugin\Controllers\AiAssistantController($context->get(\App\Cqrs\CommandBus::class));
        });
        $context->singleton(\App\Plugins\AiAssistantPlugin\Controllers\AdminAiSettingsController::class, fn () => new \App\Plugins\AiAssistantPlugin\Controllers\AdminAiSettingsController(
            $resolveSettings(),
            $context->get(\App\Http\Responders\AdminResponder::class),
            $context->get(\App\I18n\Translator::class)
        ));
        \App\Events\Hook::addAction('thread.created', function (object $event) use ($context, $resolveSettings): void {
            if (!$event instanceof \App\Modules\Forum\Domain\Event\ThreadCreated) {
                return;
            }
            $config = (array)\App\Core\Config::get('ai', []);
            if (!(bool)$resolveSettings()->getSetting('ai_auto_tag_enabled', $config['auto_tag_enabled'] ?? false)) {
                return;
            }
            if (!$context->has(\App\Modules\Forum\Domain\Repository\TagRepositoryInterface::class) || !$context->has(\App\Logging\Logger::class)) {
                return;
            }
            $subscriber = new \App\Plugins\AiAssistantPlugin\Subscribers\AutoTagSubscriber(
                $context->get(\App\Modules\Forum\Domain\Repository\TagRepositoryInterface::class),
                $context->get(\App\Modules\Forum\Domain\Repository\ThreadTagRepositoryInterface::class),
                $context->get(\App\Plugins\AiAssistantPlugin\Services\AiProviderInterface::class),
                $context->get(\App\Logging\Logger::class)
            );
            $subscriber->onThreadCreated($event);
        });
    }

    public function boot(RuntimeContext $context): void
    {
        AiAssistantPlugin::setAttached(true);
        foreach ($this->menuItems() as $item) {
            AdminNavigationRegistry::getDefaultInstance()->register($item);
        }
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('AiAssistantPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'ai_assistant'));

        $apiFile = \App\Core\Path::plugin('AiAssistantPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'ai_assistant'));

        return $definitions;
    }

    public function translations(): array
    {
        return \App\Core\I18n\TranslationSourceRegistry::discoverDirectorySources(
            'ai_assistant',
            \App\Core\Path::plugin('AiAssistantPlugin', 'Resources/lang')
        );
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = \App\Core\Path::plugin('AiAssistantPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('ai_assistant', 'plugin.ai_assistant', $viewDir, [
  0 => 'admin/ai-assistant/settings',
])];
        }

        return [];
    }
}
