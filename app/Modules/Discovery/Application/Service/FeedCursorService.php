<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

class FeedCursorService
{
    public function encode(string $sessionId, int $rankPosition): string
    {
        $secret = defined('JWT_SECRET') ? JWT_SECRET : 'discovery_feed_cursor_key';
        $timestamp = time();
        $payload = "{$sessionId}:{$rankPosition}:{$timestamp}";
        $sig = hash_hmac('sha256', $payload, $secret);
        return base64_encode("{$payload}:{$sig}");
    }

    public function decode(string $cursor): ?array
    {
        $raw = base64_decode($cursor, true);
        if ($raw === false) {
            return null;
        }

        $parts = explode(':', $raw);
        if (count($parts) < 4) {
            return null;
        }

        [$sessionId, $rankPosition, $timestamp, $sig] = $parts;
        $secret = defined('JWT_SECRET') ? JWT_SECRET : 'discovery_feed_cursor_key';
        $expectedSig = hash_hmac('sha256', "{$sessionId}:{$rankPosition}:{$timestamp}", $secret);

        if (!hash_equals($expectedSig, $sig)) {
            return null;
        }

        if (time() - (int)$timestamp > 7200) {
            return null;
        }

        return [
            'session_id' => $sessionId,
            'rank_position' => (int)$rankPosition,
        ];
    }
}
