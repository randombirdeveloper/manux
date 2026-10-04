<?php

declare(strict_types=1);

namespace Manux\Extension\MeilisearchSearch;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Contracts\SearchEngineInterface;
use App\Logging\Logger;
use InvalidArgumentException;
use Throwable;

final class MeilisearchDriver implements SearchEngineInterface
{
    private readonly string $host;
    private readonly string $key;

    public function __construct(
        array $config = [],
        private readonly ?HttpClientInterface $httpClient = null,
        private readonly ?Logger $logger = null
    ) {
        $this->host = rtrim((string)($config['host'] ?? ''), '/');
        $this->key = (string)($config['key'] ?? '');
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function isEnabled(): bool
    {
        return $this->host !== '' && $this->httpClient !== null;
    }

    public function isHealthy(): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            return $this->httpClient?->request('GET', $this->host . '/health', [], '', 2)->statusCode === 200;
        } catch (Throwable $exception) {
            $this->logFailure($exception, 'health');
            return false;
        }
    }

    public function index(string $indexName, string $id, array $document): bool
    {
        $document['id'] = $id;
        return $this->bulkIndex($indexName, [$document]);
    }

    public function bulkIndex(string $indexName, array $documents): bool
    {
        if ($documents === [] || !$this->isEnabled()) {
            return $documents === [];
        }

        try {
            $response = $this->httpClient?->request(
                'POST',
                $this->indexUrl($indexName) . '/documents',
                $this->headers(),
                (string)json_encode($documents, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                5
            );
            return $response?->isSuccessful() === true;
        } catch (Throwable $exception) {
            $this->logFailure($exception, $indexName);
            return false;
        }
    }

    public function search(string $indexName, string $query, int $limit = 20): array
    {
        if (!$this->isEnabled()) {
            return [];
        }

        try {
            $response = $this->httpClient?->request(
                'POST',
                $this->indexUrl($indexName) . '/search',
                $this->headers(),
                (string)json_encode(['q' => $query, 'limit' => $limit], JSON_THROW_ON_ERROR),
                3
            );
            if ($response?->statusCode !== 200) {
                return [];
            }
            $data = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
            return is_array($data) && is_array($data['hits'] ?? null) ? $data['hits'] : [];
        } catch (Throwable $exception) {
            $this->logFailure($exception, $indexName);
            return [];
        }
    }

    public function delete(string $indexName, string $id): bool
    {
        return $this->deleteRequest($this->indexUrl($indexName) . '/documents/' . rawurlencode($id), $indexName);
    }

    public function deleteAll(string $indexName): bool
    {
        return $this->deleteRequest($this->indexUrl($indexName) . '/documents', $indexName);
    }

    public function healthCheck(): bool
    {
        return $this->isHealthy();
    }

    private function deleteRequest(string $url, string $indexName): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            return $this->httpClient?->request('DELETE', $url, $this->headers(), '', 3)->isSuccessful() === true;
        } catch (Throwable $exception) {
            $this->logFailure($exception, $indexName);
            return false;
        }
    }

    private function headers(): array
    {
        $headers = ['Content-Type: application/json'];
        if ($this->key !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->key;
        }
        return $headers;
    }

    private function indexUrl(string $indexName): string
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/', $indexName) !== 1) {
            throw new InvalidArgumentException(__('errors.search_index_invalid'));
        }
        return $this->host . '/indexes/' . rawurlencode($indexName);
    }

    private function logFailure(Throwable $exception, string $indexName): void
    {
        $this->logger?->warning(__('errors.search_lookup_failed'), [
            'index' => $indexName,
            'exception_type' => $exception::class,
        ]);
    }
}
