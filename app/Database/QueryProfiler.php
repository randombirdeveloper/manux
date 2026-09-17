<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use Throwable;

class QueryProfiler
{
    private static ?QueryProfiler $instance = null;
    private bool $enabled = false;
    private float $slowQueryThresholdMs = 50.0;
    private int $nPlusOneThreshold = 3;
    private array $queries = [];
    private ?PDO $attachedPdo = null;
    private bool $autoExplainSlowQueries = false;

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

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    public function setSlowThreshold(float $thresholdMs): void
    {
        $this->slowQueryThresholdMs = $thresholdMs;
    }

    public function getSlowThreshold(): float
    {
        return $this->slowQueryThresholdMs;
    }

    public function setNPlusOneThreshold(int $threshold): void
    {
        $this->nPlusOneThreshold = $threshold;
    }

    public function getNPlusOneThreshold(): int
    {
        return $this->nPlusOneThreshold;
    }

    public function setAutoExplainSlow(bool $enabled): void
    {
        $this->autoExplainSlowQueries = $enabled;
    }

    public function isAutoExplainSlow(): bool
    {
        return $this->autoExplainSlowQueries;
    }

    public function record(string $sql, float $durationMs, array $params = [], int $memoryDelta = 0, ?array $explainPlan = null): void
    {
        $normalized = $this->normalizeQuery($sql);
        $isSlow = $durationMs >= $this->slowQueryThresholdMs;

        if ($explainPlan === null && $isSlow && $this->autoExplainSlowQueries && $this->attachedPdo !== null) {
            $explainPlan = $this->explain($this->attachedPdo, $sql, $params);
        }

        if (count($this->queries) >= 500) {
            array_shift($this->queries);
        }

        $this->queries[] = [
            'sql' => $sql,
            'normalized' => $normalized,
            'duration_ms' => round($durationMs, 2),
            'params' => $this->sanitizeParams($params),
            'is_slow' => $isSlow,
            'memory_delta' => $memoryDelta,
            'explain' => $explainPlan,
            'timestamp' => microtime(true),
        ];
    }

    private function sanitizeParams(array $params): array
    {
        $sanitized = [];
        $sensitiveKeys = ['password', 'passwd', 'token', 'secret', 'key', 'credential', 'auth', 'remember_token'];
        foreach ($params as $k => $v) {
            $keyStr = strtolower((string)$k);
            $isSensitive = false;
            foreach ($sensitiveKeys as $sensitive) {
                if (str_contains($keyStr, $sensitive)) {
                    $isSensitive = true;
                    break;
                }
            }
            if ($isSensitive) {
                $sanitized[$k] = '[REDACTED]';
            } elseif (is_string($v) && strlen($v) > 255) {
                $sanitized[$k] = substr($v, 0, 255) . '...';
            } else {
                $sanitized[$k] = $v;
            }
        }
        return $sanitized;
    }

    public function getQueries(): array
    {
        return $this->queries;
    }

    public function getQueryCount(): int
    {
        return count($this->queries);
    }

    public function getTotalDuration(): float
    {
        $total = 0.0;
        foreach ($this->queries as $q) {
            $total += (float)$q['duration_ms'];
        }
        return round($total, 2);
    }

    public function getSlowQueries(?float $thresholdMs = null): array
    {
        $threshold = $thresholdMs ?? $this->slowQueryThresholdMs;
        $slow = [];
        foreach ($this->queries as $q) {
            if ((float)$q['duration_ms'] >= $threshold) {
                $slow[] = $q;
            }
        }
        return $slow;
    }

    public function detectNPlusOne(?int $threshold = null): array
    {
        $limit = $threshold ?? $this->nPlusOneThreshold;
        $grouped = [];

        foreach ($this->queries as $q) {
            $pattern = $q['normalized'];
            if (!isset($grouped[$pattern])) {
                $grouped[$pattern] = [
                    'pattern' => $pattern,
                    'count' => 0,
                    'total_duration_ms' => 0.0,
                    'sample_query' => $q['sql'],
                    'is_n_plus_one' => false,
                ];
            }
            $grouped[$pattern]['count']++;
            $grouped[$pattern]['total_duration_ms'] += (float)$q['duration_ms'];
        }

        $detected = [];
        foreach ($grouped as $item) {
            if ($item['count'] >= $limit) {
                $item['total_duration_ms'] = round($item['total_duration_ms'], 2);
                $item['is_n_plus_one'] = true;
                $detected[] = $item;
            }
        }

        return $detected;
    }

