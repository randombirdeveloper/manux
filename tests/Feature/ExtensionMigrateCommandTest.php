<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Console\Commands\ExtensionMigrateCommand;
use App\Database\Connection;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class ExtensionMigrateCommandTest extends TestCase
{
    public function testExtensionMigrateCommandRunsSuccessfully(): void
    {
        $connection = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $translator = new Translator();
        $command = new ExtensionMigrateCommand($connection, $translator);

        self::assertSame('extension:migrate', $command->getName());
        self::assertNotEmpty($command->getDescription());

        ob_start();
        $code = $command->execute([]);
        $output = ob_get_clean();

        self::assertSame(0, $code);
    }
}
