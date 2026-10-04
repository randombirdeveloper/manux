<?php

declare(strict_types=1);

namespace Tests\Integration\Console;

use App\Console\Commands\HostingCronCommand;
use App\Queue\Job;
use App\Queue\PhpJobSerializer;
use App\Queue\drivers\FileQueueDriver;
use PHPUnit\Framework\TestCase;

final class HostingCronSampleTestJob extends Job
{
    public function handle(): void
    {
    }
}

final class HostingCronCommandTest extends TestCase
{
    private string $tempStorage;
    private FileQueueDriver $queueDriver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempStorage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cron_cmd_test_' . bin2hex(random_bytes(6));
        @mkdir($this->tempStorage, 0755, true);
        $serializer = new PhpJobSerializer([HostingCronSampleTestJob::class]);
        $this->queueDriver = new FileQueueDriver($this->tempStorage, $serializer);
    }

    protected function tearDown(): void
    {
        $this->recursiveDelete($this->tempStorage);
        parent::tearDown();
    }

    public function testCommandMetadata(): void
    {
        $command = new HostingCronCommand($this->queueDriver);
        self::assertSame('hosting:cron', $command->getName());
        self::assertNotEmpty($command->getDescription());
    }

    public function testCommandExecutesAndProcessesQueuedJobs(): void
    {
        $this->queueDriver->push(new HostingCronSampleTestJob(), 'default');
        $this->queueDriver->push(new HostingCronSampleTestJob(), 'mail');

        $command = new HostingCronCommand($this->queueDriver);

        ob_start();
        $exitCode = $command->execute(['--max-jobs' => 10, '--max-seconds' => 5]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertNotEmpty($output);
        self::assertSame(0, $this->queueDriver->size('default'));
        self::assertSame(0, $this->queueDriver->size('mail'));
    }

    private function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = glob($dir . '/*') ?: [];
        foreach ($files as $file) {
            if (is_dir($file)) {
                $this->recursiveDelete($file);
            } else {
                @unlink($file);
            }
        }
        @rmdir($dir);
    }
}
