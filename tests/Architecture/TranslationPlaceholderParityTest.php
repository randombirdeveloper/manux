<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class TranslationPlaceholderParityTest extends TestCase
{
    public function testTranslationPlaceholdersMatchAcrossLocales(): void
    {
        $catalogs = [];

        foreach (['en', 'tr', 'de'] as $locale) {
            $catalogs[$locale] = $this->catalog(__DIR__ . '/../../lang/' . $locale);
        }

        $violations = [];
        foreach ($catalogs['en'] as $key => $value) {
            $expected = $this->placeholders($value);
            foreach (['tr', 'de'] as $locale) {
                $actual = $this->placeholders((string)($catalogs[$locale][$key] ?? ''));
                if ($actual !== $expected) {
                    $violations[] = $locale . ':' . $key;
                }
            }
        }

        self::assertSame([], $violations);
    }

    private function catalog(string $directory): array
    {
        $catalog = [];
        foreach (glob($directory . '/*.php') ?: [] as $file) {
            $this->flatten(\App\Core\FileLoader::load($file), pathinfo($file, PATHINFO_FILENAME), $catalog);
        }

        ksort($catalog);
        return $catalog;
    }

    private function flatten(array $values, string $prefix, array &$catalog): void
    {
        foreach ($values as $key => $value) {
            $path = $prefix . '.' . $key;
            if (is_array($value)) {
                $this->flatten($value, $path, $catalog);
                continue;
            }

            $catalog[$path] = (string)$value;
        }
    }

    private function placeholders(string $value): array
    {
        preg_match_all('/(?::|\{)([A-Za-z_][A-Za-z0-9_]*)\}?/', $value, $matches);
        $placeholders = array_values(array_unique($matches[1]));
        sort($placeholders);
        return $placeholders;
    }
}
