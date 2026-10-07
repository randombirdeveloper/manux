<?php

declare(strict_types=1);

namespace App\Security;

use App\I18n\Translator;

final class SessionManager
{
    private static array $activeSessions = [];

    public function __construct(private ?Translator $translator = null)
    {
    }

    public function getTranslator(): ?Translator
    {
        return $this->translator;
    }

    public function createSession(int $userId, string $ip, string $userAgent): string
    {
        $sessionId = bin2hex(random_bytes(32));
        self::$activeSessions[$sessionId] = [
            'user_id' => $userId,
            'ip' => $ip,
            'user_agent' => $userAgent,
            'last_active' => date('Y-m-d H:i:s'),
        ];

        return $sessionId;
    }

    public function getUserSessions(int $userId): array
    {
        $result = [];
        foreach (self::$activeSessions as $sid => $sess) {
            if ($sess['user_id'] === $userId) {
                $result[$sid] = $sess;
            }
        }
        return $result;
    }

    public function revokeSession(string $sessionId): bool
    {
        if (isset(self::$activeSessions[$sessionId])) {
            unset(self::$activeSessions[$sessionId]);
            return true;
        }
        return false;
    }

    public function revokeAllUserSessions(int $userId, ?string $exceptSessionId = null): int
    {
        $revoked = 0;
        foreach (self::$activeSessions as $sid => $sess) {
            if ($sess['user_id'] === $userId && $sid !== $exceptSessionId) {
                unset(self::$activeSessions[$sid]);
                $revoked++;
            }
        }
        return $revoked;
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    public static function bindFingerprint(string $ip, string $userAgent): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $subnet = str_contains($ip, '.') ? substr($ip, 0, (int)strrpos($ip, '.')) : $ip;
        $_SESSION['_sec_ip_subnet'] = hash('sha256', $subnet);
        $_SESSION['_sec_ua_hash'] = hash('sha256', $userAgent);
    }

    public static function verifyFingerprint(string $ip, string $userAgent): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return true;
        }

        if (isset($_SESSION['_sec_ua_hash']) && is_string($_SESSION['_sec_ua_hash']) && $userAgent !== '') {
            $expectedUa = hash('sha256', $userAgent);
            if (!hash_equals($_SESSION['_sec_ua_hash'], $expectedUa)) {
                return false;
            }
        }

        return true;
    }
}
