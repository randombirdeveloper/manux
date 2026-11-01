<?php

declare(strict_types=1);

namespace App\Security\Session;

use App\Core\Path;
use App\Enums\SessionDriver;

final class SessionConfigurator
{
    public static function configure(?string $customPath = null): bool
    {
        if (session_status() === PHP_SESSION_ACTIVE || headers_sent()) {
            return false;
        }

        $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        @ini_set('session.cookie_secure', $isHttps ? '1' : '0');
        @session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        $sessionDir = $customPath ?? Path::storage('framework/sessions');
        if (!is_dir($sessionDir) && !@mkdir($sessionDir, 0775, true) && !is_dir($sessionDir)) {
            return false;
        }
        if (!is_readable($sessionDir) || !is_writable($sessionDir)) {
            return false;
        }

        @session_cache_limiter('');

        $driver = SessionDriver::fromConfig((string)($_ENV['SESSION_DRIVER'] ?? SessionDriver::IsolatedFile->value));
        if ($driver === SessionDriver::IsolatedFile) {
            $handler = new DedicatedFileSessionHandler($sessionDir);
            return @session_set_save_handler($handler, true);
        }

        @session_save_path($sessionDir);
        return true;
    }
}
