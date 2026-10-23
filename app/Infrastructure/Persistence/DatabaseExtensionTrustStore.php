<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\Extension\ExtensionTrustStoreInterface;
use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use App\Domain\Extension\ValueObjects\TrustVerdict;
use App\Security\ExtensionSigner;
use PDO;

final class DatabaseExtensionTrustStore implements ExtensionTrustStoreInterface
{
    private ?Connection $connection;

    public function __construct(
        Connection|PDO|null $pdoOrConnection = null,
        private readonly ?ExtensionSigner $signer = null,
        private readonly array $revokedKeys = []
    ) {
        $this->connection = $pdoOrConnection instanceof Connection
            ? $pdoOrConnection
            : ($pdoOrConnection instanceof PDO ? new Connection($pdoOrConnection) : null);
    }

    public function evaluateTrust(string $packageDir, array $manifestData, ?string $source = null): TrustVerdict
    {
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
        if ($this->connection === null) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        (new QueryBuilder($this->connection))
            ->table('extension_trust_decisions')
            ->insert([
                'extension_id' => $extensionId,
                'package_digest' => $digest,
                'decision' => 'allowed_unsigned',
                'user_id' => $userId,
                'justification' => $justification,
                'created_at' => $now,
            ]);
    }

    public function isUnsignedAllowed(string $extensionId, string $digest): bool
    {
        if ($this->connection === null) {
            return false;
        }

        $row = (new QueryBuilder($this->connection))
            ->table('extension_trust_decisions')
            ->select('id')
            ->where('extension_id', '=', $extensionId)
            ->where('package_digest', '=', $digest)
            ->where('decision', '=', 'allowed_unsigned')
            ->first();

        return $row !== null;
    }

    public function listDecisions(int $limit = 50): array
    {
        if ($this->connection === null) {
            return [];
        }

        return (new QueryBuilder($this->connection))
            ->table('extension_trust_decisions')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get();
    }
}
