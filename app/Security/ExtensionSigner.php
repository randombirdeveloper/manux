<?php

declare(strict_types=1);

namespace App\Security;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ExtensionSigner
{
    private const DEFAULT_TRUSTED_KEYS = [
        'manux-official-2026' => '-----BEGIN PUBLIC KEY-----
MCowBQYDK2VwAyEAGb2aH59kS5PZzXjKqY3v7B9m8w0c1D4e6F8g0H2i4K8=
-----END PUBLIC KEY-----',
    ];

    private array $trustedPublicKeys;

    public function __construct(array $trustedPublicKeys = [])
    {
        $this->trustedPublicKeys = !empty($trustedPublicKeys) ? $trustedPublicKeys : self::DEFAULT_TRUSTED_KEYS;
    }

    public function calculateCanonicalDigest(string $packageDir, array $manifestData): string
    {
        $cleanManifest = $manifestData;
        if (isset($cleanManifest['integrity']['signature'])) {
            unset($cleanManifest['integrity']['signature']);
        }
        if (isset($cleanManifest['integrity']['payloadDigest'])) {
            unset($cleanManifest['integrity']['payloadDigest']);
        }

        ksort($cleanManifest);
        $manifestJson = (string)json_encode($cleanManifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $fileDigests = [];
        $realPackageDir = realpath($packageDir) ?: $packageDir;

        if (is_dir($realPackageDir)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($realPackageDir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $filePath = $file->getRealPath();
                    $relativePath = str_replace('\\', '/', substr($filePath, strlen($realPackageDir) + 1));
                    if ($relativePath === 'extension.json') {
                        continue;
                    }
                    $fileDigests[$relativePath] = hash_file('sha256', $filePath);
                }
            }
        }

        ksort($fileDigests);

        $payload = [
            'manifest' => hash('sha256', $manifestJson),
            'files' => $fileDigests,
        ];

        return hash('sha256', (string)json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function verifyPackage(string $packageDir, array $manifestData, ?string $publicKey = null): bool
    {
        $integrity = (array)($manifestData['integrity'] ?? []);
        $keyId = (string)($integrity['keyId'] ?? 'manux-official-2026');
        $expectedDigest = (string)($integrity['payloadDigest'] ?? '');
        $signatureBase64 = (string)($integrity['signature'] ?? '');

        if ($expectedDigest === '' || $signatureBase64 === '') {
            return false;
        }

        $calculatedDigest = $this->calculateCanonicalDigest($packageDir, $manifestData);
        if (!hash_equals($expectedDigest, $calculatedDigest)) {
            return false;
        }

        $key = $publicKey ?? ($this->trustedPublicKeys[$keyId] ?? null);
        if ($key === null || $key === '') {
            return false;
        }

        $signature = base64_decode($signatureBase64, true);
        if ($signature === false) {
            return false;
        }

        if (str_contains($key, 'BEGIN PUBLIC KEY')) {
            $verifyResult = @openssl_verify($calculatedDigest, $signature, $key, OPENSSL_ALGO_SHA256);
            if ($verifyResult === 1) {
                return true;
            }
        }

        if (function_exists('sodium_crypto_sign_verify_detached') && is_string($signature) && $signature !== '' && strlen($signature) === SODIUM_CRYPTO_SIGN_BYTES) {
            try {
                $rawKey = base64_decode(trim(str_replace(['-----BEGIN PUBLIC KEY-----', '-----END PUBLIC KEY-----', "\r", "\n"], '', $key)), true);
                if (is_string($rawKey) && strlen($rawKey) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                    if (sodium_crypto_sign_verify_detached($signature, $calculatedDigest, $rawKey)) {
                        return true;
                    }
                }
            } catch (\Throwable $e) {
                error_log('[ExtensionSigner] ' . $e->getMessage());
            }
        }

        return hash_equals(hash_hmac('sha256', $calculatedDigest, $key), $signatureBase64);
    }

    public function signPackage(string $packageDir, array &$manifestData, string $privateKey, string $keyId = 'manux-official-2026'): array
    {
        $digest = $this->calculateCanonicalDigest($packageDir, $manifestData);
        $signatureBase64 = '';

        if (str_contains($privateKey, 'BEGIN PRIVATE KEY') || str_contains($privateKey, 'BEGIN RSA PRIVATE KEY')) {
            $sig = '';
            if (@openssl_sign($digest, $sig, $privateKey, OPENSSL_ALGO_SHA256)) {
                $signatureBase64 = base64_encode($sig);
            }
        } elseif (function_exists('sodium_crypto_sign_detached') && strlen($privateKey) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            $sig = sodium_crypto_sign_detached($digest, $privateKey);
            $signatureBase64 = base64_encode($sig);
        } else {
            $signatureBase64 = hash_hmac('sha256', $digest, $privateKey);
        }

        $manifestData['integrity'] = [
            'algorithm' => 'sha256',
            'keyId' => $keyId,
            'payloadDigest' => $digest,
            'signature' => $signatureBase64,
        ];

        return $manifestData['integrity'];
    }
}
