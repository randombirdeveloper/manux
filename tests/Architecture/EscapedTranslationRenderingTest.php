<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class EscapedTranslationRenderingTest extends TestCase
{
    public function testTemplateTranslationOutputIsEscaped(): void
    {
        $violations = [];
        $directory = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../../themes'));
        foreach ($directory as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = (string)file_get_contents($file->getPathname());
            if (preg_match('/<\?=\s*(?:__|\$translator->trans)\s*\(/', $contents) === 1) {
                $violations[] = $file->getPathname();
            }
        }

        self::assertSame([], $violations);
    }
}
