<?php

declare(strict_types=1);

namespace App\Security;

use App\I18n\Translator;

final class SessionManager
{
    /** @var array<string, array{user_id: int, ip: string, user_agent: string, last_active: string}> */
    private static array $activeSessions = [];

    public function __construct(private ?Translator $translator = null) {}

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
}
