<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Console\CommandInterface;
use App\Security\ExtensionSigner;

final class ExtensionSignCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:sign';
    }

    public function getDescription(): string
    {
        return 'Sign an extension directory using an Ed25519 or RSA private key';
    }

    public function execute(array $args): int
    {
        $targetDir = null;
        $keyPath = null;
        $keyId = 'manux-official-2026';

        foreach ($args as $arg) {
            $arg = trim((string)$arg);
            if (str_starts_with($arg, '--key=')) {
                $keyPath = substr($arg, 6);
                continue;
            }
            if (str_starts_with($arg, '--key-id=')) {
                $keyId = substr($arg, 9);
                continue;
            }
            if ($targetDir === null && !str_starts_with($arg, '-')) {
                $targetDir = $arg;
            }
        }

        if ($targetDir === null || $keyPath === null) {
            $out = 'Error: Target directory and private key are required. Usage: php console extension:sign <dir> --key=<pem_file> [--key-id=<id>]' . PHP_EOL;
            echo $out;
            return 1;
        }

        $realTarget = realpath($targetDir);
        if ($realTarget === false || !is_dir($realTarget)) {
            echo sprintf('Error: Directory [%s] not found.%s', $targetDir, PHP_EOL);
            return 1;
        }

        $manifestFile = $realTarget . '/extension.json';
        if (!file_exists($manifestFile)) {
            echo sprintf('Error: extension.json not found in [%s].%s', $realTarget, PHP_EOL);
            return 1;
        }

        if (!file_exists($keyPath)) {
            echo sprintf('Error: Private key file [%s] not found.%s', $keyPath, PHP_EOL);
            return 1;
        }

        $privateKeyPem = (string)file_get_contents($keyPath);
        $manifestData = json_decode((string)file_get_contents($manifestFile), true);
        if (!is_array($manifestData)) {
            $out = 'Error: Invalid JSON in extension.json' . PHP_EOL;
            echo $out;
            return 1;
        }

        $signer = new ExtensionSigner();
        try {
            $signer->signPackage($realTarget, $manifestData, $privateKeyPem, $keyId);
            file_put_contents(
                $manifestFile,
                json_encode($manifestData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"
            );
            echo sprintf('Extension [%s] signed successfully with key ID [%s].%s', $manifestData['id'] ?? 'unknown', $keyId, PHP_EOL);
            echo sprintf('Digest: %s%s', $manifestData['integrity']['payloadDigest'] ?? '-', PHP_EOL);
            return 0;
        } catch (\Throwable $e) {
            echo sprintf('Error: Failed to sign package: %s%s', $e->getMessage(), PHP_EOL);
            return 1;
        }
    }
}
