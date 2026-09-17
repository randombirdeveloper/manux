<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

final class HreflangParityTest extends TestCase
{
    public function testRouteDictionaryHasParityAcrossAllSupportedLocales(): void
    {
        $locales = ['en', 'tr', 'de'];
        $dictionaries = [];

        foreach ($locales as $locale) {
            $path = dirname(__DIR__, 2) . '/lang/' . $locale . '/routes.php';
            self::assertFileExists($path);
            $data = \App\Core\FileLoader::load($path);
            self::assertIsArray($data);
            $dictionaries[$locale] = $data;
        }

        $allKeys = array_keys($dictionaries['en']);
        foreach ($allKeys as $key) {
            foreach ($locales as $locale) {
                self::assertArrayHasKey(
                    $key,
                    $dictionaries[$locale],
                    "Route key '{$key}' must exist in {$locale}/routes.php"
                );
                self::assertIsString(
                    $dictionaries[$locale][$key],
                    "Route key '{$key}' in {$locale} must be a string"
                );
            }
        }
    }

    public function testFeedRoutesHaveParityAcrossLocales(): void
    {
        $locales = ['en', 'tr', 'de'];
        $feedKeys = ['feed', 'feed_category', 'feed_thread'];

        foreach ($locales as $locale) {
            $routes = \App\Core\FileLoader::load(dirname(__DIR__, 2) . '/lang/' . $locale . '/routes.php');
            foreach ($feedKeys as $feedKey) {
                self::assertArrayHasKey($feedKey, $routes);
                self::assertStringStartsWith(route_path('feed.index'), $routes[$feedKey]);
            }
        }
    }
}
