<?php

declare(strict_types=1);

namespace App\Application\Admin\Logs;

final class LogReaderService
{
    private string $logPath;

    public function __construct(?string $logPath = null)
    {
        $this->logPath = $logPath ?? (dirname(__DIR__, 4) . '/storage/logs/app.log');
    }

    public function getRecentLines(int $limit = 100): array
    {
        if (!file_exists($this->logPath)) {
            return [];
        }

        $lines = (array)file($this->logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        return array_slice($lines, -$limit);
    }

    public function getFullContent(): string
    {
        if (!file_exists($this->logPath)) {
            return '';
        }

        return (string)file_get_contents($this->logPath);
    }
}
