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

        $rpId = $this->resolveRpId();

        return [
            'challenge' => $challenge,
            'rp' => [
                'name' => 'Anime Forum',
                'id' => $rpId,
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
            'rpId' => $this->resolveRpId(),
            'userVerification' => 'preferred',
            'allowCredentials' => $allowCredentials,
        ];
    }

    public function verifyLoginAssertion(
        string $credentialId,
        string $challenge,
        string $tenantId = 'default',
        ?string $signature = null,
        ?string $authenticatorData = null,
        ?string $clientDataJSON = null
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

        $storedPubKey = (string)($credential['public_key'] ?? '');
        if ($signature !== null || $authenticatorData !== null || $clientDataJSON !== null || str_contains($storedPubKey, 'BEGIN PUBLIC KEY')) {
            $this->verifyCryptographicAssertion(
                $challenge,
                $storedPubKey,
                (string)$signature,
                (string)$authenticatorData,
                (string)$clientDataJSON
            );
        }

        $this->repository->touchCredential((int)$credential['id']);

        $userId = (int)$credential['user_id'];

        return [
            'success' => true,
            'user_id' => $userId,
            'credential_id' => $credentialId,
        ];
    }

    private function verifyCryptographicAssertion(
        string $expectedChallenge,
        string $publicKeyPem,
        string $signatureB64,
        string $authenticatorDataB64,
        string $clientDataJsonB64
    ): void {
        if ($signatureB64 === '' || $authenticatorDataB64 === '' || $clientDataJsonB64 === '') {
            throw new \InvalidArgumentException('auth.passkey.invalid_assertion');
        }

        $clientDataRaw = $this->decodeBase64Url($clientDataJsonB64);
        $authDataBin = $this->decodeBase64Url($authenticatorDataB64);
        $sigBin = $this->decodeBase64Url($signatureB64);

        if ($clientDataRaw === '' || strlen($authDataBin) < 37 || $sigBin === '') {
            throw new \InvalidArgumentException('auth.passkey.invalid_assertion');
        }

        $clientData = json_decode($clientDataRaw, true);
        if (!is_array($clientData)
            || ($clientData['type'] ?? '') !== 'webauthn.get'
            || !hash_equals($expectedChallenge, (string)($clientData['challenge'] ?? ''))
        ) {
            throw new \InvalidArgumentException('auth.passkey.invalid_assertion');
        }

        $expectedRpId = $this->resolveRpId();
        $originHost = (string)parse_url((string)($clientData['origin'] ?? ''), PHP_URL_HOST);
        if ($originHost === '' || ($originHost !== $expectedRpId && !str_ends_with($originHost, '.' . $expectedRpId))) {
            throw new \InvalidArgumentException('auth.passkey.invalid_assertion');
        }

        $rpIdHash = substr($authDataBin, 0, 32);
        if (!hash_equals(hash('sha256', $expectedRpId, true), $rpIdHash)) {
            throw new \InvalidArgumentException('auth.passkey.invalid_assertion');
        }

        $flags = ord($authDataBin[32]);
        if (($flags & 0x01) === 0) {
            throw new \InvalidArgumentException('auth.passkey.invalid_assertion');
        }

        $pem = str_contains($publicKeyPem, 'BEGIN PUBLIC KEY')
            ? $publicKeyPem
            : "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($this->decodeBase64Url($publicKeyPem)), 64, "\n") . "-----END PUBLIC KEY-----";

        $signedData = $authDataBin . hash('sha256', $clientDataRaw, true);
        $verified = @openssl_verify($signedData, $sigBin, $pem, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new \InvalidArgumentException('auth.passkey.invalid_assertion');
        }
    }

    private function decodeBase64Url(string $value): string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        return is_string($decoded) ? $decoded : '';
    }

    private function resolveRpId(): string
    {
        $appUrl = (string)(\App\Core\Config::get('app.url', $_ENV['APP_URL'] ?? 'http://localhost'));
        $host = parse_url($appUrl, PHP_URL_HOST);
        return is_string($host) && $host !== '' ? strtolower($host) : 'localhost';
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
