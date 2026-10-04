<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Application\Contracts\EnvReaderInterface;
use App\Core\EnvReader;
use RuntimeException;

final class EnvironmentGuard
{
    private EnvReaderInterface $env;

    public function __construct(?EnvReaderInterface $env = null)
    {
        $this->env = $env ?? new EnvReader();
    }

    public function validate(): void
    {
        $envMode = $this->env->string('APP_ENV', 'local');
        if ($envMode !== 'production') {
            return;
        }

        $this->validateProductionSecrets();
        $this->validateCorsPolicy();
    }

    public function validateProductionSecrets(): void
    {
        $requiredKeys = [
            'APP_KEY',
            'JWT_SECRET',
            'DB_PASSWORD',
        ];

        foreach ($requiredKeys as $key) {
            $val = $this->env->string($key, '');
            if ($val === '') {
                throw new RuntimeException("Production environment requires a non-empty '{$key}'.");
            }
        }

        $mercureEnabled = $this->env->bool('MERCURE_ENABLED', false);
        if ($mercureEnabled) {
            $mercureSecret = $this->env->string('MERCURE_JWT_SECRET', '');
            if ($mercureSecret === '') {
                throw new RuntimeException("Production environment requires 'MERCURE_JWT_SECRET' when Mercure is enabled.");
            }
        }

        $fsDriver = $this->env->string('FILESYSTEM_DRIVER', 'local');
        if ($fsDriver === 's3') {
            $s3Key = $this->env->string('AWS_ACCESS_KEY_ID', '');
            $s3Secret = $this->env->string('AWS_SECRET_ACCESS_KEY', '');
            if ($s3Key === '' || $s3Secret === '') {
                throw new RuntimeException("Production environment requires S3 credentials when FILESYSTEM_DRIVER is 's3'.");
            }
        }
    }

    public function validateCorsPolicy(): void
    {
        $corsOrigins = trim($this->env->string('CORS_ALLOWED_ORIGINS', ''));
        if ($corsOrigins === '' || $corsOrigins === '*' || str_contains($corsOrigins, '*')) {
            throw new RuntimeException("Production environment does not allow wildcard or empty 'CORS_ALLOWED_ORIGINS'. Please specify explicit origins.");
        }
    }
}
