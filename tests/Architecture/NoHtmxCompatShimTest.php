<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class NoHtmxCompatShimTest extends TestCase
{
    private const SCAN_ROOTS = ['app', 'themes', 'resources/assets/js', 'config'];
    private const EXTENSIONS = ['php', 'js', 'mjs', 'twig', 'json'];
    private const FORBIDDEN = '/htmx-2-compat|hx-compat|implicitInheritance|idiomorph|head-support|hx-history-cache|htmx:(?:afterSwap|beforeSwap|beforeRequest|afterRequest|afterSettle|afterOnLoad|beforeOnLoad|beforeSend|configRequest|historyRestore|beforeHistorySave|beforeCleanupElement|responseError|sendError|swapError|timeout|addingHeadElement|removingHeadElement|load)\b/';

    public function testNoCompatibilityShimOrLegacyHtmxVocabularyRemains(): void
    {
        $violations = [];
        $base = dirname(__DIR__, 2);

        foreach (self::SCAN_ROOTS as $root) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base . '/' . $root, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file->isFile() || !in_array(strtolower($file->getExtension()), self::EXTENSIONS, true)) {
                    continue;
                }
                if (str_contains(str_replace('\\', '/', $file->getPathname()), '/node_modules/')) {
                    continue;
                }
                if (preg_match(self::FORBIDDEN, (string)file_get_contents($file->getPathname()), $match) === 1) {
                    $violations[] = $file->getPathname() . ' => ' . $match[0];
                }
            }
        }

        self::assertSame([], $violations);
    }
}

