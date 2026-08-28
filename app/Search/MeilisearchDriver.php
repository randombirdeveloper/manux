<?php

declare(strict_types=1);

namespace App\Search;

use App\Logging\Logger;

class MeilisearchDriver
{
    private string $host;
    private string $key;
    private Logger $logger;

    public function __construct(array $config = [], ?Logger $logger = null)
    {
        $this->host = rtrim($config['host'] ?? 'http://127.0.0.1:7700', '/');
        $this->key = $config['key'] ?? 'masterKey123';
        $this->logger = $logger ?? new Logger();
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function index(string $indexName, string $id, array $document): bool
    {
        $document['id'] = $id;
        $url = "{$this->host}/indexes/{$indexName}/documents";

        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([$document], JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                "Authorization: Bearer {$this->key}",
            ],
            CURLOPT_TIMEOUT => 3,
        ]);

        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (\PHP_VERSION_ID < 80000) { @curl_close($ch); }

        if ($errno !== 0) {
            $this->logger->warning(__('errors.internal_error'), ['index' => $indexName, 'errno' => $errno]);
            return false;
        }

        return $code >= 200 && $code < 300;
    }

    public function search(string $indexName, string $query, int $limit = 20): array
    {
        $url = "{$this->host}/indexes/{$indexName}/search";

        $ch = curl_init($url);
        if ($ch === false) {
            return [];
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'q' => $query,
                'limit' => $limit,
            ]),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                "Authorization: Bearer {$this->key}",
            ],
            CURLOPT_TIMEOUT => 3,
        ]);

        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (\PHP_VERSION_ID < 80000) { @curl_close($ch); }

        if ($errno === 0 && $code === 200 && is_string($response)) {
            $data = json_decode($response, true);
            return is_array($data) && isset($data['hits']) && is_array($data['hits']) ? $data['hits'] : [];
        }

        return [];
    }

    public function bulkIndex(string $indexName, array $documents): bool
    {
        if (empty($documents)) {
            return true;
        }

        $url = "{$this->host}/indexes/{$indexName}/documents";
        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($documents, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                "Authorization: Bearer {$this->key}",
            ],
            CURLOPT_TIMEOUT => 5,
        ]);

        curl_exec($ch);
        $errno = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return $errno === 0 && $code >= 200 && $code < 300;
    }

    public function delete(string $indexName, string $id): bool
    {
        $url = "{$this->host}/indexes/{$indexName}/documents/{$id}";
        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$this->key}",
            ],
            CURLOPT_TIMEOUT => 3,
        ]);

        curl_exec($ch);
        $errno = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return $errno === 0 && $code >= 200 && $code < 300;
    }

    public function deleteAll(string $indexName): bool
    {
        $url = "{$this->host}/indexes/{$indexName}/documents";
        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'DELETE',
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$this->key}",
            ],
            CURLOPT_TIMEOUT => 3,
        ]);

        curl_exec($ch);
        $errno = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return $errno === 0 && $code >= 200 && $code < 300;
    }

    public function healthCheck(): bool
    {
        $url = "{$this->host}/health";
        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 2,
        ]);

        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return $errno === 0 && $code === 200;
    }
}
