<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

interface LegacyPasswordSchemeVerifierInterface
{
    public function supports(string $scheme): bool;

    public function verify(string $plainPassword, string $hash, ?string $salt = null, ?array $extra = null): bool;
}
