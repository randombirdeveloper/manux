<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Console\Commands\GenerateApiDocsCommand;
use App\Console\Commands\MakePluginCommand;
use PHPUnit\Framework\TestCase;

final class Phase4ScenariosTest extends TestCase
{
    public function testGenerateApiDocsCreatesYamlAndJsonSpecs(): void
    {
        $command = new GenerateApiDocsCommand();
        ob_start();
        $code = $command->execute([]);
        $output = ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('[OK]', (string)$output);

        $yamlPath = __DIR__ . '/../../docs/openapi.yaml';
        $jsonPath = __DIR__ . '/../../public/openapi.json';

        self::assertFileExists($yamlPath);
        self::assertFileExists($jsonPath);

        $jsonContent = file_get_contents($jsonPath);
        self::assertNotEmpty($jsonContent);
        $data = json_decode((string)$jsonContent, true);
        self::assertIsArray($data);
        self::assertSame('3.0.0', $data['openapi']);
        self::assertArrayHasKey('/api/v3/threads', $data['paths']);
    }

    public function testMakePluginCommandScaffoldsPluginDirectoryStructure(): void
    {
        $pluginName = 'TestScaffold' . bin2hex(random_bytes(3));
        $command = new MakePluginCommand();

        ob_start();
        $code = $command->execute([$pluginName]);
        $output = ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('[OK]', (string)$output);

        $pluginDir = __DIR__ . '/../../app/Plugins/' . $pluginName;
        self::assertDirectoryExists($pluginDir);
        self::assertFileExists("{$pluginDir}/manifest.json");
        self::assertFileExists("{$pluginDir}/{$pluginName}.php");
        self::assertFileExists("{$pluginDir}/Controllers/{$pluginName}Controller.php");

        $manifest = json_decode((string)file_get_contents("{$pluginDir}/manifest.json"), true);
        self::assertIsArray($manifest);
        self::assertSame($pluginName, $manifest['name']);

        unlink("{$pluginDir}/Controllers/{$pluginName}Controller.php");
        rmdir("{$pluginDir}/Controllers");
        unlink("{$pluginDir}/manifest.json");
        unlink("{$pluginDir}/{$pluginName}.php");
        rmdir($pluginDir);
    }
}
