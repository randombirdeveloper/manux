<?php

declare(strict_types=1);

namespace App\Logging\handlers;

class JsonStreamHandler implements HandlerInterface
{
    private string $stream;

    public function __construct(string $stream = 'storage/logs/app.json')
    {
        $this->stream = $stream;
        $dir = dirname($this->stream);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    public function handle(string $level, string $message, array $context = []): void
    {
        $correlationId = $context['request_id'] ?? $context['correlation_id'] ?? null;
        unset($context['request_id']);

        $record = [
            'timestamp' => date('c'),
            'level' => strtoupper($level),
            'message' => $message,
            'service' => 'forumm',
            'correlation_id' => $correlationId,
            'context' => $context,
        ];

        $jsonLine = (string)json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        @file_put_contents($this->stream, $jsonLine, FILE_APPEND | LOCK_EX);
    }
}
