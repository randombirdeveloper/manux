<?php

declare(strict_types=1);

namespace Manux\Extension\S3Storage;

use App\Application\Contracts\HttpClientInterface;
use App\Core\Config;
use App\Storage\FilesystemInterface;
use Framework\Contracts\Extension\ConfigContributorInterface;
use Framework\Contracts\Extension\ExtensionConfigSchemaInterface;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\HealthCheckContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RequirementContributorInterface;
use Framework\Contracts\Extension\RuntimeContext;

final class S3StorageProvider implements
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
        $filesystemDriver = strtolower((string)($_ENV['FILESYSTEM_DRIVER'] ?? getenv('FILESYSTEM_DRIVER') ?: 'local'));

        if ($filesystemDriver === 's3' && method_exists($container, 'singleton')) {
            $container->singleton(FilesystemInterface::class, function () use ($config, $container): FilesystemInterface {
                $httpClient = $container->has(HttpClientInterface::class)
                    ? $container->get(HttpClientInterface::class)
                    : new \App\Infrastructure\Http\CurlHttpClient();
                return new S3CompatibleDriver($config, $httpClient);
            });
        }
    }

    public function boot(RuntimeContext $context): void
    {
    }

    public function configurations(): array
    {
        $s3Config = $this->resolveConfig();
        $filesystems = (array)Config::get('filesystems', []);
        $disks = (array)($filesystems['disks'] ?? []);
        $disks['s3'] = $s3Config;

        return [
            'filesystems' => array_merge($filesystems, [
                'default' => 's3',
                'disks' => $disks,
            ]),
        ];
    }

    public function healthChecks(): array
    {
        return [
            'storage:s3' => function (): array {
                $config = $this->resolveConfig();
                $httpClient = new \App\Infrastructure\Http\CurlHttpClient();
                $driver = new S3CompatibleDriver($config, $httpClient);
                $isOk = $driver->checkBucketExists();
                return [
                    'status' => $isOk,
                    'driver' => 's3',
                    'bucket' => (string)($config['bucket'] ?? ''),
                ];
            },
        ];
    }

    public function checkRequirements(): array
    {
        $hasCurl = extension_loaded('curl');
        $hasOpenSsl = extension_loaded('openssl');
        $errors = [];
        if (!$hasCurl) {
            $errors[] = __('errors.http_client_initialization_failed');
        }
        if (!$hasOpenSsl) {
            $errors[] = __('errors.security_secret_missing');
        }

        return [
            'extension_loaded' => $hasCurl && $hasOpenSsl,
            'errors' => $errors,
        ];
    }

    public function getConfigSchema(): array
    {
        return [
            'endpoint' => ['type' => 'string', 'default' => 'http://127.0.0.1:9000', 'secret' => false],
            'bucket' => ['type' => 'string', 'default' => 'manux-uploads', 'secret' => false],
            'key' => ['type' => 'string', 'default' => '', 'secret' => true],
            'secret' => ['type' => 'string', 'default' => '', 'secret' => true],
            'region' => ['type' => 'string', 'default' => 'us-east-1', 'secret' => false],
            'allow_insecure' => ['type' => 'boolean', 'default' => false, 'secret' => false],
        ];
    }

    private function resolveConfig(): array
    {
        $extConfig = class_exists(Config::class) ? Config::get('extensions.s3_storage') : null;
        if (is_array($extConfig) && !empty($extConfig)) {
            return $extConfig;
        }

        return [
            'driver' => 's3',
            'endpoint' => $_ENV['S3_ENDPOINT'] ?? 'http://127.0.0.1:9000',
            'bucket' => $_ENV['S3_BUCKET'] ?? 'manux-uploads',
            'key' => $_ENV['S3_KEY'] ?? '',
            'secret' => $_ENV['S3_SECRET'] ?? '',
            'region' => $_ENV['S3_REGION'] ?? 'us-east-1',
            'allow_insecure' => filter_var($_ENV['S3_ALLOW_INSECURE'] ?? false, FILTER_VALIDATE_BOOL),
        ];
    }
}
