<?php

declare(strict_types=1);

namespace App\Cache;

use App\Database\Connection;
use PDO;

final class CounterCacheManager
{
    private array $buffer = [];
    private static ?self $instance = null;

    public function __construct(
        private readonly ?Connection $connection = null,
        private readonly ?Cache $cache = null
    ) {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function setInstance(?self $instance): void
    {
        self::$instance = $instance;
    }

    public function increment(string $entityType, int|string $entityId, int $step = 1): int
    {
        $key = (string)$entityId;
        if (!isset($this->buffer[$entityType])) {
            $this->buffer[$entityType] = [];
        }

        if (!isset($this->buffer[$entityType][$key])) {
            $this->buffer[$entityType][$key] = 0;
        }

        $this->buffer[$entityType][$key] += $step;

        return $this->buffer[$entityType][$key];
    }

    public function getPendingCount(string $entityType, int|string $entityId): int
    {
        $key = (string)$entityId;
        return $this->buffer[$entityType][$key] ?? 0;
    }

    public function getPendingBuffer(): array
    {
        return $this->buffer;
    }

    public function reset(string $entityType, int|string $entityId): void
    {
        $key = (string)$entityId;
        unset($this->buffer[$entityType][$key]);
        if (empty($this->buffer[$entityType])) {
            unset($this->buffer[$entityType]);
        }
    }

    public function clear(): void
    {
        $this->buffer = [];
    }

    public function flush(callable $persister): int
    {
        $flushedCount = 0;
        foreach ($this->buffer as $entityType => $entries) {
            foreach ($entries as $entityId => $delta) {
                $intDelta = (int)$delta;
                if ($intDelta !== 0) {
                    $persister($entityType, $entityId, $intDelta);
                    $flushedCount += (int)abs($intDelta);
                }
            }
        }

        $this->clear();
        return $flushedCount;
    }

    public function flushToDatabase(?Connection $connection = null): int
    {
        $conn = $connection ?? $this->connection ?? Connection::getSharedInstance();
        if ($conn === null) {
            return 0;
        }

        $tableColumnMap = [
            'thread_views' => ['table' => 'threads', 'column' => 'views', 'key' => 'id'],
            'thread_posts' => ['table' => 'threads', 'column' => 'reply_count', 'key' => 'id'],
            'category_threads' => ['table' => 'categories', 'column' => 'threads_count', 'key' => 'id'],
            'category_posts' => ['table' => 'categories', 'column' => 'posts_count', 'key' => 'id'],
        ];

        $totalFlushed = 0;

        foreach ($this->buffer as $entityType => $entries) {
            if (!isset($tableColumnMap[$entityType])) {
                continue;
            }

            $meta = $tableColumnMap[$entityType];
            $table = $meta['table'];
            $column = $meta['column'];
            $keyCol = $meta['key'];

            foreach ($entries as $entityId => $delta) {
                $intDelta = (int)$delta;
                if ($intDelta > 0) {
                    (new \App\Database\Query\QueryBuilder($conn))
                        ->table($table)
                        ->where($keyCol, $entityId)
                        ->increment($column, $intDelta);
                    $totalFlushed += $intDelta;
                } elseif ($intDelta < 0) {
                    $absDelta = (int)abs($intDelta);
                    (new \App\Database\Query\QueryBuilder($conn))
                        ->table($table)
                        ->where($keyCol, $entityId)
                        ->decrement($column, $absDelta);
                    $totalFlushed += $absDelta;
                }
            }
        }

        $this->clear();
        return $totalFlushed;
    }
}
