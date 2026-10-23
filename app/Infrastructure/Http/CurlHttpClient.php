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
        if (!\App\Security\ShellGuard::isFunctionAvailable('curl_init') || !\App\Security\ShellGuard::isFunctionAvailable('curl_exec')) {
            return (new StreamHttpClient())->request($normalizedMethod, $url, $headers, $body, $timeoutSeconds);
        }
        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException(__('errors.http_client_initialization_failed'));
        }

        $formattedHeaders = [];
        foreach ($headers as $key => $value) {
            if (is_int($key)) {
                $formattedHeaders[] = (string)$value;
            } else {
                $formattedHeaders[] = $key . ': ' . $value;
            }
        }

        $responseHeaders = [];

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $normalizedMethod,
            CURLOPT_HTTPHEADER => $formattedHeaders,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeoutSeconds),
            CURLOPT_TIMEOUT => $timeoutSeconds,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION => function ($ch, string $headerLine) use (&$responseHeaders): int {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $headerName = strtolower(trim($parts[0]));
                    $headerValue = trim($parts[1]);
                    $responseHeaders[$headerName] = $headerValue;
                }
                return $len;
            },
        ];

        if ($body !== '') {
            $options[CURLOPT_POSTFIELDS] = $body;
        }

        curl_setopt_array($handle, $options);

        $responseBody = curl_exec($handle);
        $errorCode = curl_errno($handle);
        $statusCode = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
        if (PHP_VERSION_ID < 80500) {
            curl_close($handle);
        }

        if ($responseBody === false || $errorCode !== 0) {
            throw new RuntimeException(__('errors.http_request_failed', ['code' => $errorCode]));
        }

        return new HttpResponse($statusCode, (string)$responseBody, $responseHeaders);
    }
}
