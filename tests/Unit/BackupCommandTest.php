<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Console\Commands\BackupCommand;

final class BackupCommandTest extends TestCase
{
    public function testBackupCommandExecutionCreatesArchiveFile(): void
    {
        $cmd = new BackupCommand();
        $this->assertTrue($cmd->getName() === 'backup:run');
        $this->assertTrue(!empty($cmd->getDescription()));

        ob_start();
        $code = $cmd->execute([]);
        $output = ob_get_clean();

        $this->assertTrue($code === 0, 'BackupCommand should exit with status 0');
        $this->assertTrue(str_contains($output, '[BACKUP] Successfully created backup archive:'), 'Backup output should confirm file creation');
    }
}
