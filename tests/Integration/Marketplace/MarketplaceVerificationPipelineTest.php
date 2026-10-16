<?php

declare(strict_types=1);

namespace Tests\Integration\Marketplace;

use Marketplace\Verification\ExtensionVerificationPipeline;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class MarketplaceVerificationPipelineTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . '/mkt_pipe_test_' . bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tempDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $fileinfo) {
                $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                $todo($fileinfo->getRealPath());
            }
            rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    public function testPipelinePassesForValidPackage(): void
    {
        $zipPath = $this->tempDir . '/valid.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);

        $manifest = $this->manifest('good_extension', ['routes', 'translations']);
        $zip->addFromString('extension.json', json_encode($manifest));
        $zip->addFromString('src/Plugin.php', '<?php declare(strict_types=1); class Plugin {}');
        $zip->close();

        $pipeline = new ExtensionVerificationPipeline();
        $result = $pipeline->runPipeline($zipPath);

        self::assertTrue($result['passed']);
        self::assertSame('awaiting_human_review', $result['status']);
        self::assertNotEmpty($result['digest']);
    }

    public function testPipelineRejectsForbiddenExecutable(): void
    {
        $zipPath = $this->tempDir . '/malicious.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);

        $manifest = [
            'id' => 'bad_extension',
            'name' => 'Bad Extension',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
        ];
        $zip->addFromString('extension.json', json_encode($manifest));
        $zip->addFromString('bin/run.sh', '#!/bin/bash echo bad');
        $zip->close();

        $pipeline = new ExtensionVerificationPipeline();
        $result = $pipeline->runPipeline($zipPath);

        self::assertFalse($result['passed']);
        self::assertSame('automated_rejected', $result['status']);
    }

    public function testPipelineRejectsSymbolicLinkEntry(): void
    {
        $zipPath = $this->tempDir . '/symbolic_link.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('extension.json', (string)json_encode([
            'id' => 'symbolic_link',
            'name' => 'Symbolic Link',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
        ]));
        $zip->addFromString('linked-file', 'target-file');
        $zip->setExternalAttributesName('linked-file', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $zip->close();

        $result = (new ExtensionVerificationPipeline())->runPipeline($zipPath);

        self::assertFalse($result['passed']);
        self::assertSame('SYMBOLIC_LINK_DETECTED', $result['checks'][0]['error_code']);
    }

    public function testPipelineRejectsInvalidPhpSyntax(): void
    {
        $zipPath = $this->tempDir . '/broken_syntax.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);

        $manifest = $this->manifest('syntax_error');
        $zip->addFromString('extension.json', json_encode($manifest));
        $zip->addFromString('src/Bad.php', '<?php this is broken syntax');
        $zip->close();

        $pipeline = new ExtensionVerificationPipeline();
        $result = $pipeline->runPipeline($zipPath);

        self::assertFalse($result['passed']);
        self::assertSame('automated_rejected', $result['status']);
    }

    public function testPipelineRejectsUnsupportedCapability(): void
    {
        $zipPath = $this->tempDir . '/unsupported_capability.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('extension.json', (string)json_encode($this->manifest('unsupported_capability', ['unbounded_runtime'])));
        $zip->close();

        $result = (new ExtensionVerificationPipeline())->runPipeline($zipPath);

        self::assertFalse($result['passed']);
        self::assertSame('INVALID_CAPABILITY_DECLARATION', $result['checks'][4]['error_code']);
    }

    public function testPipelineRejectsProcessExecutionCall(): void
    {
        $zipPath = $this->tempDir . '/process_execution.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('extension.json', (string)json_encode($this->manifest('process_execution')));
        $zip->addFromString('src/ProcessRunner.php', '<?php declare(strict_types=1); shell_exec($command);');
        $zip->close();

        $result = (new ExtensionVerificationPipeline())->runPipeline($zipPath);

        self::assertFalse($result['passed']);
        self::assertSame('FORBIDDEN_PROCESS_EXECUTION', $result['checks'][4]['error_code']);
    }

    private function manifest(string $id, array $capabilities = []): array
    {
        return [
            'id' => $id,
            'name' => ucwords(str_replace('_', ' ', $id)),
            'type' => 'plugin',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'provider' => '',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => [], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => ['config' => null, 'routes' => [], 'translations' => [], 'views' => [], 'assets' => []],
            'contributions' => [
                'commands' => [], 'middlewares' => [], 'listeners' => [], 'permissions' => [], 'menus' => [],
                'schedules' => [], 'slots' => [], 'healthChecks' => [], 'seo' => [], 'sitemaps' => [],
            ],
            'capabilities' => $capabilities,
        ];
    }
}
