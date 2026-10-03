<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Auth;

use App\Application\Contracts\SessionAuthenticatorInterface;

class AuthHelper
{
    public static function isAlreadyLoggedIn(SessionAuthenticatorInterface $session): bool
    {
        if (method_exists($session, 'check') && $session->check()) {
            return true;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = $_SESSION['user_id'] ?? null;
        return is_numeric($userId) && (int)$userId > 0;
    }

    public static function sanitizeReturnTo(string $returnTo): string
    {
        $returnTo = trim($returnTo);
        if ($returnTo === '') {
            return '';
        }

        if (str_starts_with($returnTo, 'http://') || str_starts_with($returnTo, 'https://')) {
            $parsed = parse_url($returnTo);
            $path = $parsed['path'] ?? '/';
            $query = isset($parsed['query']) && is_string($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';
            $fragment = isset($parsed['fragment']) && is_string($parsed['fragment']) && $parsed['fragment'] !== '' ? '#' . $parsed['fragment'] : '';
            $returnTo = $path . $query . $fragment;
        }

        if (!str_starts_with($returnTo, '/')) {
            return '';
        }

        if (str_starts_with($returnTo, '//') || str_starts_with($returnTo, '/\\')) {
            return '';
        }

        if (preg_match('/[\r\n\t]/', $returnTo)) {
            return '';
        }

        $cleanPath = parse_url($returnTo, PHP_URL_PATH) ?: '';
        if ($cleanPath === '') {
            return '';
        }

        $authRouteNames = ['login', 'register', 'logout', 'admin.login', 'auth.login', 'auth.register', 'auth.logout'];
        $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
        $disallowedPaths = [];
        $locales = supported_locales();

        foreach ($authRouteNames as $rName) {
            if ($catalog->has($rName)) {
                foreach ($locales as $loc) {
                    try {
                        $url = $catalog->resolveUrl($rName, [], $loc);
                        $path = parse_url($url, PHP_URL_PATH);
                        if ($path) {
                            $disallowedPaths[$path] = true;
                        }
                    } catch (\Throwable $e) {
                        error_log($e->getMessage());
                    }
                }
            }
        }

        if (isset($disallowedPaths[$cleanPath])) {
            return '';
        }

        return $returnTo;
    }
}
