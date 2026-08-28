<?php

declare(strict_types=1);

namespace App\Search;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Logging\Logger;
use Throwable;

class SearchManager
{
    private EntityStoreInterface $em;
    private ?MeilisearchDriver $driver;
    private string $meiliHost;
    private bool $fallbackToSql = true;
    private Logger $logger;

    public function __construct(
        MeilisearchDriver|EntityStoreInterface|null $driver = null,
        EntityStoreInterface|string|null $em = null,
        string $meiliHost = 'http://meilisearch:7700',
        ?Logger $logger = null
    ) {
        $this->logger = $logger ?? new Logger();

        if ($driver instanceof EntityStoreInterface) {
            $this->em = $driver;
            $this->driver = null;
            $this->meiliHost = is_string($em) ? $em : $meiliHost;
        } else {
            $this->driver = $driver;
            if ($em instanceof EntityStoreInterface) {
                $this->em = $em;
                $this->meiliHost = $meiliHost;
            } else {
                $this->em = app(EntityStoreInterface::class);
                $this->meiliHost = is_string($em) ? $em : $meiliHost;
            }
        }
    }

    public function getDriver(): ?MeilisearchDriver
    {
        return $this->driver;
    }

    private static ?bool $meiliAvailable = null;

    private function isMeiliAvailable(): bool
    {
        if (getenv('SEARCH_DRIVER') === 'sql') {
            return false;
        }

        if (self::$meiliAvailable !== null) {
            return self::$meiliAvailable;
        }

        try {
            $ch = curl_init("{$this->meiliHost}/health");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT_MS, 300);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, 300);
            $res = curl_exec($ch);
            $errno = curl_errno($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if (\PHP_VERSION_ID < 80000) { @curl_close($ch); }

            self::$meiliAvailable = ($errno === 0 && $code === 200);
        } catch (Throwable $e) {
            self::$meiliAvailable = false;
        }

        return self::$meiliAvailable;
    }

    public function index(string $indexName, array $documents): bool
    {
        if (!$this->isMeiliAvailable()) {
            return false;
        }

        try {
            $ch = curl_init("{$this->meiliHost}/indexes/{$indexName}/documents");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($documents, JSON_UNESCAPED_UNICODE));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);

            $response = curl_exec($ch);
            $errno = curl_errno($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if (\PHP_VERSION_ID < 80000) { @curl_close($ch); }

            if ($errno !== 0) {
                $this->logger->warning(__('errors.internal_error'), ['index' => $indexName, 'errno' => $errno]);
                return false;
            }

            return $httpCode >= 200 && $httpCode < 300;
        } catch (Throwable $e) {
            $this->logger->warning($e->getMessage(), ['index' => $indexName]);
            return false;
        }
    }

    public function indexThread(array $document): bool
    {
        return $this->index('threads', [$document]);
    }

    public function search(string $indexName, string $query, int $limit = 20): array
    {
        if ($this->isMeiliAvailable()) {
            try {
                $url = "{$this->meiliHost}/indexes/{$indexName}/search?q=" . urlencode($query) . "&limit={$limit}";
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 2);

                $response = curl_exec($ch);
                $errno = curl_errno($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                if (\PHP_VERSION_ID < 80000) { @curl_close($ch); }

                if ($errno === 0 && $httpCode === 200 && $response !== false) {
                    $data = json_decode((string)$response, true);
                    if (isset($data['hits'])) {
                        return $data['hits'];
                    }
                }
            } catch (Throwable $e) {
                $this->logger->info($e->getMessage(), ['fallback' => 'sql']);
            }
        }

        if ($this->fallbackToSql) {
            return $this->searchSqlFallback($indexName, $query, $limit);
        }

        return [];
    }

    private function searchSqlFallback(string $indexName, string $query, int $limit): array
    {
        $definitions = [
            'threads' => [Thread::class, ['title']],
            'posts' => [Post::class, ['content']],
            'users' => [User::class, ['username', 'email']],
            'categories' => [Category::class, ['name', 'description']],
        ];
        [$entityClass, $fields] = $definitions[$indexName] ?? $definitions['threads'];
        $results = [];

        foreach ($this->em->findAll($entityClass, [], ['id' => 'DESC']) as $entity) {
            foreach ($fields as $field) {
                if (mb_stripos((string)($entity->{$field} ?? ''), $query) === false) {
                    continue;
                }
                $results[] = get_object_vars($entity);
                break;
            }
            if (count($results) >= $limit) {
                break;
            }
        }

        return $results;
    }
}
