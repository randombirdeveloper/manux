<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Console\Commands\RoutesVerifyCommand;
use App\Core\Path;
use App\Core\Routing\Export\E2EManifestExporter;
use App\Core\Routing\Export\OpenApiExporter;
use App\Core\Routing\Export\PermissionMatrixExporter;
use App\Core\Routing\RouteCatalog;
use PHPUnit\Framework\TestCase;

final class RouteCatalogDriftTest extends TestCase
{
    public function testRoutesManifestParityWithRouteCatalog(): void
    {
        $manifestPath = Path::base('routes.manifest.json');
        self::assertFileExists($manifestPath);

        $catalog = RouteCatalog::getDefaultInstance();
        $catalog->ensureLoaded();

        $exporter = new E2EManifestExporter();
        $inMemory = $exporter->export($catalog);

        $onDisk = json_decode((string)file_get_contents($manifestPath), true);
        self::assertIsArray($onDisk);
        self::assertSame($inMemory['total_routes'], $onDisk['total_routes'] ?? 0);
        self::assertSame($inMemory['routes'], $onDisk['routes'] ?? []);
    }

    public function testOpenApiYamlParityWithRouteCatalog(): void
    {
        $yamlPath = Path::base('docs/openapi.yaml');
        self::assertFileExists($yamlPath);

        $catalog = RouteCatalog::getDefaultInstance();
        $catalog->ensureLoaded();

        $exporter = new OpenApiExporter();
        $inMemoryYaml = $exporter->toYaml($catalog);

        $onDiskYaml = (string)file_get_contents($yamlPath);
        self::assertSame(trim($inMemoryYaml), trim($onDiskYaml));
    }

    public function testPermissionMatrixParityWithRouteCatalog(): void
    {
        $matrixPath = Path::base('docs/permission-matrix.json');
        self::assertFileExists($matrixPath);

        $catalog = RouteCatalog::getDefaultInstance();
        $catalog->ensureLoaded();

        $exporter = new PermissionMatrixExporter();
        $inMemory = $exporter->export($catalog);

        $onDisk = json_decode((string)file_get_contents($matrixPath), true);
        self::assertIsArray($onDisk);
        self::assertSame($inMemory['total_permissions'], $onDisk['total_permissions'] ?? 0);
        self::assertSame($inMemory['permissions'], $onDisk['permissions'] ?? []);
        self::assertSame($inMemory['unprotected_routes'], $onDisk['unprotected_routes'] ?? []);
    }

    public function testRoutesVerifyCommandReportsSuccess(): void
    {
        $command = new RoutesVerifyCommand();
        ob_start();
        $exitCode = $command->execute([]);
        $output = ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertNotEmpty($output);
    }
}
