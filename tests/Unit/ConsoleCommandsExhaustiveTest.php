<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Console\Commands\MakeControllerCommand;
use App\Console\Commands\MakeEntityCommand;
use App\Console\Commands\MakeMigrationCommand;
use App\Console\Commands\PluginCommand;
use App\Console\Commands\QueueRetryCommand;
use App\Console\Commands\QueueWorkCommand;
use App\Console\Commands\SearchReindexCommand;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Queue\drivers\SyncQueueDriver;
use App\Search\SearchManager;

class ConsoleCommandsExhaustiveTest extends TestCase
{
    public function testMakeControllerCommandValidationAndExecution(): void
    {
        $cmd = new MakeControllerCommand();
        $this->assertEquals('make:controller', $cmd->getName());
        $this->assertNotEmpty($cmd->getDescription());

        // Missing argument should fail
        ob_start();
        $result = $cmd->execute([]);
        ob_end_clean();
        $this->assertEquals(1, $result);

        // Generate dummy controller
        $dummyName = 'TestGeneratedDummyController';
        ob_start();
        $resultSuccess = $cmd->execute([$dummyName]);
        ob_end_clean();
        $this->assertEquals(0, $resultSuccess);

        $filePath = __DIR__ . '/../../app/Controllers/' . ucfirst($dummyName) . '.php';
        $this->assertFileExists($filePath);

        // Duplicate name should fail
        ob_start();
        $resultDuplicate = $cmd->execute([$dummyName]);
        ob_end_clean();
        $this->assertEquals(1, $resultDuplicate);

        // Clean up generated file
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    public function testMakeEntityCommandValidationAndExecution(): void
    {
        $cmd = new MakeEntityCommand();
        $this->assertEquals('make:entity', $cmd->getName());

        $dummyName = 'TestGeneratedDummyEntity';
        ob_start();
        $resSuccess = $cmd->execute([$dummyName]);
        ob_end_clean();
        $this->assertEquals(0, $resSuccess);

        $filePath = __DIR__ . '/../../app/Domain/Entities/' . ucfirst($dummyName) . '.php';
        $this->assertFileExists($filePath);

        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    public function testMakeMigrationCommandValidationAndExecution(): void
    {
        $cmd = new MakeMigrationCommand();
        $this->assertEquals('make:migration', $cmd->getName());

        $dummyName = 'create_test_dummy_table';
        ob_start();
        $resSuccess = $cmd->execute([$dummyName]);
        ob_end_clean();
        $this->assertEquals(0, $resSuccess);

        $files = glob(__DIR__ . '/../../database/migrations/*' . $dummyName . '.php');
        $this->assertNotEmpty($files);

        foreach ($files as $f) {
            if (file_exists($f)) {
                unlink($f);
            }
        }
    }

    public function testPluginCommand(): void
    {
        $cmd = new PluginCommand();
        $this->assertEquals('plugin:manage', $cmd->getName());

        ob_start();
        $code = $cmd->execute([]);
        $output = ob_get_clean();

        $this->assertEquals(0, $code);
        $this->assertStringContainsString('[ SUCCESS ]', $output);
    }

    public function testQueueWorkCommand(): void
    {
        $queue = new SyncQueueDriver();
        $cmd = new QueueWorkCommand($queue);
        $this->assertEquals('queue:work', $cmd->getName());

        ob_start();
        $code = $cmd->execute(['default', '--once' => true]);
        $output = ob_get_clean();

        $this->assertEquals(0, $code);
        $this->assertStringContainsString('[ OK ]', $output);
    }

    public function testQueueRetryCommand(): void
    {
        $conn = new Connection();
        $cmd = new QueueRetryCommand($conn);
        $this->assertEquals('queue:retry', $cmd->getName());

        ob_start();
        $code = $cmd->execute(['all']);
        $output = ob_get_clean();

        $this->assertEquals(0, $code);
    }

    public function testSearchReindexCommand(): void
    {
        $search = new SearchManager();
        $em = new EntityManager();
        $cmd = new SearchReindexCommand($search, $em);
        $this->assertEquals('search:reindex', $cmd->getName());

        ob_start();
        $code = $cmd->execute([]);
        $output = ob_get_clean();

        $this->assertEquals(0, $code);
    }
}
