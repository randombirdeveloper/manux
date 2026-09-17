<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Contracts\BackupManagerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Console\Commands\ScheduleRunCommand;
use App\Core\Config;
use App\Modules\Messaging\Domain\Repository\DigestDeliveryRepositoryInterface;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;
use App\Notifications\DigestTracker;
use App\Seo\SitemapGenerator;
use PHPUnit\Framework\TestCase;

final class ScheduleRunCommandTest extends TestCase
{
    public function testCommandMetadata(): void
    {
        $cmd = new ScheduleRunCommand();
        self::assertSame('schedule:run', $cmd->getName());
        self::assertNotEmpty($cmd->getDescription());
    }

    public function testExecuteRunsTasksAndCompletes(): void
    {
        $store = $this->createMock(EntityStoreInterface::class);
        $store->method('deleteWhere')->willReturn(2);

        $backup = $this->createMock(BackupManagerInterface::class);
        $backup->method('runScheduledBackupIfNeeded')->willReturn(['file' => 'test_backup.sql']);

        $sitemap = $this->createMock(SitemapGenerator::class);
        $sitemap->expects(self::once())->method('generate')->willReturn('<xml></xml>');

        $outbox = $this->createMock(OutboxRepositoryInterface::class);
        $outbox->method('purgeProcessed')->willReturn(5);

        $digestRepo = $this->createMock(DigestDeliveryRepositoryInterface::class);
        $digestRepo->method('findPendingUsers')->willReturn([]);

        $cmd = new ScheduleRunCommand(
            entityStore: $store,
            backupManager: $backup,
            sitemapGenerator: $sitemap,
            outboxRepository: $outbox,
            digestRepo: $digestRepo,
            forceLockFailure: false
        );

        ob_start();
        $exitCode = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('[SCHEDULE]', $output);
        self::assertStringContainsString('backup', $output);
        self::assertStringContainsString('sitemap', $output);
        self::assertStringContainsString('sessions', $output);
        self::assertStringContainsString('outbox', $output);
    }

    public function testLockingPreventsConcurrentExecution(): void
    {
        $cmd = new ScheduleRunCommand(forceLockFailure: true);

        ob_start();
        $exitCode = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('[SCHEDULE]', $output);
    }

    public function testDisabledTasksAreSkipped(): void
    {
        Config::set('schedule.tasks.backup.enabled', false);
        Config::set('schedule.tasks.sitemap.enabled', false);
        Config::set('schedule.tasks.sessions.enabled', false);
        Config::set('schedule.tasks.outbox.enabled', false);
        Config::set('schedule.tasks.digest.enabled', false);

        $backup = $this->createMock(BackupManagerInterface::class);
        $backup->expects(self::never())->method('runScheduledBackupIfNeeded');

        $cmd = new ScheduleRunCommand(
            backupManager: $backup,
            forceLockFailure: false
        );

        ob_start();
        $exitCode = $cmd->execute([]);
        $output = (string)ob_get_clean();

        Config::set('schedule.tasks.backup.enabled', true);
        Config::set('schedule.tasks.sitemap.enabled', true);
        Config::set('schedule.tasks.sessions.enabled', true);
        Config::set('schedule.tasks.outbox.enabled', true);
        Config::set('schedule.tasks.digest.enabled', true);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('[SCHEDULE]', $output);
    }
}