    public function normalizeQuery(string $sql): string
    {
        $normalized = (string)preg_replace('/\'[^\']*\'/', '?', $sql);
        $normalized = (string)preg_replace('/"[^"]*"/', '?', $normalized);
        $normalized = (string)preg_replace('/\bIN\s*\([^)]+\)/i', 'IN (?)', $normalized);
        $normalized = (string)preg_replace('/\b\d+\b/', '?', $normalized);
        $normalized = (string)preg_replace('/:\w+/', '?', $normalized);
        $normalized = (string)preg_replace('/\s+/', ' ', $normalized);
        return trim($normalized);
    }

    public function explain(PDO $pdo, string $sql, array $params = []): ?array
    {
        $trimmed = trim($sql);
        if (!str_starts_with(strtoupper($trimmed), 'SELECT')) {
            return null;
        }

        $wasEnabled = $this->enabled;
        $this->enabled = false;

        try {
            $stmt = $pdo->prepare("EXPLAIN {$trimmed}");
            if ($stmt === false) {
                $this->enabled = $wasEnabled;
                return null;
            }
            $stmt->execute($params);
            $plan = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $this->enabled = $wasEnabled;
            return $plan;
        } catch (Throwable $e) {
            $this->enabled = $wasEnabled;
            if (function_exists('app') && app()->has(\Psr\Log\LoggerInterface::class)) {
                app(\Psr\Log\LoggerInterface::class)->debug($e->getMessage(), ['exception' => $e::class]);
            }
            return null;
        }
    }

    public function getGroupedQueries(): array
    {
        $grouped = [];

        foreach ($this->queries as $q) {
            $pattern = $q['normalized'];
            if (!isset($grouped[$pattern])) {
                $grouped[$pattern] = [
                    'pattern' => $pattern,
                    'count' => 0,
                    'total_duration_ms' => 0.0,
                    'min_duration_ms' => (float)$q['duration_ms'],
                    'max_duration_ms' => (float)$q['duration_ms'],
                    'avg_duration_ms' => 0.0,
                    'total_memory_delta' => 0,
                    'sample_query' => $q['sql'],
                    'sample_params' => $q['params'],
                    'slow_count' => 0,
                ];
            }

            $grouped[$pattern]['count']++;
            $grouped[$pattern]['total_duration_ms'] += (float)$q['duration_ms'];
            $grouped[$pattern]['min_duration_ms'] = min($grouped[$pattern]['min_duration_ms'], (float)$q['duration_ms']);
            $grouped[$pattern]['max_duration_ms'] = max($grouped[$pattern]['max_duration_ms'], (float)$q['duration_ms']);
            $grouped[$pattern]['total_memory_delta'] += (int)($q['memory_delta'] ?? 0);
            if (!empty($q['is_slow'])) {
                $grouped[$pattern]['slow_count']++;
            }
        }

        foreach ($grouped as &$item) {
            $item['total_duration_ms'] = round($item['total_duration_ms'], 2);
            $item['avg_duration_ms'] = round($item['total_duration_ms'] / $item['count'], 2);
        }
        unset($item);

        return array_values($grouped);
    }

    public function attach(PDO $pdo): void
    {
        $this->attachedPdo = $pdo;
        try {
            $pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, [ProfilingPdoStatement::class]);
        } catch (Throwable $e) {
            if (function_exists('app') && app()->has(\Psr\Log\LoggerInterface::class)) {
                app(\Psr\Log\LoggerInterface::class)->debug($e->getMessage(), ['exception' => $e::class]);
            }
        }
    }

    public function reset(): void
    {
        $this->queries = [];
        $this->attachedPdo = null;
    }

    public function getSummary(): array
    {
        $totalMemory = 0;
        foreach ($this->queries as $q) {
            $totalMemory += (int)($q['memory_delta'] ?? 0);
        }

        return [
            'query_count' => $this->getQueryCount(),
            'total_duration_ms' => $this->getTotalDuration(),
            'slow_query_count' => count($this->getSlowQueries()),
            'n_plus_one_count' => count($this->detectNPlusOne()),
            'total_memory_delta' => $totalMemory,
        ];
    }
}
