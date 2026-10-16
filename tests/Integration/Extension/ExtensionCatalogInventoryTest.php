<?php

declare(strict_types=1);

namespace Tests\Integration\Extension;

use App\Adapters\Extension\ExtensionSourceFactory;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Engine\ExtensionCatalog;
use Framework\Engine\ManifestDiscoveryService;
use Framework\Engine\ManifestValidator;
use PHPUnit\Framework\TestCase;

final class ExtensionCatalogInventoryTest extends TestCase
{
    public function testManifestDiscoveryDiscoversAll102UnifiedPackages(): void
    {
        $sources = (new ExtensionSourceFactory())->createSources();
        $discovery = new ManifestDiscoveryService($sources);
        $manifests = $discovery->discover();

        self::assertCount(102, $manifests, 'Catalog must discover all 102 unified packages.');

        $catalog = new ExtensionCatalog();
        $validator = new ManifestValidator(null, true, true);

        $types = [];
        foreach ($manifests as $manifest) {
            self::assertInstanceOf(ExtensionManifest::class, $manifest);
            self::assertSame('4.0', $manifest->getContractVersion());
            self::assertMatchesRegularExpression('/^[a-z][a-z0-9_]*$/', $manifest->getId());
            self::assertNotEmpty($manifest->getName());
            self::assertNotEmpty($manifest->getVersion());

            $manifestPath = $manifest->getBasePath() . DIRECTORY_SEPARATOR . 'extension.json';
            $raw = json_decode((string)file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
            ManifestValidator::validateRawManifest($raw);

            $validator->validate($manifest);
            $catalog->add($manifest);

            $type = $manifest->getType()->value;
            $types[$type] = ($types[$type] ?? 0) + 1;
        }

        self::assertSame(102, $catalog->count());
        self::assertArrayHasKey('plugin', $types);
        self::assertArrayHasKey('theme', $types);
        self::assertArrayHasKey('module', $types);
        self::assertArrayHasKey('platform', $types);
        self::assertSame(3, $types['theme']);
    }

    public function testCatalogHasNoDuplicateIds(): void
    {
        $sources = (new ExtensionSourceFactory())->createSources();
        $discovery = new ManifestDiscoveryService($sources);
        $manifests = $discovery->discover();

        $ids = [];
        foreach ($manifests as $manifest) {
            $id = $manifest->getId();
            self::assertArrayNotHasKey($id, $ids, "Duplicate extension ID found: {$id}");
            $ids[$id] = true;
        }

        self::assertCount(102, $ids);
    }
}
