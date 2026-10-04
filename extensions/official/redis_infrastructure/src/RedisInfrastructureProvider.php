<?php

declare(strict_types=1);

namespace Manux\Extension\RedisInfrastructure;

use App\Core\Config;
use App\Metrics\MetricsCollector;
use App\Queue\JobSerializerInterface;
use App\Queue\QueueInterface;
use App\Realtime\PresenceTracker;
use Framework\Contracts\Extension\ConfigContributorInterface;
use Framework\Contracts\Extension\ExtensionConfigSchemaInterface;
use Framework\Contracts\Extension\ExtensionLifecycleInterface;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\HealthCheckContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RequirementContributorInterface;
use Framework\Contracts\Extension\RuntimeContext;
use Psr\SimpleCache\CacheInterface;

final class RedisInfrastructureProvider implements
    ExtensionProviderInterface,
    ConfigContributorInterface,
    HealthCheckContributorInterface,
    RequirementContributorInterface,
    ExtensionConfigSchemaInterface,
    ExtensionLifecycleInterface
{
    public function register(RegistrationContext $context): void
    {
        $container = $context->getContainer();
        $config = $this->resolveConfig();

        $connector = new RedisConnector();
        $host = (string)($config['host'] ?? '127.0.0.1');
        $port = (int)($config['port'] ?? 6379);
        $redis = $connector->connect($config, $host, $port);

        if ($redis !== null) {
            if (class_exists(PresenceTracker::class)) {
                PresenceTracker::setRedis($redis);
            }
            if (class_exists(MetricsCollector::class)) {
                MetricsCollector::setStore(new RedisTelemetryStore($redis, (string)($config['prefix'] ?? 'telemetry:')));
            }
        }

        $cacheDriver = strtolower((string)($_ENV['CACHE_DRIVER'] ?? getenv('CACHE_DRIVER') ?: 'file'));
        $queueDriver = strtolower((string)($_ENV['QUEUE_DRIVER'] ?? getenv('QUEUE_DRIVER') ?: 'sync'));
        $lockDriver = strtolower((string)($_ENV['LOCK_DRIVER'] ?? getenv('LOCK_DRIVER') ?: 'file'));
        $telemetryDriver = strtolower((string)($_ENV['TELEMETRY_DRIVER'] ?? getenv('TELEMETRY_DRIVER') ?: 'memory'));

        if ($telemetryDriver === 'redis' && $redis !== null) {
            if (class_exists(MetricsCollector::class)) {
                MetricsCollector::setStore(new RedisTelemetryStore($redis, (string)($config['prefix'] ?? 'manux:') . 'telemetry:'));
            }
        }

        if (method_exists($container, 'singleton')) {
            if ($cacheDriver === 'redis') {
                $container->singleton(CacheInterface::class, fn () => new RedisCacheDriver($config));
            }
            if ($queueDriver === 'redis') {
                $container->singleton(QueueInterface::class, function () use ($config, $container) {
                    $serializer = $container->has(JobSerializerInterface::class)
                        ? $container->get(JobSerializerInterface::class)
                        : null;
                    return new RedisQueueDriver($config, $serializer);
                });
            }
            $container->singleton(RedisLockProvider::class, fn () => new RedisLockProvider($redis, null, (string)($config['prefix'] ?? 'manux:') . 'lock:'));
            $container->singleton(Redlock::class, fn () => new Redlock($redis));
        }
    }

    public function boot(RuntimeContext $context): void
    {
    }

    public function configurations(): array
    {
        return [
            'redis' => $this->resolveConfig(),
        ];
    }

    public function healthChecks(): array
    {
        return [
            'cache:redis' => function (): array {
                $config = $this->resolveConfig();
                $driver = new RedisCacheDriver($config);
                $isOk = $driver->ping();
                return [
                    'status' => $isOk,
                    'driver' => 'redis',
                ];
            },
            'queue:redis' => function (): array {
                $config = $this->resolveConfig();
                $driver = new RedisQueueDriver($config);
                $isOk = $driver->isHealthy();
                return [
                    'status' => $isOk,
                    'driver' => 'redis',
                ];
            },
        ];
    }

    public function checkRequirements(): array
    {
        $hasExt = extension_loaded('redis');
        return [
            'extension_loaded' => $hasExt,
            'errors' => $hasExt ? [] : ['ext-redis extension is required for Redis Infrastructure.'],
        ];
    }

    public function getConfigSchema(): array
    {
        return [
            'host' => ['type' => 'string', 'default' => '127.0.0.1', 'secret' => false],
            'port' => ['type' => 'integer', 'default' => 6379, 'secret' => false],
            'password' => ['type' => 'string', 'default' => '', 'secret' => true],
            'database' => ['type' => 'integer', 'default' => 0, 'secret' => false],
            'prefix' => ['type' => 'string', 'default' => 'manux:', 'secret' => false],
        ];
    }

    public function onInstall(RuntimeContext $context): void
    {
    }

    public function onUpgrade(RuntimeContext $context, string $fromVersion): void
    {
    }

    public function onEnable(RuntimeContext $context): void
    {
    }

    public function onDisable(RuntimeContext $context): void
    {
        if (class_exists(PresenceTracker::class)) {
            PresenceTracker::setRedis(null);
        }
    }

    public function onUninstall(RuntimeContext $context, bool $purgeData = false): void
    {
    }

    private function resolveConfig(): array
    {
        $extConfig = class_exists(Config::class) ? Config::get('extensions.redis_infrastructure') : null;
        if (is_array($extConfig) && !empty($extConfig)) {
            return $extConfig;
        }

        return [
            'host' => $_ENV['REDIS_HOST'] ?? '127.0.0.1',
            'port' => (int)($_ENV['REDIS_PORT'] ?? 6379),
            'password' => $_ENV['REDIS_PASSWORD'] ?? null,
            'database' => (int)($_ENV['REDIS_DB'] ?? 0),
            'prefix' => $_ENV['REDIS_PREFIX'] ?? 'manux:',
            'timeout' => 1.5,
        ];
    }
}
