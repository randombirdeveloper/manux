<?php

declare(strict_types=1);

namespace App\Search;

class MeilisearchDriver
{
    private string $host;
    private string $key;

    public function __construct(array $config = [])
    {
        $this->host = rtrim($config['host'] ?? 'http://127.0.0.1:7700', '/');
        $this->key = $config['key'] ?? 'masterKey123';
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
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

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
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200 && is_string($response)) {
            $data = json_decode($response, true);
            return $data['hits'] ?? [];
        }

        return [];
    }
}

