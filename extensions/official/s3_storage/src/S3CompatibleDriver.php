<?php

declare(strict_types=1);

namespace Manux\Extension\S3Storage;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use App\Exceptions\SecurityConfigurationException;
use App\Infrastructure\Http\CurlHttpClient;
use App\Storage\FilesystemInterface;

final class S3CompatibleDriver implements FilesystemInterface
{
    private string $endpoint;
    private string $bucket;
    private string $key;
    private string $secret;
    private string $region;

    public function __construct(
        array $config,
        private readonly HttpClientInterface $httpClient = new CurlHttpClient()
    ) {
        $this->endpoint = rtrim((string)($config['endpoint'] ?? ''), '/');
        $this->bucket = trim((string)($config['bucket'] ?? ''));
        $this->key = trim((string)($config['key'] ?? ''));
        $this->secret = (string)($config['secret'] ?? '');
        $this->region = trim((string)($config['region'] ?? 'us-east-1'));
        $scheme = parse_url($this->endpoint, PHP_URL_SCHEME);
        $allowInsecure = ($config['allow_insecure'] ?? false) === true;

        if ($this->endpoint === '' || $this->bucket === '' || $this->key === '' || $this->secret === '') {
            throw new SecurityConfigurationException(__('errors.storage_configuration_missing'));
        }

        if (!in_array($scheme, $allowInsecure ? ['http', 'https'] : ['https'], true)) {
            throw new SecurityConfigurationException(__('errors.storage_endpoint_invalid'));
        }
    }

    public function put(string $path, string $content): bool
    {
        return $this->request('PUT', $path, $content)->isSuccessful();
    }

    public function get(string $path): ?string
    {
        $response = $this->request('GET', $path);
        return $response->isSuccessful() ? $response->body : null;
    }

    public function delete(string $path): bool
    {
        return $this->request('DELETE', $path)->isSuccessful();
    }

    public function exists(string $path): bool
    {
        return $this->request('HEAD', $path)->statusCode === 200;
    }

    public function url(string $path): string
    {
        return $this->objectUrl($path);
    }

    public function temporaryUrl(string $path, int $expiresInSeconds = 3600): string
    {
        $url = $this->objectUrl($path);
        $timestamp = gmdate('Ymd\THis\Z');
        $date = substr($timestamp, 0, 8);
        $host = (string)parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);
        if (is_int($port)) {
            $host .= ':' . $port;
        }
        $canonicalPath = (string)parse_url($url, PHP_URL_PATH);
        $scope = "{$date}/{$this->region}/s3/aws4_request";

        $queryParams = [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => "{$this->key}/{$scope}",
            'X-Amz-Date' => $timestamp,
            'X-Amz-Expires' => (string)$expiresInSeconds,
            'X-Amz-SignedHeaders' => 'host',
        ];
        ksort($queryParams);

        $canonicalQuery = http_build_query($queryParams, '', '&', PHP_QUERY_RFC3986);
        $canonicalHeaders = "host:{$host}\n";
        $canonicalRequest = "GET\n{$canonicalPath}\n{$canonicalQuery}\n{$canonicalHeaders}\nhost\nUNSIGNED-PAYLOAD";

        $stringToSign = "AWS4-HMAC-SHA256\n{$timestamp}\n{$scope}\n" . hash('sha256', $canonicalRequest);
        $dateKey = hash_hmac('sha256', $date, 'AWS4' . $this->secret, true);
        $regionKey = hash_hmac('sha256', $this->region, $dateKey, true);
        $serviceKey = hash_hmac('sha256', 's3', $regionKey, true);
        $signingKey = hash_hmac('sha256', 'aws4_request', $serviceKey, true);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);

        return $url . '?' . $canonicalQuery . '&X-Amz-Signature=' . $signature;
    }

    public function checkBucketExists(): bool
    {
        $url = $this->endpoint . '/' . rawurlencode($this->bucket);
        $response = $this->httpClient->request('HEAD', $url, [], '', 5);
        return $response->statusCode === 200 || $response->statusCode === 403;
    }

    private function request(string $method, string $path, string $body = ''): HttpResponse
    {
        $url = $this->objectUrl($path);
        $payloadHash = hash('sha256', $body);
        $timestamp = gmdate('Ymd\THis\Z');
        $date = substr($timestamp, 0, 8);
        $host = (string)parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);
        if (is_int($port)) {
            $host .= ':' . $port;
        }
        $canonicalPath = (string)parse_url($url, PHP_URL_PATH);
        $canonicalHeaders = "host:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$timestamp}\n";
        $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';
        $canonicalRequest = strtoupper($method) . "\n{$canonicalPath}\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";
        $scope = "{$date}/{$this->region}/s3/aws4_request";
        $stringToSign = "AWS4-HMAC-SHA256\n{$timestamp}\n{$scope}\n" . hash('sha256', $canonicalRequest);
        $dateKey = hash_hmac('sha256', $date, 'AWS4' . $this->secret, true);
        $regionKey = hash_hmac('sha256', $this->region, $dateKey, true);
        $serviceKey = hash_hmac('sha256', 's3', $regionKey, true);
        $signingKey = hash_hmac('sha256', 'aws4_request', $serviceKey, true);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);
        $authorization = "AWS4-HMAC-SHA256 Credential={$this->key}/{$scope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

        return $this->httpClient->request(strtoupper($method), $url, [
            'Authorization: ' . $authorization,
            'Host: ' . $host,
            'x-amz-content-sha256: ' . $payloadHash,
            'x-amz-date: ' . $timestamp,
        ], $body, 10);
    }

    private function objectUrl(string $path): string
    {
        $normalized = str_replace('\\', '/', trim($path));
        $segments = array_values(array_filter(explode('/', $normalized), static fn(string $segment): bool => $segment !== ''));
        if ($segments === [] || in_array('..', $segments, true) || in_array('.', $segments, true)) {
            throw new \InvalidArgumentException(__('errors.storage_path_invalid'));
        }

        $encodedPath = implode('/', array_map('rawurlencode', $segments));
        return $this->endpoint . '/' . rawurlencode($this->bucket) . '/' . $encodedPath;
    }
}
