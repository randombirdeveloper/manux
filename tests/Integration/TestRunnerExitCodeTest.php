<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

final class TestRunnerExitCodeTest extends TestCase
{
    public function testFailingTestReturnsNonZeroExitCode(): void
    {
        $phpBinary = dirname(__DIR__, 2) . '/.tools/php83/php.exe';
        if (!is_file($phpBinary)) {
            $phpBinary = PHP_BINARY;
        }

        $command = escapeshellarg($phpBinary)
            . ' ' . escapeshellarg(dirname(__DIR__) . '/runner.php')
            . ' ' . escapeshellarg(__DIR__ . '/../Fixtures/FailingFixture.php')
            . ' --no-coverage';
        exec($command, $output, $exitCode);

        self::assertNotSame(0, $exitCode, implode(PHP_EOL, $output));
    }
}
