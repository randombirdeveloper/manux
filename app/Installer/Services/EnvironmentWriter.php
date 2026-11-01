<?php

declare(strict_types=1);

namespace App\Installer\Services;

use App\Domain\Enums\DatabaseDriver;

final class EnvironmentWriter
{
    public function generate(array $params, string $targetFile): bool
    {
        $cleanSingleLine = static fn (string $val): string => str_replace(["\r", "\n", "\0"], '', $val);
        $cleanQuoted = static fn (string $val): string => addcslashes($cleanSingleLine($val), '"\\');

        $appKey = 'base64:' . base64_encode(random_bytes(32));
        $jwtSecret = bin2hex(random_bytes(32));
        $cronToken = $cleanQuoted((string)($params['cron_token'] ?? bin2hex(random_bytes(16))));

        $appName = $cleanQuoted((string)($params['app_name'] ?? 'Manux'));
        $appUrl = $cleanQuoted(rtrim((string)($params['app_url'] ?? 'http://127.0.0.1:8000'), '/'));
        $appLocale = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($params['locale'] ?? 'en')) ?: 'en';

        $driverEnum = DatabaseDriver::tryFromValue((string)($params['db_connection'] ?? DatabaseDriver::MARIADB->value)) ?? DatabaseDriver::MARIADB;
        $dbConnection = $driverEnum->value;
        $dbHost = preg_replace('/[^a-zA-Z0-9._:-]/', '', (string)($params['db_host'] ?? '127.0.0.1')) ?: '127.0.0.1';
        $dbPort = (int)($params['db_port'] ?? 3306);
        $dbName = $cleanSingleLine(trim((string)($params['db_name'] ?? 'forum_db')));
        if ($driverEnum->isFallbackDriver() && ($dbName === '' || $dbName === 'forum_db')) {
            $dbName = $driverEnum->displayDatabase();
        }
        $dbUser = $cleanSingleLine((string)($params['db_user'] ?? ($driverEnum->isFallbackDriver() ? '' : 'forum_user')));
        $dbPass = $cleanQuoted((string)($params['db_pass'] ?? ''));
        $mailDriver = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($params['mail_driver'] ?? 'native')) ?: 'native';

        $lines = [
            "APP_NAME=\"{$appName}\"",
            'APP_ENV=production',
            'APP_DEBUG=false',
            "APP_KEY=\"{$appKey}\"",
            "APP_URL=\"{$appUrl}\"",
            "APP_LOCALE={$appLocale}",
            'APP_FALLBACK_LOCALE=en',
            '',
            "DB_CONNECTION={$dbConnection}",
            "DB_DRIVER={$dbConnection}",
            "DB_HOST={$dbHost}",
            "DB_PORT={$dbPort}",
            "DB_DATABASE={$dbName}",
            "DB_USERNAME={$dbUser}",
            "DB_PASSWORD=\"{$dbPass}\"",
            '',
            'CACHE_DRIVER=file',
            'CACHE_PATH=storage/framework/cache',
            'QUEUE_DRIVER=file',
            'SEARCH_DRIVER=sql',
            'SEARCH_FALLBACK_TO_SQL=true',
            'BROADCAST_DRIVER=disabled',
            'FILESYSTEM_DRIVER=local',
            'FILESYSTEM_DISK=local',
            '',
            'SESSION_DRIVER=isolated_file',
            'SESSION_LIFETIME=120',
            'SESSION_SECURE_COOKIE=false',
            '',
            "JWT_SECRET=\"{$jwtSecret}\"",
            'JWT_TTL=86400',
            "CRON_SECRET_TOKEN=\"{$cronToken}\"",
            '',
            "MAIL_DRIVER={$mailDriver}",
            "MAIL_MAILER={$mailDriver}",
            '',
            "CORS_ALLOWED_ORIGINS=\"{$appUrl}\"",
            'CORS_SUPPORTS_CREDENTIALS=true',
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
