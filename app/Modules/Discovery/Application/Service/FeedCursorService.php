<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Core\Env;
use App\Exceptions\ConfigurationException;

class FeedCursorService
{
    public function encode(string $sessionId, int $rankPosition): string
    {
        $secret = $this->secret();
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
        $secret = $this->secret();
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

    private function secret(): string
    {
        $secret = defined('JWT_SECRET') ? (string)JWT_SECRET : Env::string('JWT_SECRET', '');
        if (strlen($secret) < 32) {
            $secret = (string)($_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET') ?: '');
        }
        if (strlen($secret) < 32 && (defined('PHPUNIT_RUNNING') || Env::string('APP_ENV') === 'testing')) {
            $secret = 'feed-cursor-service-test-secret-key-32b';
        }
        if (strlen($secret) < 32) {
            throw new ConfigurationException('JWT_SECRET must contain at least 32 characters.');
        }

        return $secret;
    }
}
