<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class TranslationUsageExistsTest extends TestCase
{
    public function testEveryLiteralTranslationKeyExistsInAllLocales(): void
    {
        $roots = ['app', 'bootstrap', 'config', 'database', 'routes', 'themes'];
        $keys = [];

        foreach ($roots as $root) {
            $directory = __DIR__ . '/../../' . $root;
            if (!is_dir($directory)) {
                continue;
            }

            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            foreach ($files as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $contents = (string)file_get_contents($file->getPathname());
                preg_match_all('/(?:__|trans|choice|->trans|->choice)\(\s*[\'\"]([a-z0-9_.-]+)[\'\"]/', $contents, $matches);
                $keys = array_merge($keys, $matches[1]);
            }
        }

        $keys = array_values(array_unique($keys));
        sort($keys);
        $missing = [];
        foreach (['en', 'tr', 'de'] as $locale) {
            $translator = new \App\I18n\Translator($locale, $locale);
            foreach ($keys as $key) {
                if (!$translator->has($key, $locale)) {
                    $missing[] = $locale . ':' . $key;
                }
            }
        }

        self::assertSame([], $missing);
    }
}
