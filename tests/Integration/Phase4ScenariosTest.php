<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Console\Commands\Extension\ExtensionMakeCommand;
use App\Console\Commands\GenerateApiDocsCommand;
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
        self::assertSame('3.0.3', $data['openapi']);
        self::assertArrayHasKey('/api/v1/threads', $data['paths']);
    }

    public function testMakeExtensionCommandScaffoldsDirectoryStructure(): void
    {
        $extName = 'TestScaffold' . bin2hex(random_bytes(3));
        $snakeId = strtolower((string)preg_replace('/([a-z])([A-Z])/', '$1_$2', $extName));
        $command = new ExtensionMakeCommand();

        ob_start();
        $code = $command->execute([$extName, '--type=plugin', '--preset=minimal']);
        $output = ob_get_clean();

        $extDir = __DIR__ . '/../../extensions/local/' . $snakeId;
        try {
            self::assertSame(0, $code);
            self::assertStringContainsString('scaffolded successfully', (string)$output);

            self::assertDirectoryExists($extDir);
            self::assertFileExists("{$extDir}/extension.json");

            $manifest = json_decode((string)file_get_contents("{$extDir}/extension.json"), true);
            self::assertIsArray($manifest);
            self::assertSame('4.0', $manifest['contractVersion']);
        } finally {
            $this->removeDirectory($extDir);
        }
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = array_diff(scandir($dir) ?: [], ['.', '..']);
        foreach ($files as $file) {
            $path = "$dir/$file";
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
