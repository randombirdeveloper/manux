<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use RuntimeException;

final class StreamHttpClient implements HttpClientInterface
{
    private const int MAX_RESPONSE_BYTES = 10485760;

    public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
    {
        $normalizedMethod = strtoupper(trim($method));
        if ($normalizedMethod === '') {
            throw new RuntimeException(__('errors.http_method_invalid'));
        }

        $parts = parse_url($url);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException(__('errors.http_request_failed', ['code' => 1]));
        }

        $formattedHeaders = [];
        foreach ($headers as $key => $value) {
            if (is_int($key)) {
                $formattedHeaders[] = (string)$value;
            } else {
                $formattedHeaders[] = $key . ': ' . $value;
            }
        }

        $contextOptions = [
            'http' => [
                'method' => $normalizedMethod,
                'header' => implode("\r\n", $formattedHeaders),
                'content' => $body,
                'timeout' => (float)max(1, $timeoutSeconds),
                'follow_location' => 0,
                'ignore_errors' => true,
                'protocol_version' => 1.1,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ];

        $context = stream_context_create($contextOptions);
        $stream = @fopen($url, 'rb', false, $context);
        if ($stream === false) {
            throw new RuntimeException(__('errors.http_request_failed', ['code' => 2]));
        }

        stream_set_timeout($stream, max(1, $timeoutSeconds));
        $meta = stream_get_meta_data($stream);
        $responseBody = (string)stream_get_contents($stream, self::MAX_RESPONSE_BYTES);
        fclose($stream);

        $rawHeaders = [];
        if (isset($meta['wrapper_data']) && is_array($meta['wrapper_data'])) {
            $rawHeaders = $meta['wrapper_data'];
        }

        [$statusCode, $parsedHeaders] = $this->parseRawHeaders($rawHeaders);

        return new HttpResponse($statusCode, $responseBody, $parsedHeaders);
    }

    public function requestPinnedHttps(
        string $method,
        string $url,
        string $pinnedIp,
        array $headers = [],
        string $body = '',
        int $timeoutSeconds = 5,
        int $maxBytes = 65536
    ): HttpResponse {
        $parts = parse_url($url);
        $host = (string)($parts['host'] ?? '');
        $port = (int)($parts['port'] ?? 443);
        $path = (string)($parts['path'] ?? '/');
        if (isset($parts['query']) && $parts['query'] !== '') {
            $path .= '?' . $parts['query'];
        }

        $ipFormatted = str_contains($pinnedIp, ':') ? '[' . $pinnedIp . ']' : $pinnedIp;
        $targetUrl = "https://{$ipFormatted}:{$port}{$path}";

        $formattedHeaders = ['Host: ' . $host];
        foreach ($headers as $key => $value) {
            $line = is_int($key) ? (string)$value : ($key . ': ' . $value);
            if (!str_starts_with(strtolower($line), 'host:')) {
                $formattedHeaders[] = $line;
            }
        }

        $contextOptions = [
            'http' => [
                'method' => strtoupper(trim($method)),
                'header' => implode("\r\n", $formattedHeaders),
                'content' => $body,
                'timeout' => (float)max(1, $timeoutSeconds),
                'follow_location' => 0,
                'ignore_errors' => true,
                'protocol_version' => 1.1,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => $host,
                'SNI_enabled' => true,
            ],
        ];

        $context = stream_context_create($contextOptions);
        $stream = @fopen($targetUrl, 'rb', false, $context);
        if ($stream === false) {
            throw new RuntimeException(__('errors.http_request_failed', ['code' => 3]));
        }

        stream_set_timeout($stream, max(1, $timeoutSeconds));
        $meta = stream_get_meta_data($stream);
        $responseBody = (string)stream_get_contents($stream, max(1, $maxBytes));
        fclose($stream);

        $rawHeaders = isset($meta['wrapper_data']) && is_array($meta['wrapper_data']) ? $meta['wrapper_data'] : [];
        [$statusCode, $parsedHeaders] = $this->parseRawHeaders($rawHeaders);

        return new HttpResponse($statusCode, $responseBody, $parsedHeaders);
    }

    private function parseRawHeaders(array $rawHeaders): array
    {
        $statusCode = 200;
        $headers = [];

        foreach ($rawHeaders as $line) {
            if (!is_string($line)) {
                continue;
            }
            if (preg_match('#^HTTP/\d+(?:\.\d+)?\s+(\d{3})#i', $line, $matches) === 1) {
                $statusCode = (int)$matches[1];
                continue;
            }
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
        }

        return [$statusCode, $headers];
    }
}
