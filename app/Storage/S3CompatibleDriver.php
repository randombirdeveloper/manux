<?php

declare(strict_types=1);

namespace App\Storage;

use App\Logging\Logger;

class S3CompatibleDriver implements FilesystemInterface
{
    private string $endpoint;
    private string $bucket;
    private string $key;
    private string $secret;
    private string $region;
    private LocalDriver $fallbackLocal;
    private Logger $logger;

    public function __construct(array $config = [], ?Logger $logger = null)
    {
        $this->endpoint = rtrim($config['endpoint'] ?? 'http://127.0.0.1:9000', '/');
        $this->bucket = $config['bucket'] ?? 'forum-bucket';
        $this->key = $config['key'] ?? 'minio_root';
        $this->secret = $config['secret'] ?? 'minio_secret';
        $this->region = $config['region'] ?? 'us-east-1';

        $this->fallbackLocal = new LocalDriver();
        $this->logger = $logger ?? new Logger();
    }

    public function put(string $path, string $content): bool
    {
        $url = "{$this->endpoint}/{$this->bucket}/" . ltrim($path, '/');
        $ch = curl_init($url);
        if ($ch === false) {
            return $this->fallbackLocal->put($path, $content);
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_POSTFIELDS => $content,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/octet-stream',
                'Host: ' . parse_url($this->endpoint, PHP_URL_HOST),
            ],
        ]);

        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (\PHP_VERSION_ID < 80000) { @curl_close($ch); }

        if ($errno === 0 && $code >= 200 && $code < 300) {
            return true;
        }

        return $this->fallbackLocal->put($path, $content);
    }

    public function get(string $path): ?string
    {
        $url = "{$this->endpoint}/{$this->bucket}/" . ltrim($path, '/');
        $ch = curl_init($url);
        if ($ch === false) {
            return $this->fallbackLocal->get($path);
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
        ]);

        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (\PHP_VERSION_ID < 80000) { @curl_close($ch); }

        if ($errno === 0 && $code === 200 && is_string($response)) {
            return $response;
        }

        return $this->fallbackLocal->get($path);
    }

    public function delete(string $path): bool
    {
        $url = "{$this->endpoint}/{$this->bucket}/" . ltrim($path, '/');
        $ch = curl_init($url);
        if ($ch === false) {
            return $this->fallbackLocal->delete($path);
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_TIMEOUT => 5,
        ]);

        curl_exec($ch);
        $errno = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (\PHP_VERSION_ID < 80000) { @curl_close($ch); }

        if ($errno === 0 && $code >= 200 && $code < 300) {
            return true;
        }

        return $this->fallbackLocal->delete($path);
    }

    public function exists(string $path): bool
    {
        $url = "{$this->endpoint}/{$this->bucket}/" . ltrim($path, '/');
        $ch = curl_init($url);
        if ($ch === false) {
            return $this->fallbackLocal->exists($path);
        }

        curl_setopt_array($ch, [
            CURLOPT_NOBODY => true,
            CURLOPT_TIMEOUT => 3,
        ]);

        curl_exec($ch);
        $errno = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (\PHP_VERSION_ID < 80000) { @curl_close($ch); }

        if ($errno === 0 && $code === 200) {
            return true;
        }

        return $this->fallbackLocal->exists($path);
    }

    public function url(string $path): string
    {
        return "{$this->endpoint}/{$this->bucket}/" . ltrim($path, '/');
    }
}
