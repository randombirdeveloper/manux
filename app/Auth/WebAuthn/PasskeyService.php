<?php

declare(strict_types=1);

namespace App\Auth\WebAuthn;

use App\Infrastructure\Persistence\DatabasePasskeyRepository;

final class PasskeyService
{
    private DatabasePasskeyRepository $repository;

    public function __construct(?DatabasePasskeyRepository $repository = null)
    {
        $this->repository = $repository ?? (function_exists('app') && app()->has(DatabasePasskeyRepository::class) ? app(DatabasePasskeyRepository::class) : new DatabasePasskeyRepository());
    }

    public function generateRegisterOptions(
        int $userId,
        string $username,
        string $displayName = '',
        string $tenantId = 'default'
    ): array {
        $challenge = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $expiresAt = date('Y-m-d H:i:s', time() + 300);

        $this->repository->saveChallenge($tenantId, $userId, $challenge, 'register', $expiresAt);

        return [
            'challenge' => $challenge,
            'rp' => [
                'name' => 'Anime Forum',
                'id' => $_SERVER['HTTP_HOST'] ?? 'localhost',
            ],
            'user' => [
                'id' => rtrim(strtr(base64_encode((string)$userId), '+/', '-_'), '='),
                'name' => $username,
                'displayName' => $displayName ?: $username,
            ],
            'pubKeyCredParams' => [
                ['type' => 'public-key', 'alg' => -7],
                ['type' => 'public-key', 'alg' => -257],
            ],
            'authenticatorSelection' => [
                'authenticatorAttachment' => 'platform',
                'userVerification' => 'preferred',
                'residentKey' => 'preferred',
            ],
            'timeout' => 60000,
            'attestation' => 'none',
        ];
    }

    public function verifyAndSaveCredential(
        int $userId,
        string $credentialId,
        string $publicKey,
        string $challenge,
        string $deviceName = 'Security Key',
        string $tenantId = 'default'
    ): array {
        $token = $this->repository->findValidRegistrationChallenge($challenge, $userId);

        if ($token === null) {
            throw new \InvalidArgumentException('auth.passkey.invalid_challenge');
        }

        $this->repository->deleteChallenge((int)$token['id']);
        $id = $this->repository->saveCredential($tenantId, $userId, $credentialId, $publicKey, $deviceName);

        return [
            'id' => $id,
            'credential_id' => $credentialId,
            'device_name' => $deviceName,
        ];
    }

    public function generateLoginOptions(?int $userId = null, string $tenantId = 'default'): array
    {
        $challenge = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $expiresAt = date('Y-m-d H:i:s', time() + 300);

        $this->repository->saveChallenge($tenantId, $userId, $challenge, 'login', $expiresAt);

        $allowCredentials = [];
        if ($userId !== null && $userId > 0) {
            $creds = $this->repository->getUserCredentialIds($userId, $tenantId);
            foreach ($creds as $c) {
                $allowCredentials[] = [
                    'type' => 'public-key',
                    'id' => $c['credential_id'],
                ];
            }
        }

        return [
            'challenge' => $challenge,
            'timeout' => 60000,
            'rpId' => $_SERVER['HTTP_HOST'] ?? 'localhost',
            'userVerification' => 'preferred',
            'allowCredentials' => $allowCredentials,
        ];
    }

    public function verifyLoginAssertion(
        string $credentialId,
        string $challenge,
        string $tenantId = 'default'
    ): array {
        $token = $this->repository->findValidLoginChallenge($challenge);

        if ($token === null) {
            throw new \InvalidArgumentException('auth.passkey.invalid_challenge');
        }

        $this->repository->deleteChallenge((int)$token['id']);

        $credential = $this->repository->findCredential($credentialId, $tenantId);

        if ($credential === null) {
            throw new \InvalidArgumentException('auth.passkey.credential_not_found');
        }

        $this->repository->touchCredential((int)$credential['id']);

        $userId = (int)$credential['user_id'];

        return [
            'success' => true,
            'user_id' => $userId,
            'credential_id' => $credentialId,
        ];
    }

    public function getUserPasskeys(int $userId, string $tenantId = 'default'): array
    {
        return $this->repository->getUserCredentials($userId, $tenantId);
    }

    public function deletePasskey(int $userId, int $passkeyId, string $tenantId = 'default'): bool
    {
        return $this->repository->deleteCredential($passkeyId, $userId, $tenantId);
    }
}
