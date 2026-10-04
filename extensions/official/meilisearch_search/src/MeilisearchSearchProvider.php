<?php

declare(strict_types=1);

namespace Manux\Extension\MeilisearchSearch;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Contracts\SearchEngineInterface;
use App\Core\Config;
use App\Logging\Logger;
use Framework\Contracts\Extension\ConfigContributorInterface;
use Framework\Contracts\Extension\ExtensionConfigSchemaInterface;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\HealthCheckContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RequirementContributorInterface;
use Framework\Contracts\Extension\RuntimeContext;

final class MeilisearchSearchProvider implements
    ExtensionProviderInterface,
    ConfigContributorInterface,
    HealthCheckContributorInterface,
    RequirementContributorInterface,
    ExtensionConfigSchemaInterface
{
    public function register(RegistrationContext $context): void
    {
        $container = $context->getContainer();
        $config = $this->resolveConfig();
        $searchDriver = strtolower((string)($_ENV['SEARCH_DRIVER'] ?? getenv('SEARCH_DRIVER') ?: 'sql'));

        if ($searchDriver === 'meilisearch' && method_exists($container, 'singleton')) {
            $container->singleton(SearchEngineInterface::class, function () use ($config, $container) {
                $httpClient = $container->has(HttpClientInterface::class)
                    ? $container->get(HttpClientInterface::class)
                    : null;
                $logger = $container->has(Logger::class)
                    ? $container->get(Logger::class)
                    : null;
                return new MeilisearchDriver($config, $httpClient, $logger);
            });
        }
    }

    public function boot(RuntimeContext $context): void
    {
    }

    public function configurations(): array
    {
        return [
            'meilisearch' => $this->resolveConfig(),
        ];
    }

    public function healthChecks(): array
    {
        return [
            'search:meilisearch' => function (): array {
                $config = $this->resolveConfig();
                $httpClient = new \App\Infrastructure\Http\CurlHttpClient();
                $driver = new MeilisearchDriver($config, $httpClient);
                $isOk = $driver->isHealthy();
                return [
                    'status' => $isOk,
                    'driver' => 'meilisearch',
                ];
            },
        ];
    }

    public function checkRequirements(): array
    {
        $hasCurl = extension_loaded('curl');
        return [
            'extension_loaded' => $hasCurl,
            'errors' => $hasCurl ? [] : ['ext-curl extension is required for Meilisearch Search.'],
        ];
    }

    public function getConfigSchema(): array
    {
        return [
            'host' => ['type' => 'string', 'default' => 'http://127.0.0.1:7700', 'secret' => false],
            'key' => ['type' => 'string', 'default' => '', 'secret' => true],
            'timeout' => ['type' => 'float', 'default' => 2.0, 'secret' => false],
            'fallback_to_sql' => ['type' => 'boolean', 'default' => true, 'secret' => false],
        ];
    }

    private function resolveConfig(): array
    {
        $extConfig = class_exists(Config::class) ? Config::get('extensions.meilisearch_search') : null;
        if (is_array($extConfig) && !empty($extConfig)) {
            return $extConfig;
        }

        return [
            'host' => $_ENV['MEILISEARCH_HOST'] ?? 'http://127.0.0.1:7700',
            'key' => $_ENV['MEILISEARCH_KEY'] ?? '',
            'timeout' => 2.0,
            'fallback_to_sql' => filter_var($_ENV['SEARCH_FALLBACK_TO_SQL'] ?? true, FILTER_VALIDATE_BOOL),
        ];
    }
}
