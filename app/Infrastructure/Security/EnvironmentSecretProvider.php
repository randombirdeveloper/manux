<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Contracts\SecretProviderInterface;
use App\Domain\Enums\SecretKey;

final class EnvironmentSecretProvider implements SecretProviderInterface
{
    private static ?self $instance = null;

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getSecret(SecretKey|string $key, ?string $default = null): ?string
    {
        $keyName = $key instanceof SecretKey ? $key->value : $key;

        if (isset($_ENV[$keyName]) && is_string($_ENV[$keyName]) && $_ENV[$keyName] !== '') {
            return $_ENV[$keyName];
        }

        $envVal = getenv($keyName);
        if (is_string($envVal) && $envVal !== '') {
            return $envVal;
        }

        return $default;
    }

    public function hasSecret(SecretKey|string $key): bool
    {
        $val = $this->getSecret($key);
        return $val !== null && $val !== '';
    }

    public function getMaskedSummary(): array
    {
        $summary = [];

        foreach (SecretKey::cases() as $case) {
            $has = $this->hasSecret($case);
            $summary[$case->value] = [
                'is_configured' => $has,
                'provider' => 'environment',
            ];
        }

        return $summary;
    }
}
