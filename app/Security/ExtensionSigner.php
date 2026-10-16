<?php

declare(strict_types=1);

namespace App\Security;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use InvalidArgumentException;

final class ExtensionSigner
{
    private const DEFAULT_TRUSTED_KEYS = [
        'manux-official-2026' => '-----BEGIN PUBLIC KEY-----
MCowBQYDK2VwAyEAGb2aH59kS5PZzXjKqY3v7B9m8w0c1D4e6F8g0H2i4K8=
-----END PUBLIC KEY-----',
        'manux-example-2026' => '-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAuOZ+qBbS9WOWLpRoFvDq
o5KY+0gSaQ5FxuxunDu/M38xU8M/fzEr4JRNokR1ImZrU0hsoZ/hb7AQhtvQEaaT
5gh+d6tUBvFjD7bLrz1WvSlLz4C7aQSjJeGu3BG0kt9ikliJ37cI6BrnyPK258+R
BZ50CD3HLE35xEaf95wTmsUlQuNDwP0UMJRIQ3ioeuSOizb/yWGvBVVcYqgZjmJJ
HoZSYdDxFU8JPfHABzbNVMwo3Dopwmz1GH3IbDHR7eVCABUN6j7Y87BvO2sLeTPj
KzakBaug5BnJd7c7v99KfN0UdOhPcvf3nVnhNro1ke41YeHSMpoMJ14C3iGvvaUu
vwIDAQAB
-----END PUBLIC KEY-----',
    ];

    private array $trustedPublicKeys;
    private array $revokedKeyIds;

    public function __construct(array $trustedPublicKeys = [], array $revokedKeyIds = [])
    {
        $this->trustedPublicKeys = !empty($trustedPublicKeys) ? $trustedPublicKeys : self::DEFAULT_TRUSTED_KEYS;
        $this->revokedKeyIds = $revokedKeyIds;
    }

    public function calculateCanonicalDigest(string $packageDir, array $manifestData): string
    {
        $cleanManifest = $manifestData;
        if (isset($cleanManifest['integrity'])) {
            unset($cleanManifest['integrity']);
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

        if (in_array($keyId, $this->revokedKeyIds, true)) {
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

        if (function_exists('sodium_crypto_sign_verify_detached') && strlen($signature) === SODIUM_CRYPTO_SIGN_BYTES) {
            $rawKey = $this->extractRawSodiumKey($key);
            if ($rawKey !== null && strlen($rawKey) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                if (sodium_crypto_sign_verify_detached($signature, $calculatedDigest, $rawKey)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function signPackage(string $packageDir, array &$manifestData, string $privateKey, string $keyId = 'manux-official-2026'): array
    {
        $digest = $this->calculateCanonicalDigest($packageDir, $manifestData);
        $signatureBase64 = '';
        $algorithm = '';

        if (str_contains($privateKey, 'BEGIN PRIVATE KEY') || str_contains($privateKey, 'BEGIN RSA PRIVATE KEY')) {
            $sig = '';
            if (@openssl_sign($digest, $sig, $privateKey, OPENSSL_ALGO_SHA256)) {
                $signatureBase64 = base64_encode($sig);
                $algorithm = 'sha256-rsa';
            }
        } elseif (function_exists('sodium_crypto_sign_detached')) {
            $rawKey = $this->extractRawSodiumKey($privateKey);
            if ($rawKey !== null && strlen($rawKey) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
                $sig = sodium_crypto_sign_detached($digest, $rawKey);
                $signatureBase64 = base64_encode($sig);
                $algorithm = 'ed25519';
            }
        }

        if ($signatureBase64 === '') {
            throw new InvalidArgumentException('Could not sign package with provided key');
        }

        $manifestData['integrity'] = [
            'algorithm' => $algorithm,
            'keyId' => $keyId,
            'payloadDigest' => $digest,
            'signature' => $signatureBase64,
        ];

        return $manifestData['integrity'];
    }

    public function generateKeyPair(): array
    {
        if (function_exists('sodium_crypto_sign_keypair')) {
            $keyPair = sodium_crypto_sign_keypair();
            $secretKey = sodium_crypto_sign_secretkey($keyPair);
            $publicKey = sodium_crypto_sign_publickey($keyPair);

            return [
                'publicKey' => base64_encode($publicKey),
                'secretKey' => base64_encode($secretKey),
            ];
        }

        $keyResource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        if ($keyResource === false) {
            throw new RuntimeException('Failed to generate key pair');
        }

        openssl_pkey_export($keyResource, $privateKey);
        $details = openssl_pkey_get_details($keyResource);
        $publicKey = (string)($details['key'] ?? '');

        return [
            'publicKey' => $publicKey,
            'secretKey' => $privateKey,
        ];
    }

    private function extractRawSodiumKey(string $key): ?string
    {
        $clean = trim(str_replace([
            '-----BEGIN PUBLIC KEY-----',
            '-----END PUBLIC KEY-----',
            '-----BEGIN PRIVATE KEY-----',
            '-----END PRIVATE KEY-----',
            "\r",
            "\n",
            ' ',
        ], '', $key));

        $decoded = base64_decode($clean, true);
        if ($decoded !== false) {
            return $decoded;
        }

        return $key;
    }
}
