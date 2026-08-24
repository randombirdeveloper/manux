<?php

declare(strict_types=1);

namespace App\Logging\handlers;

class StreamHandler implements HandlerInterface
{
    private string $stream;

    public function __construct(string $stream = 'storage/logs/app.log')
    {
        $this->stream = $stream;
        $dir = dirname($this->stream);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    public function handle(string $level, string $message, array $context = []): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logLine = sprintf("[%s] %s: %s%s%s", $timestamp, strtoupper($level), $message, $contextStr, PHP_EOL);
        @file_put_contents($this->stream, $logLine, FILE_APPEND | LOCK_EX);
    }
}

