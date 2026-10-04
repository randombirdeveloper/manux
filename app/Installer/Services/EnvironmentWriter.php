<?php

declare(strict_types=1);

namespace App\Installer\Services;

final class EnvironmentWriter
{
    public function generate(array $params, string $targetFile): bool
    {
        $appKey = 'base64:' . base64_encode(random_bytes(32));
        $jwtSecret = bin2hex(random_bytes(32));

        $appName = addcslashes((string)($params['app_name'] ?? 'Manux Forum'), '"');
        $appUrl = rtrim((string)($params['app_url'] ?? 'http://127.0.0.1:8000'), '/');
        $appLocale = (string)($params['locale'] ?? 'en');

        $dbConnection = (string)($params['db_connection'] ?? 'mariadb');
        $dbHost = (string)($params['db_host'] ?? '127.0.0.1');
        $dbPort = (int)($params['db_port'] ?? 3306);
        $dbName = (string)($params['db_name'] ?? 'forum_db');
        $dbUser = (string)($params['db_user'] ?? 'forum_user');
        $dbPass = (string)($params['db_pass'] ?? '');

        $lines = [
            "APP_NAME=\"{$appName}\"",
            "APP_ENV=production",
            "APP_DEBUG=false",
            "APP_KEY=\"{$appKey}\"",
            "APP_URL=\"{$appUrl}\"",
            "APP_LOCALE={$appLocale}",
            "APP_FALLBACK_LOCALE=en",
            "",
            "DB_CONNECTION={$dbConnection}",
            "DB_DRIVER={$dbConnection}",
            "DB_HOST={$dbHost}",
            "DB_PORT={$dbPort}",
            "DB_DATABASE={$dbName}",
            "DB_USERNAME={$dbUser}",
            "DB_PASSWORD=\"{$dbPass}\"",
            "",
            "CACHE_DRIVER=file",
            "CACHE_PATH=storage/framework/cache",
            "QUEUE_DRIVER=file",
            "SEARCH_DRIVER=sql",
            "SEARCH_FALLBACK_TO_SQL=true",
            "BROADCAST_DRIVER=disabled",
            "FILESYSTEM_DISK=local",
            "",
            "SESSION_DRIVER=file",
            "SESSION_LIFETIME=120",
            "SESSION_SECURE_COOKIE=false",
            "",
            "JWT_SECRET=\"{$jwtSecret}\"",
            "JWT_TTL=86400",
            "",
            "MAIL_MAILER=log",
            "",
            "CORS_ALLOWED_ORIGINS=\"{$appUrl}\"",
            "CORS_SUPPORTS_CREDENTIALS=true",
        ];

        $content = implode(PHP_EOL, $lines) . PHP_EOL;

        $tmpFile = $targetFile . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (file_put_contents($tmpFile, $content, LOCK_EX) === false) {
            return false;
        }

        chmod($tmpFile, 0600);
        return rename($tmpFile, $targetFile);
    }
}
