<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Service;

final class MigrationConfigCrypto
{
    public static function encrypt(array $config): string
    {
        $plaintext = (string)json_encode($config, JSON_UNESCAPED_UNICODE);
        $key = hash('sha256', (string)(getenv('APP_KEY') ?: 'manux-default-key-2026'), true);
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(string $encrypted): array
    {
        $raw = base64_decode($encrypted);
        if (strlen($raw) < 28) {
            return [];
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $key = hash('sha256', (string)(getenv('APP_KEY') ?: 'manux-default-key-2026'), true);
        $decrypted = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($decrypted === false) {
            return [];
        }
        $decoded = json_decode($decrypted, true);
        return is_array($decoded) ? $decoded : [];
    }
}
