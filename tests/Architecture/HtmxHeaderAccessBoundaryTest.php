<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class HtmxHeaderAccessBoundaryTest extends TestCase
{
    private const ALLOWED_FILES = [
        'Domain/Enums/HtmxHeader.php',
        'Domain/Enums/HttpHeader.php',
    ];

    public function testApplicationCodeNeverReadsRawHtmxHeadersOrLegacyAttributes(): void
    {
        $violations = [];
        $root = dirname(__DIR__, 2) . '/app';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php' || $this->isAllowed($file->getPathname(), $root)) {
                continue;
            }

            $contents = (string)file_get_contents($file->getPathname());
            if (preg_match('/[\'"]HX-[A-Za-z-]+[\'"]|[\'"]is_(?:htmx|boosted|history_restore)[\'"]|[\'"]X-View-Kind[\'"]/', $contents) === 1) {
                $violations[] = $file->getPathname();
            }
        }

        self::assertSame([], $violations);
    }

    private function isAllowed(string $path, string $root): bool
    {
        $relative = ltrim(str_replace('\\', '/', substr($path, strlen($root))), '/');

        return in_array($relative, self::ALLOWED_FILES, true);
    }
}

