<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;

final class TestRunnerExitCodeTest extends TestCase
{
    public function testFailingTestReturnsNonZeroExitCode(): void
    {
        $command = escapeshellarg(PHP_BINARY)
            . ' ' . escapeshellarg(dirname(__DIR__) . '/runner.php')
            . ' ' . escapeshellarg(__DIR__ . '/../Fixtures/FailingFixture.php')
            . ' --no-coverage';
        exec($command, $output, $exitCode);

        self::assertNotSame(0, $exitCode, implode(PHP_EOL, $output));
    }
}
