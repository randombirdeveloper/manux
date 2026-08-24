<?php

declare(strict_types=1);

namespace App\Auth;

class PersonalAccessToken
{
    public static function createToken(int $userId, string $name = 'default', array $scopes = ['*']): array
    {
        $plainText = bin2hex(random_bytes(32));
        $hash = hash('sha256', $plainText);

        return [
            'user_id' => $userId,
            'name' => $name,
            'token_hash' => $hash,
            'plain_text_token' => $plainText,
            'scopes' => $scopes,
            'created_at' => date('Y-m-d H:i:s'),
        ];
    }

    public static function generate(int $userId, array $scopes = ['*']): string
    {
        $tokenData = self::createToken($userId, 'default', $scopes);
        return $tokenData['plain_text_token'];
    }

    public static function verify(string $plainTextToken, string $hash): bool
    {
        return hash_equals(hash('sha256', $plainTextToken), $hash);
    }
}

