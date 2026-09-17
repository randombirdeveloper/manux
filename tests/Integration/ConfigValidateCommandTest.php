<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Console\Commands\ConfigValidateCommand;
use PHPUnit\Framework\TestCase;

final class ConfigValidateCommandTest extends TestCase
{
    public function testConfigValidateCommandExecutesSuccessfully(): void
    {
        $cmd = new ConfigValidateCommand();

        self::assertSame('config:validate', $cmd->getName());
        self::assertNotEmpty($cmd->getDescription());

        ob_start();
        $code = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $code);
        self::assertStringContainsString('[OK]', $output);
        self::assertStringContainsString('app.php', $output);
    }
}
