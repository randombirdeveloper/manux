<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Application\Contracts\SchemaDriftInspectorInterface;
use App\Console\Commands\DbSchemaInspectCommand;

class ConsoleCliPaletteTest extends TestCase
{
    public function testDbSchemaInspectCommandExecution(): void
    {
        ob_start();
        $inspector = new class () implements SchemaDriftInspectorInterface {
            public function inspect(): array
            {
                return [];
            }
        };
        $cmd = new DbSchemaInspectCommand($inspector);
        $status = $cmd->handle();
        $output = ob_get_clean();

        self::assertSame(0, $status);
        self::assertStringContainsString(__('cli.schema_drift_free'), (string)$output);
    }
}
