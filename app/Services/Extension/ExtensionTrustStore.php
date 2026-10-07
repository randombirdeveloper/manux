<?php

declare(strict_types=1);

namespace App\Services\Extension;

use App\Application\Contracts\Extension\ExtensionTrustStoreInterface;
use App\Domain\Extension\ValueObjects\TrustVerdict;
use App\Security\ExtensionSigner;

final class ExtensionTrustStore implements ExtensionTrustStoreInterface
{
    private readonly ?ExtensionTrustStoreInterface $persistence;

    public function __construct(
        \PDO|ExtensionTrustStoreInterface|null $persistence = null,
        private readonly ?ExtensionSigner $signer = null,
        private readonly array $revokedKeys = []
    ) {
        $this->persistence = $persistence instanceof \PDO
            ? new \App\Infrastructure\Persistence\DatabaseExtensionTrustStore($persistence, $signer, $revokedKeys)
            : $persistence;
    }

    public function evaluateTrust(string $packageDir, array $manifestData, ?string $source = null): TrustVerdict
    {
        if ($this->persistence !== null) {
            return $this->persistence->evaluateTrust($packageDir, $manifestData, $source);
        }

        $signer = $this->signer ?? new ExtensionSigner([], $this->revokedKeys);
        $calculatedDigest = $signer->calculateCanonicalDigest($packageDir, $manifestData);

        $integrity = (array)($manifestData['integrity'] ?? []);
        $keyId = (string)($integrity['keyId'] ?? '');
        $expectedDigest = (string)($integrity['payloadDigest'] ?? '');
        $signature = (string)($integrity['signature'] ?? '');

        if ($keyId === '' && $expectedDigest === '' && $signature === '') {
            return TrustVerdict::unsigned($calculatedDigest);
        }

        if (in_array($keyId, $this->revokedKeys, true)) {
            return TrustVerdict::revokedKey($keyId);
        }

        if ($expectedDigest !== '' && !hash_equals($expectedDigest, $calculatedDigest)) {
            return TrustVerdict::tampered($keyId, $calculatedDigest);
        }

        if ($signer->verifyPackage($packageDir, $manifestData)) {
            return TrustVerdict::verified($keyId, $calculatedDigest);
        }

        if ($signature !== '' && $expectedDigest !== '') {
            return TrustVerdict::invalidSignature($keyId);
        }

        return TrustVerdict::unknownKey($keyId);
    }

    public function recordUnsignedOverride(string $extensionId, string $digest, int $userId, string $justification): void
    {
        if ($this->persistence !== null) {
            $this->persistence->recordUnsignedOverride($extensionId, $digest, $userId, $justification);
        }
    }

    public function isUnsignedAllowed(string $extensionId, string $digest): bool
    {
        if ($this->persistence !== null) {
            return $this->persistence->isUnsignedAllowed($extensionId, $digest);
        }

        return false;
    }
}
