<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use App\Console\Commands\InventoryCodeMetricsCommand;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class InventoryCodeMetricsCommandTest extends TestCase
{
    public function testExecuteReturnsZeroAndOutputsBacklogFiles(): void
    {
        $rootDir = dirname(__DIR__, 3);
        $translator = new Translator();
        $command = new InventoryCodeMetricsCommand($rootDir, $translator);

        self::assertSame('inventory:code-metrics', $command->getName());
        self::assertNotEmpty($command->getDescription());

        ob_start();
        $exitCode = $command->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Files Exceeding 300 Lines:', $output);
        self::assertFileExists($rootDir . '/docs/inventory/file_line_count_backlog.json');
    }
}
