<?php

declare(strict_types=1);

namespace Tests\Integration\Extension;

use App\Console\Commands\Extension\ExtensionDoctorCommand;
use App\Console\Commands\Extension\ExtensionInfoCommand;
use App\Console\Commands\Extension\ExtensionListCommand;
use App\Console\Commands\Extension\ExtensionMakeCommand;
use App\Console\Commands\Extension\ExtensionPointsCommand;
use App\Console\Commands\Extension\ExtensionValidateCommand;
use PHPUnit\Framework\TestCase;
use Framework\Engine\ManifestValidator;

final class ExtensionCommandsTest extends TestCase
{
    public function testExtensionListCommandOutputsJson(): void
    {
        $command = new ExtensionListCommand();
        ob_start();
        $code = $command->execute(['--json']);
        $output = (string)ob_get_clean();

        self::assertSame(0, $code);
        $data = json_decode($output, true);
        self::assertIsArray($data);
        self::assertGreaterThanOrEqual(100, (int)($data['total'] ?? 0));
    }

    public function testExtensionInfoCommandShowsDetails(): void
    {
        $command = new ExtensionInfoCommand();
        ob_start();
        $code = $command->execute(['forum_overview', '--json']);
        $output = (string)ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('"id": "forum_overview"', $output);
    }

    public function testExtensionPointsCommandOutputsJson(): void
    {
        $command = new ExtensionPointsCommand();
        ob_start();
        $code = $command->execute(['--json']);
        $output = (string)ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('"slots"', $output);
    }

    public function testExtensionValidateCommandExecutes(): void
    {
        $command = new ExtensionValidateCommand();
        ob_start();
        $code = $command->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('Validation SUCCESS', $output);
    }

    public function testExtensionDoctorCommandExecutes(): void
    {
        $command = new ExtensionDoctorCommand();
        ob_start();
        $code = $command->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('Doctor diagnosis', $output);
    }

    public function testExtensionMakeCommandValidatesName(): void
    {
        $command = new ExtensionMakeCommand();
        ob_start();
        $code = $command->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(1, $code);
        self::assertStringContainsString('Error: Extension name is required', $output);
    }

    public function testExtensionMakeCommandCreatesValidWebPreset(): void
    {
        $directory = \App\Core\Path::base('extensions/local/command_scaffold_fixture');
        $this->removeDirectory($directory);

        try {
            ob_start();
            $code = (new ExtensionMakeCommand())->execute(['CommandScaffoldFixture', '--preset=web']);
            ob_end_clean();

            self::assertSame(0, $code);
            self::assertFileExists($directory . '/extension.json');
            self::assertFileExists($directory . '/src/Http/CommandScaffoldFixtureController.php');
            self::assertFileExists($directory . '/routes/web.php');

            $manifest = json_decode((string)file_get_contents($directory . '/extension.json'), true, 512, JSON_THROW_ON_ERROR);
            ManifestValidator::validateRawManifest($manifest);
            self::assertSame('declarative', $manifest['resources']['routes'][0]['registration']);
            self::assertSame('command_scaffold_fixture', $manifest['id']);
        } finally {
            $this->removeDirectory($directory);
        }
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }
}
