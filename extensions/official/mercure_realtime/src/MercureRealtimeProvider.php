<?php

declare(strict_types=1);

namespace Manux\Extension\MercureRealtime;

use App\Application\Contracts\BroadcastPublisherInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Core\Config;
use Framework\Contracts\Extension\ConfigContributorInterface;
use Framework\Contracts\Extension\ExtensionConfigSchemaInterface;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\HealthCheckContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RequirementContributorInterface;
use Framework\Contracts\Extension\RuntimeContext;

final class MercureRealtimeProvider implements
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
        $broadcastDriver = strtolower((string)($_ENV['BROADCAST_DRIVER'] ?? getenv('BROADCAST_DRIVER') ?: 'none'));

        if ($broadcastDriver === 'mercure' && method_exists($container, 'singleton')) {
            $container->singleton(BroadcastPublisherInterface::class, function () use ($config, $container): BroadcastPublisherInterface {
                $httpClient = $container->has(HttpClientInterface::class)
                    ? $container->get(HttpClientInterface::class)
                    : new \App\Infrastructure\Http\CurlHttpClient();
                return new MercureDriver($config, $httpClient);
            });

            $container->singleton(MercureTopicRegistry::class, function (): MercureTopicRegistry {
                $baseUrl = (string)Config::get('app.url', 'http://127.0.0.1:8000');
                return new MercureTopicRegistry($baseUrl);
            });
        }
    }

    public function boot(RuntimeContext $context): void
    {
    }

    public function configurations(): array
    {
        return [
            'broadcasting' => array_merge(
                (array)Config::get('broadcasting', []),
                ['default' => 'mercure', 'mercure' => $this->resolveConfig()]
            ),
        ];
    }

    public function healthChecks(): array
    {
        return [
            'realtime:mercure' => function (): array {
                $config = $this->resolveConfig();
                $url = (string)($config['url'] ?? '');
                $enabled = ($config['enabled'] ?? false) === true;
                return [
                    'status' => $enabled && $url !== '',
                    'driver' => 'mercure',
                    'endpoint' => $url,
                ];
            },
        ];
    }

    public function checkRequirements(): array
    {
        $hasCurl = extension_loaded('curl');
        return [
            'extension_loaded' => $hasCurl,
            'errors' => $hasCurl ? [] : [__('errors.http_client_initialization_failed')],
        ];
    }

    public function getConfigSchema(): array
    {
        return [
            'enabled' => ['type' => 'boolean', 'default' => true, 'secret' => false],
            'url' => ['type' => 'string', 'default' => 'http://127.0.0.1:3000/.well-known/mercure', 'secret' => false],
            'public_url' => ['type' => 'string', 'default' => 'http://127.0.0.1:3000/.well-known/mercure', 'secret' => false],
            'secret' => ['type' => 'string', 'default' => '', 'secret' => true],
            'allow_insecure' => ['type' => 'boolean', 'default' => false, 'secret' => false],
        ];
    }

    private function resolveConfig(): array
    {
        $extConfig = class_exists(Config::class) ? Config::get('extensions.mercure_realtime') : null;
        if (is_array($extConfig) && !empty($extConfig)) {
            return $extConfig;
        }

        return [
            'enabled' => filter_var($_ENV['MERCURE_ENABLED'] ?? false, FILTER_VALIDATE_BOOL),
            'url' => $_ENV['MERCURE_URL'] ?? 'http://127.0.0.1:3000/.well-known/mercure',
            'public_url' => $_ENV['MERCURE_PUBLIC_URL'] ?? 'http://127.0.0.1:3000/.well-known/mercure',
            'secret' => $_ENV['MERCURE_JWT_SECRET'] ?? '',
            'allow_insecure' => filter_var($_ENV['MERCURE_ALLOW_INSECURE'] ?? false, FILTER_VALIDATE_BOOL),
        ];
    }
}
