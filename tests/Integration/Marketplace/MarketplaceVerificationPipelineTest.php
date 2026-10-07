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

        $manifest = [
            'id' => 'good-extension',
            'name' => 'Good Extension',
            'version' => '1.0.0',
            'contractVersion' => '3.0',
            'capabilities' => ['routes', 'translations'],
        ];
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
            'id' => 'bad-extension',
            'name' => 'Bad Extension',
            'version' => '1.0.0',
            'contractVersion' => '3.0',
        ];
        $zip->addFromString('extension.json', json_encode($manifest));
        $zip->addFromString('bin/run.sh', '#!/bin/bash echo bad');
        $zip->close();

        $pipeline = new ExtensionVerificationPipeline();
        $result = $pipeline->runPipeline($zipPath);

        self::assertFalse($result['passed']);
        self::assertSame('automated_rejected', $result['status']);
    }

    public function testPipelineRejectsInvalidPhpSyntax(): void
    {
        $zipPath = $this->tempDir . '/broken_syntax.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE);

        $manifest = [
            'id' => 'syntax-err',
            'name' => 'Syntax Error Ext',
            'version' => '1.0.0',
            'contractVersion' => '3.0',
        ];
        $zip->addFromString('extension.json', json_encode($manifest));
        $zip->addFromString('src/Bad.php', '<?php this is broken syntax');
        $zip->close();

        $pipeline = new ExtensionVerificationPipeline();
        $result = $pipeline->runPipeline($zipPath);

        self::assertFalse($result['passed']);
        self::assertSame('automated_rejected', $result['status']);
    }
}
