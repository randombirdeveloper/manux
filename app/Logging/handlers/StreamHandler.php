<?php

declare(strict_types=1);

namespace App\Logging\handlers;

class StreamHandler implements HandlerInterface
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

    public function __construct(string $stream = 'storage/logs/app.log', string $minLevel = 'debug')
    {
        $this->stream = $stream;
        $this->minLevelPriority = self::LEVEL_PRIORITIES[strtolower($minLevel)] ?? 100;
        $dir = dirname($this->stream);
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

        $timestamp = date('Y-m-d H:i:s');
        $safeLevel = str_replace(["\r", "\n"], '', strtoupper($level));
        $safeMessage = str_replace(["\r", "\n"], ' ', $message);
        $contextStr = !empty($context) ? ' ' . str_replace(["\r", "\n"], ' ', (string)json_encode($context, JSON_UNESCAPED_UNICODE)) : '';
        $logLine = sprintf("[%s] %s: %s%s%s", $timestamp, $safeLevel, $safeMessage, $contextStr, PHP_EOL);
        @file_put_contents($this->stream, $logLine, FILE_APPEND | LOCK_EX);
    }
}
