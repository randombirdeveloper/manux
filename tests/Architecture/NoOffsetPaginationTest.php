<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class NoOffsetPaginationTest extends TestCase
{
    private const CRITICAL_TABLES = [
        'posts',
        'threads',
        'notifications',
        'audit_logs',
        'activity_logs',
        'outbox_messages',
        'feed_session_items',
        'conversation_messages',
    ];

    public function testCriticalTablesDoNotUseOffsetPaginationInQueries(): void
    {
        $rootDir = dirname(__DIR__, 2);
        $scanDirs = [
            $rootDir . '/app/Modules',
            $rootDir . '/app/Application',
            $rootDir . '/app/Infrastructure',
            $rootDir . '/app/Database',
        ];

        $violations = [];

        foreach ($scanDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $content = file_get_contents($file->getPathname());
                if ($content === false) {
                    continue;
                }

                $relativePath = str_replace($rootDir . '/', '', $file->getPathname());

                if (str_contains($relativePath, 'Tests/') || str_contains($relativePath, 'Migration')) {
                    continue;
                }

                foreach (self::CRITICAL_TABLES as $table) {
                    if (!preg_match('/\b' . preg_quote($table, '/') . '\b/i', $content)) {
                        continue;
                    }

                    if (preg_match('/\bOFFSET\s+[:\?\d\$]+/i', $content, $matches)) {
                        $violations[] = sprintf(
                            '%s references table "%s" with prohibited OFFSET clause: %s',
                            $relativePath,
                            $table,
                            $matches[0]
                        );
                    }
                }
            }
        }

        self::assertSame([], $violations, 'Critical high-scale tables must use Keyset/Cursor pagination instead of OFFSET.');
    }
}
