<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use App\Console\Commands\PerformanceBudgetCheckCommand;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class PerformanceBudgetCheckCommandTest extends TestCase
{
    public function testExecuteReturnsZeroWhenBudgetsPass(): void
    {
        $rootDir = dirname(__DIR__, 3);
        $translator = new Translator();
        $command = new PerformanceBudgetCheckCommand($rootDir, $translator);

        self::assertSame('performance:budget-check', $command->getName());
        self::assertNotEmpty($command->getDescription());

        ob_start();
        $exitCode = $command->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('[PASS]', $output);
        self::assertFileExists($rootDir . '/docs/performance/route_performance_budgets.json');
    }
}
