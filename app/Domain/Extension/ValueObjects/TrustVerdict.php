<?php

declare(strict_types=1);

namespace App\Domain\Extension\ValueObjects;

final readonly class TrustVerdict
{
    public const MARKETPLACE_VERIFIED = 'marketplace_verified';
    public const TRUSTED_PUBLISHER = 'trusted_publisher';
    public const UNSIGNED = 'unsigned';
    public const UNKNOWN_KEY = 'unknown_key';
    public const REVOKED_KEY = 'revoked_key';
    public const INVALID_SIGNATURE = 'invalid_signature';
    public const TAMPERED = 'tampered';

    public function __construct(
        public string $status,
        public string $keyId,
        public ?string $digest,
        public bool $isInstallable,
        public bool $requiresOverride,
        public string $messageKey
    ) {
    }

    public static function verified(string $keyId, string $digest): self
    {
        return new self(
            status: self::MARKETPLACE_VERIFIED,
            keyId: $keyId,
            digest: $digest,
            isInstallable: true,
            requiresOverride: false,
            messageKey: 'admin.extensions.trust_verified'
        );
    }

    public static function unsigned(string $digest): self
    {
        return new self(
            status: self::UNSIGNED,
            keyId: 'none',
            digest: $digest,
            isInstallable: true,
            requiresOverride: true,
            messageKey: 'admin.extensions.trust_unsigned'
        );
    }

    public static function tampered(string $keyId, string $digest): self
    {
        return new self(
            status: self::TAMPERED,
            keyId: $keyId,
            digest: $digest,
            isInstallable: false,
            requiresOverride: false,
            messageKey: 'admin.extensions.trust_tampered'
        );
    }

    public static function revokedKey(string $keyId): self
    {
        return new self(
            status: self::REVOKED_KEY,
            keyId: $keyId,
            digest: null,
            isInstallable: false,
            requiresOverride: false,
            messageKey: 'admin.extensions.trust_revoked_key'
        );
    }

    public static function invalidSignature(string $keyId): self
    {
        return new self(
            status: self::INVALID_SIGNATURE,
            keyId: $keyId,
            digest: null,
            isInstallable: false,
            requiresOverride: false,
            messageKey: 'admin.extensions.trust_invalid_signature'
        );
    }

    public static function unknownKey(string $keyId): self
    {
        return new self(
            status: self::UNKNOWN_KEY,
            keyId: $keyId,
            digest: null,
            isInstallable: false,
            requiresOverride: false,
            messageKey: 'admin.extensions.trust_unknown_key'
        );
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'key_id' => $this->keyId,
            'digest' => $this->digest,
            'is_installable' => $this->isInstallable,
            'requires_override' => $this->requiresOverride,
            'message_key' => $this->messageKey,
        ];
    }
}
