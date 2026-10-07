<?php

declare(strict_types=1);

namespace App\Application\Contracts\Extension;

use App\Domain\Extension\ValueObjects\TrustVerdict;

interface ExtensionTrustStoreInterface
{
    public function evaluateTrust(string $packageDir, array $manifestData, ?string $source = null): TrustVerdict;

    public function recordUnsignedOverride(string $extensionId, string $digest, int $userId, string $justification): void;

    public function isUnsignedAllowed(string $extensionId, string $digest): bool;
}
