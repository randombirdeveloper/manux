<?php

declare(strict_types=1);

namespace App\Webhooks;

use App\Logging\Logger;
use Throwable;

class WebhookDispatcher
{
    private Logger $logger;
    private WebhookTargetValidator $targetValidator;

    public function __construct(?Logger $logger = null, ?WebhookTargetValidator $targetValidator = null)
    {
        $this->logger = $logger ?? new Logger();
        $this->targetValidator = $targetValidator ?? new WebhookTargetValidator();
    }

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
        $startTime = microtime(true);
        try {
            $target = $this->targetValidator->validate($targetUrl);
            $payload = json_encode($eventData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $timestamp = (string)time();
            $deliveryId = bin2hex(random_bytes(16));
            $signature = self::generateSignature($payload, $secret);
            $headers = [
                'Content-Type: application/json',
                'X-Forum-Signature: ' . $signature,
                'X-Forum-Event: ' . ($eventData['event'] ?? 'general'),
                'X-Forum-Timestamp: ' . $timestamp,
                'X-Forum-Delivery: ' . $deliveryId,
            ];

            if (!\App\Security\ShellGuard::isFunctionAvailable('curl_init') || !\App\Security\ShellGuard::isFunctionAvailable('curl_exec')) {
                $response = (new \App\Infrastructure\Http\StreamHttpClient())->requestPinnedHttps(
                    'POST',
                    $target['url'],
                    $target['ip'],
                    $headers,
                    $payload,
                    5,
                    65536
                );
                $durationMs = (int)round((microtime(true) - $startTime) * 1000);
                $this->recordDelivery($targetUrl, (string)($eventData['event'] ?? 'general'), $response->statusCode, $durationMs, $payload, $response->body);
                return $response->statusCode >= 200 && $response->statusCode < 300;
            }

            $ch = curl_init($target['url']);
            $responseBytes = 0;
            $responseBody = '';
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_RESOLVE => [$target['host'] . ':443:' . $this->curlAddress($target['ip'])],
                CURLOPT_WRITEFUNCTION => static function (mixed $handle, string $chunk) use (&$responseBytes, &$responseBody): int {
                    $responseBytes += strlen($chunk);
                    if ($responseBytes <= 65536) {
                        $responseBody .= $chunk;
                        return strlen($chunk);
                    }
                    return 0;
                },
            ]);

            curl_exec($ch);
            $errno = curl_errno($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $durationMs = (int)round((microtime(true) - $startTime) * 1000);
            $this->recordDelivery($targetUrl, (string)($eventData['event'] ?? 'general'), $httpCode, $durationMs, $payload, $responseBody);

            if ($errno !== 0) {
                $this->logger->warning(__('errors.webhook_delivery_failed'), ['target' => hash('sha256', $targetUrl), 'errno' => $errno]);
                return false;
            }

            return $httpCode >= 200 && $httpCode < 300;
        } catch (Throwable) {
            $durationMs = (int)round((microtime(true) - $startTime) * 1000);
            $this->recordDelivery($targetUrl, (string)($eventData['event'] ?? 'general'), 0, $durationMs, (string)json_encode($eventData), '');
            $this->logger->warning(__('errors.webhook_delivery_failed'), ['target' => hash('sha256', $targetUrl)]);
            return false;
        }
    }

    private function recordDelivery(string $targetUrl, string $event, int $statusCode, int $durationMs, string $payload, string $responseBody): void
    {
        try {
            if (function_exists('app') && app()->has(\App\Application\Contracts\EntityStoreInterface::class)) {
                $em = app(\App\Application\Contracts\EntityStoreInterface::class);
                $setting = new \App\Domain\Entities\SystemSetting();
                $setting->key_name = 'wh_deliv_' . microtime(true) . '_' . bin2hex(random_bytes(4));
                $setting->value_text = (string)json_encode([
                    'target_url' => $targetUrl,
                    'event' => $event,
                    'status_code' => $statusCode,
                    'duration_ms' => $durationMs,
                    'request_payload' => substr($payload, 0, 500),
                    'response_body' => substr($responseBody, 0, 500),
                    'delivered_at' => date('Y-m-d H:i:s'),
                ], JSON_UNESCAPED_UNICODE);
                $setting->updated_at = date('Y-m-d H:i:s');
                $em->persist($setting);
                $em->flush();
            }
        } catch (Throwable $e) {
            $this->logger->warning(__('errors.webhook_delivery_failed'), ['exception' => $e->getMessage()]);
        }
    }

    private function curlAddress(string $address): string
    {
        return str_contains($address, ':') ? '[' . $address . ']' : $address;
    }
}
