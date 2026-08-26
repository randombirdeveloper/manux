<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Console\Commands\DbSchemaSyncCommand;

class ConsoleCliPaletteTest extends TestCase
{
    public function testDbSchemaSyncCommandExecution(): void
    {
        ob_start();
        $cmd = new DbSchemaSyncCommand();
        $status = $cmd->handle();
        $output = ob_get_clean();

        if ($status !== 0) {
            throw new \Exception('DbSchemaSyncCommand returned non-zero exit code');
        }

        if (!str_contains($output, '[ OK ] Successfully synchronized')) {
            throw new \Exception('DbSchemaSyncCommand output missing success message');
        }
    }
}
