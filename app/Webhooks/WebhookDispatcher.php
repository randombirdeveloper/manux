<?php

declare(strict_types=1);

namespace App\Webhooks;

class WebhookDispatcher
{
    public static function generateSignature(string $payload, string $secret): string
    {
        return 'sha256=' . hash_hmac('sha256', $payload, $secret);
    }

    public static function verifySignature(string $payload, string $signature, string $secret): bool
    {
        $expected = self::generateSignature($payload, $secret);
        return hash_equals($expected, $signature);
    }

    public function dispatch(string $targetUrl, array $eventData, string $secret): bool
    {
        $payload = json_encode($eventData, JSON_UNESCAPED_UNICODE);
        $signature = self::generateSignature($payload, $secret);

        try {
            $ch = curl_init($targetUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'X-Forum-Signature: ' . $signature,
                'X-Forum-Event: ' . ($eventData['event'] ?? 'general'),
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $httpCode >= 200 && $httpCode < 300;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
