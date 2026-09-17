<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Core\I18n\TranslationSourceRegistry;
use App\Core\Routing\RouteCatalog;
use PHPUnit\Framework\TestCase;

final class FeatureSnapshotParityTest extends TestCase
{
    public function testRouteCatalogMatchesSnapshot(): void
    {
        $snapshotFile = dirname(__DIR__) . '/Fixtures/snapshots/route_snapshot.json';
        self::assertFileExists($snapshotFile);
        $expected = json_decode(file_get_contents($snapshotFile), true);

        RouteCatalog::getDefaultInstance()->reset();
        $actual = RouteCatalog::getDefaultInstance()->toArray();
        ksort($actual);

        if (getenv('UPDATE_SNAPSHOTS') === 'true') {
            file_put_contents($snapshotFile, json_encode($actual, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
            $expected = $actual;
        }

        self::assertSame(count($expected), count($actual), 'Route count must match snapshot');
        self::assertEquals($expected, $actual, 'Route definitions must match snapshot');
    }

    public function testResolvedUrlsMatchSnapshot(): void
    {
        $snapshotFile = dirname(__DIR__) . '/Fixtures/snapshots/url_snapshot.json';
        self::assertFileExists($snapshotFile);
        $expected = json_decode(file_get_contents($snapshotFile), true);

        RouteCatalog::getDefaultInstance()->reset();
        $routes = RouteCatalog::getDefaultInstance()->toArray();
        ksort($routes);

        $actual = [];
        foreach ($routes as $name => $def) {
            foreach (['en', 'tr', 'de'] as $loc) {
                $actual[$name][$loc] = route($name, [], $loc);
            }
        }
        ksort($actual);

        if (getenv('UPDATE_SNAPSHOTS') === 'true') {
            file_put_contents($snapshotFile, json_encode($actual, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
            $expected = $actual;
        }

        self::assertEquals($expected, $actual, 'Resolved URLs must match snapshot');
    }

    public function testTranslationCatalogsMatchSnapshot(): void
    {
        $snapshotFile = dirname(__DIR__) . '/Fixtures/snapshots/translation_snapshot.json';
        self::assertFileExists($snapshotFile);
        $expected = json_decode(file_get_contents($snapshotFile), true);

        \App\Core\Features\FeatureRegistry::getDefaultInstance()->reset();
        TranslationSourceRegistry::getDefaultInstance()->reset();
        $reg = TranslationSourceRegistry::getDefaultInstance();

        $actual = [];
        foreach (['en', 'tr', 'de'] as $loc) {
            $all = $reg->all($loc);
            ksort($all);
            $actual[$loc] = $all;
        }

        if (getenv('UPDATE_SNAPSHOTS') === 'true') {
            file_put_contents($snapshotFile, json_encode($actual, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
            $expected = $actual;
        }

        self::assertEquals($expected, $actual, 'Translation catalogs must match snapshot');
    }
}
