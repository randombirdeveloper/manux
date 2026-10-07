<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\Extension\ExtensionTrustStoreInterface;
use App\Domain\Extension\ValueObjects\TrustVerdict;
use App\Security\ExtensionSigner;
use PDO;

final class DatabaseExtensionTrustStore implements ExtensionTrustStoreInterface
{
    public function __construct(
        private readonly ?PDO $pdo = null,
        private readonly ?ExtensionSigner $signer = null,
        private readonly array $revokedKeys = []
    ) {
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
        if ($this->pdo === null) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            INSERT INTO extension_trust_decisions (extension_id, package_digest, decision, user_id, justification, created_at)
            VALUES (:ext_id, :digest, "allowed_unsigned", :user_id, :just, :created_at)
        ');
        $stmt->execute([
            'ext_id' => $extensionId,
            'digest' => $digest,
            'user_id' => $userId,
            'just' => $justification,
            'created_at' => $now,
        ]);
    }

    public function isUnsignedAllowed(string $extensionId, string $digest): bool
    {
        if ($this->pdo === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('
            SELECT id FROM extension_trust_decisions
            WHERE extension_id = :ext_id AND package_digest = :digest AND decision = "allowed_unsigned"
            LIMIT 1
        ');
        $stmt->execute(['ext_id' => $extensionId, 'digest' => $digest]);
        return $stmt->fetch() !== false;
    }

    public function listDecisions(int $limit = 50): array
    {
        if ($this->pdo === null) {
            return [];
        }

        $stmt = $this->pdo->prepare('
            SELECT * FROM extension_trust_decisions
            ORDER BY id DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
