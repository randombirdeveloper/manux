<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum SecretKey: string
{
    case APP_KEY = 'APP_KEY';
    case JWT_SECRET = 'JWT_SECRET';
    case DB_PASSWORD = 'DB_PASSWORD';
    case REDIS_PASSWORD = 'REDIS_PASSWORD';
    case SMTP_PASSWORD = 'SMTP_PASSWORD';
    case MEILISEARCH_KEY = 'MEILISEARCH_KEY';
    case OPENAI_API_KEY = 'OPENAI_API_KEY';
    case OAUTH_GOOGLE_CLIENT_SECRET = 'OAUTH_GOOGLE_CLIENT_SECRET';
    case OAUTH_GITHUB_CLIENT_SECRET = 'OAUTH_GITHUB_CLIENT_SECRET';
    case OAUTH_DISCORD_CLIENT_SECRET = 'OAUTH_DISCORD_CLIENT_SECRET';
    case WEBPUSH_PRIVATE_KEY = 'WEBPUSH_PRIVATE_KEY';
    case PASSKEY_RP_ID = 'PASSKEY_RP_ID';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
