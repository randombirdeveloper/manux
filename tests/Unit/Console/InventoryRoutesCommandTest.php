<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use App\Console\Commands\InventoryRoutesCommand;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class InventoryRoutesCommandTest extends TestCase
{
    public function testExecuteReturnsZeroAndOutputsTotalRoutes(): void
    {
        $rootDir = dirname(__DIR__, 3);
        $translator = new Translator();
        $command = new InventoryRoutesCommand($rootDir, $translator);

        self::assertSame('inventory:routes', $command->getName());
        self::assertNotEmpty($command->getDescription());

        ob_start();
        $exitCode = $command->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Total Route Count:', $output);
        self::assertFileExists($rootDir . '/docs/inventory/api_endpoints_v1_v2_v3.json');
    }
}
