<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ImageDimensionContractTest extends TestCase
{
    public function testThemeImgTagsHaveAltAttributes(): void
    {
        $themeDir = dirname(__DIR__, 2) . '/themes/default';
        self::assertDirectoryExists($themeDir);

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($themeDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        $violations = [];

        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }

            $ext = strtolower($file->getExtension());
            if ($ext !== 'php' && $ext !== 'twig' && $ext !== 'js') {
                continue;
            }

            $content = (string)file_get_contents($file->getPathname());
            if (!str_contains($content, '<img')) {
                continue;
            }

            $cleanContent = (string)preg_replace('/(?:<\?(?:php|=)[\s\S]*?\?>|\{\{[\s\S]*?\}\}|\{%[\s\S]*?%\})/i', '""', $content);

            preg_match_all('/<img\s+[^>]*>/i', $cleanContent, $matches);
            foreach ($matches[0] as $imgTag) {
                if (!preg_match('/\salt\s*=/i', $imgTag)) {
                    $relPath = str_replace('\\', '/', substr($file->getPathname(), strlen($themeDir) + 1));
                    $violations[] = "{$relPath}: {$imgTag}";
                }
            }
        }

        self::assertEmpty($violations, 'Found <img> tags without alt attribute: ' . implode(PHP_EOL, $violations));
    }
}
