<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Domain\Enums\SecretKey;

interface SecretProviderInterface
{
    public function getSecret(SecretKey|string $key, ?string $default = null): ?string;

    public function hasSecret(SecretKey|string $key): bool;

    public function getMaskedSummary(): array;
}
