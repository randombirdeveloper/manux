<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;

final class DatabasePasskeyRepository
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function saveChallenge(string $tenantId, ?int $userId, string $challenge, string $type, string $expiresAt): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('passkey_challenge_tokens')
            ->insert([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'challenge' => $challenge,
                'type' => $type,
                'expires_at' => $expiresAt,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
    }

    public function findValidRegistrationChallenge(string $challenge, int $userId): ?array
    {
        $result = (new QueryBuilder($this->connection))
            ->table('passkey_challenge_tokens')
            ->select(['id'])
            ->where('challenge', '=', $challenge)
            ->where('user_id', '=', $userId)
            ->where('type', '=', 'register')
            ->where('expires_at', '>', date('Y-m-d H:i:s'))
            ->first();

        return is_array($result) ? $result : null;
    }

    public function findValidLoginChallenge(string $challenge): ?array
    {
        $result = (new QueryBuilder($this->connection))
            ->table('passkey_challenge_tokens')
            ->select(['id', 'user_id'])
            ->where('challenge', '=', $challenge)
            ->where('type', '=', 'login')
            ->where('expires_at', '>', date('Y-m-d H:i:s'))
            ->first();

        return is_array($result) ? $result : null;
    }

    public function deleteChallenge(int $id): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('passkey_challenge_tokens')
            ->where('id', '=', $id)
            ->delete() >= 0;
    }

    public function saveCredential(string $tenantId, int $userId, string $credentialId, string $publicKey, string $deviceName): int
    {
        $now = date('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))
            ->table('user_passkey_credentials')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'credential_id' => $credentialId,
                'public_key' => $publicKey,
                'counter' => 0,
                'device_name' => $deviceName,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        return (int)$id;
    }

    public function findCredential(string $credentialId, string $tenantId): ?array
    {
        $result = (new QueryBuilder($this->connection))
            ->table('user_passkey_credentials')
            ->select(['id', 'user_id', 'public_key', 'counter'])
            ->where('credential_id', '=', $credentialId)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        return is_array($result) ? $result : null;
    }

    public function touchCredential(int $id): bool
    {
        $now = date('Y-m-d H:i:s');
        return (new QueryBuilder($this->connection))
            ->table('user_passkey_credentials')
            ->where('id', '=', $id)
            ->update([
                'counter' => new Expression('counter + 1'),
                'last_used_at' => $now,
                'updated_at' => $now,
            ]) > 0;
    }

    public function getUserCredentials(int $userId, string $tenantId): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('user_passkey_credentials')
            ->select(['id', 'credential_id', 'device_name', 'last_used_at', 'created_at'])
            ->where('user_id', '=', $userId)
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('created_at', 'desc')
            ->get();

        return is_array($rows) ? $rows : [];
    }

    public function getUserCredentialIds(int $userId, string $tenantId): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('user_passkey_credentials')
            ->select(['credential_id'])
            ->where('user_id', '=', $userId)
            ->where('tenant_id', '=', $tenantId)
            ->get();

        return is_array($rows) ? $rows : [];
    }

    public function deleteCredential(int $id, int $userId, string $tenantId): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('user_passkey_credentials')
            ->where('id', '=', $id)
            ->where('user_id', '=', $userId)
            ->where('tenant_id', '=', $tenantId)
            ->delete() > 0;
    }
}
