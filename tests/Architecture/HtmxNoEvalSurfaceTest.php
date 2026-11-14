<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class HtmxNoEvalSurfaceTest extends TestCase
{
    private const SCAN_ROOTS = ['app', 'themes'];
    private const EXTENSIONS = ['php', 'twig'];
    private const FORBIDDEN = '/\bhx-(?:on(?::|-)[\w:.-]*|confirm|vars|disable|ext|prompt)\b|\bhx-[a-z-]+\s*=\s*["\']\s*js:/i';

    public function testRenderersNeverEmitAttributesThatRequireUnsafeEval(): void
    {
        $violations = [];
        $base = dirname(__DIR__, 2);

        foreach (self::SCAN_ROOTS as $root) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base . '/' . $root, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (!$file->isFile() || !in_array(strtolower($file->getExtension()), self::EXTENSIONS, true)) {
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

