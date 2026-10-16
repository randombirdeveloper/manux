<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class NoDynamicStyleTest extends TestCase
{
    public function testFirstPartyJsDoesNotUseEvalOrUnsafeScriptInjection(): void
    {
        $rootDir = dirname(__DIR__, 2);
        $scanDirs = [
            $rootDir . '/themes/default/assets/js',
            $rootDir . '/resources/assets/js',
        ];

        $violations = [];
        $dangerousPatterns = [
            '/\beval\s*\(/i' => 'eval() execution',
            '/\bnew\s+Function\s*\(/i' => 'new Function() constructor',
            '/\bdocument\.write\s*\(/i' => 'document.write() injection',
        ];

        foreach ($scanDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'js') {
                    continue;
                }

                $content = file_get_contents($file->getPathname());
                if ($content === false) {
                    continue;
                }

                $relativePath = str_replace($rootDir . '/', '', $file->getPathname());

                foreach ($dangerousPatterns as $pattern => $description) {
                    if (preg_match($pattern, $content)) {
                        $violations[] = sprintf('%s contains prohibited %s', $relativePath, $description);
                    }
                }
            }
        }

        self::assertSame([], $violations, 'First-party JS must not violate CSP by using eval, new Function, or document.write.');
    }

    public function testViewTemplatesDoNotContainRawInlineScriptTagsWithoutSafeContext(): void
    {
        $rootDir = dirname(__DIR__, 2);
        $scanDir = $rootDir . '/themes/default';

        $violations = [];

        if (!is_dir($scanDir)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($scanDir));
        foreach ($iterator as $file) {
            if (!$file->isFile() || !in_array($file->getExtension(), ['php', 'twig'], true)) {
                continue;
            }

            $content = file_get_contents($file->getPathname());
            if ($content === false) {
                continue;
            }

            $relativePath = str_replace($rootDir . '/', '', $file->getPathname());

            if (preg_match('/<script\b(?![^>]*\bsrc=)(?![^>]*type=["\']application\/json["\'])[^>]*>(?![\s\S]*<\/script>)/i', $content)) {
                $violations[] = sprintf('%s contains unmanaged inline script tag', $relativePath);
            }
        }

        self::assertSame([], $violations, 'All template scripts must be externalized or JSON data containers.');
    }
}
