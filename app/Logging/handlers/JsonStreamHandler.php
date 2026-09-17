<?php

declare(strict_types=1);

namespace App\Logging\handlers;

class JsonStreamHandler implements HandlerInterface
{
    private const LEVEL_PRIORITIES = [
        'debug' => 100,
        'info' => 200,
        'notice' => 250,
        'warning' => 300,
        'error' => 400,
        'critical' => 500,
        'alert' => 550,
        'emergency' => 600,
    ];

    private string $stream;
    private int $minLevelPriority;
    private bool $rotateDaily;

    public function __construct(
        string $stream = 'storage/logs/app.json',
        string $minLevel = 'debug',
        bool $rotateDaily = false
    ) {
        $this->stream = $stream;
        $this->minLevelPriority = self::LEVEL_PRIORITIES[strtolower($minLevel)] ?? 100;
        $this->rotateDaily = $rotateDaily;

        $dir = dirname($this->resolveStreamPath());
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    public function handle(string $level, string $message, array $context = []): void
    {
        $priority = self::LEVEL_PRIORITIES[strtolower($level)] ?? 100;
        if ($priority < $this->minLevelPriority) {
            return;
        }

        $traceId = $context['trace_id'] ?? null;
        $correlationId = $context['request_id'] ?? $context['correlation_id'] ?? $traceId;
        $tenantId = $context['tenant_id'] ?? null;
        unset($context['request_id'], $context['trace_id']);

        $record = [
            'timestamp' => date('c'),
            'level' => strtoupper($level),
            'message' => $message,
            'service' => 'forumm',
            'trace_id' => $traceId,
            'correlation_id' => $correlationId,
            'tenant_id' => $tenantId,
            'context' => $context,
        ];

        $jsonLine = (string)json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        @file_put_contents($this->resolveStreamPath(), $jsonLine, FILE_APPEND | LOCK_EX);
    }

    public function getStream(): string
    {
        return $this->resolveStreamPath();
    }

    private function resolveStreamPath(): string
    {
        if (str_contains($this->stream, '{date}')) {
            return str_replace('{date}', date('Y-m-d'), $this->stream);
        }

        if ($this->rotateDaily) {
            $info = pathinfo($this->stream);
            $dir = $info['dirname'] ?? '.';
            $filename = $info['filename'] ?? 'app';
            $ext = isset($info['extension']) ? '.' . $info['extension'] : '.json';
            return $dir . '/' . $filename . '-' . date('Y-m-d') . $ext;
        }

        return $this->stream;
    }
}
