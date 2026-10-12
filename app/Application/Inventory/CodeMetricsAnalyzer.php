<?php

declare(strict_types=1);

namespace App\Application\Inventory;

final class CodeMetricsAnalyzer
{
    public function __construct(
        private readonly string $rootDir,
        private readonly int $lineThreshold = 300
    ) {
    }

    public function analyze(): array
    {
        $scanDirs = [
            $this->rootDir . '/app',
            $this->rootDir . '/framework',
            $this->rootDir . '/routes',
            $this->rootDir . '/config',
        ];

        $filesScanned = 0;
        $totalLines = 0;
        $backlog = [];

        foreach ($scanDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $this->scanDirectory($dir, $filesScanned, $totalLines, $backlog);
        }

        usort($backlog, static fn (array $a, array $b): int => $b['line_count'] <=> $a['line_count']);

        return [
            'threshold' => $this->lineThreshold,
            'files_scanned' => $filesScanned,
            'total_lines' => $totalLines,
            'backlog_count' => count($backlog),
            'backlog' => $backlog,
        ];
    }

    private function scanDirectory(
        string $dir,
        int &$filesScanned,
        int &$totalLines,
        array &$backlog
    ): void {
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->scanDirectory($path, $filesScanned, $totalLines, $backlog);
                continue;
            }
            if (pathinfo($path, PATHINFO_EXTENSION) !== 'php') {
                continue;
            }

            $lineCount = $this->countLines($path);
            $filesScanned++;
            $totalLines += $lineCount;

            if ($lineCount > $this->lineThreshold) {
                $backlog[] = [
                    'file' => str_replace($this->rootDir . '/', '', $path),
                    'line_count' => $lineCount,
                    'excess_lines' => $lineCount - $this->lineThreshold,
                ];
            }
        }
    }

    private function countLines(string $filePath): int
    {
        $file = fopen($filePath, 'r');
        if (!$file) {
            return 0;
        }

        $lines = 0;
        while (!feof($file)) {
            $buffer = fgets($file);
            if ($buffer !== false) {
                $lines++;
            }
        }
        fclose($file);

        return $lines;
    }
}
