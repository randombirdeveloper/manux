<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use RuntimeException;

final class CurlHttpClient implements HttpClientInterface
{
    public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
    {
        $normalizedMethod = strtoupper(trim($method));
        if ($normalizedMethod === '') {
            throw new RuntimeException(__('errors.http_method_invalid'));
        }
        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException(__('errors.http_client_initialization_failed'));
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $normalizedMethod,
            CURLOPT_HTTPHEADER => array_values(array_map(static fn(mixed $header): string => (string)$header, $headers)),
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeoutSeconds),
            CURLOPT_TIMEOUT => $timeoutSeconds,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $responseBody = curl_exec($handle);
        $errorCode = curl_errno($handle);
        $statusCode = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
        if (PHP_VERSION_ID < 80500) {
            curl_close($handle);
        }

        if ($responseBody === false || $errorCode !== 0) {
            throw new RuntimeException(__('errors.http_request_failed', ['code' => $errorCode]));
        }

        return new HttpResponse($statusCode, (string)$responseBody);
    }
}
