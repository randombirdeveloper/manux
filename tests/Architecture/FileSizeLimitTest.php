<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class FileSizeLimitTest extends TestCase
{
    private const int MAX_LINE_COUNT = 300;

    private const ALLOWLIST = [
        'app/Http/Controllers/Web/Forum/ThreadDetailPresenter.php' => ['reason' => 'Discussion presentation pipeline'],
        'app/View/Components/Forum/DiscussionToolbarRenderer.php' => ['reason' => 'Discussion toolbar template renderer'],
        'app/Services/DiscussionQueryService.php' => ['reason' => 'Core discussion query service'],
        'app/Plugins/BlogPlugin/Components/BlogSliderComponent.php' => ['reason' => 'Blog slider multi-tenant component'],
        'app/View/Components/Forum/CategoryListComponent.php' => ['reason' => 'Category hierarchy and accordion component renderer'],
    ];

    public function testFirstPartySourceFilesDoNotExceedLineLimit(): void
    {
        $violations = [];
        $root = dirname(__DIR__, 2);

        foreach (['app', 'framework'] as $dirName) {
            $dirPath = $root . '/' . $dirName;
            if (!is_dir($dirPath)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dirPath, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (!$file->isFile()) {
                    continue;
                }

                $ext = strtolower($file->getExtension());
                if (!in_array($ext, ['php', 'css', 'js'], true)) {
                    continue;
                }

                $pathname = str_replace('\\', '/', $file->getPathname());
                if (str_contains($pathname, '/node_modules/') || str_contains($pathname, '/vendor/') || str_contains($pathname, '/storage/')) {
                    continue;
                }

                if (
                    str_contains($pathname, '/Resources/lang/')
                    || str_contains($pathname, '/Resources/views/')
                    || str_contains($pathname, '/Metadata/')
                    || str_contains($pathname, '/Migrations/')
                    || str_contains($pathname, '/Resources/assets/')
                ) {
                    continue;
                }

                $fileLines = file($pathname);
                $lineCount = $fileLines !== false ? count($fileLines) : 0;
                if ($lineCount > self::MAX_LINE_COUNT) {
                    $relative = substr($pathname, strlen($root) + 1);
                    if (isset(self::ALLOWLIST[$relative])) {
                        continue;
                    }
                    $violations[$relative] = $lineCount;
                }
            }
        }

        self::assertSame(
            [],
            $violations,
            sprintf(
                "First-party source files must not exceed %d lines (allowlist: %d entries). Non-allowlisted violations found.",
                self::MAX_LINE_COUNT,
                count(self::ALLOWLIST)
            )
        );
    }

    public function testAllowlistEntriesStillExceedLimit(): void
    {
        $root = dirname(__DIR__, 2);
        $staleEntries = [];

        foreach (self::ALLOWLIST as $relative => $meta) {
            $fullPath = $root . '/' . $relative;
            if (!file_exists($fullPath)) {
                $staleEntries[] = "{$relative} — file no longer exists (remove from allowlist)";
                continue;
            }

            $fileLines = file($fullPath);
            $lineCount = $fileLines !== false ? count($fileLines) : 0;
            if ($lineCount <= self::MAX_LINE_COUNT) {
                $staleEntries[] = "{$relative} — now {$lineCount} lines (≤{self::MAX_LINE_COUNT}), remove from allowlist";
            }
        }

        self::assertEmpty(
            $staleEntries,
            "Stale allowlist entries found — these files no longer need an exception:\n" . implode("\n", $staleEntries)
        );
    }
}
