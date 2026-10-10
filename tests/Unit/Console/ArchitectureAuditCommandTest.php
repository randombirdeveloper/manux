<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use App\Console\Commands\ArchitectureAuditCommand;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class ArchitectureAuditCommandTest extends TestCase
{
    public function testCommandMetadata(): void
    {
        $translator = new Translator('en');
        $command = new ArchitectureAuditCommand($translator);

        $this->assertSame('architecture:audit', $command->getName());
        $this->assertNotEmpty($command->getDescription());
    }

    public function testExecuteRunsAudits(): void
    {
        $translator = new Translator('en');
        $command = new ArchitectureAuditCommand($translator);

        ob_start();
        $code = $command->execute([]);
        $output = ob_get_clean();

        $this->assertIsInt($code);
        $this->assertNotEmpty($output);
    }
}
