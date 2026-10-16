<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Contracts\BackupManagerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Console\CommandInterface;
use App\Core\Config;
use App\Domain\Entities\TwoFactorRecoveryCode;
use App\Domain\Entities\User;
use App\Domain\Entities\UserSecuritySession;
use App\Infrastructure\Services\BackupManager;
use App\Modules\Messaging\Domain\Repository\DigestDeliveryRepositoryInterface;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseDigestDeliveryRepository;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;
use App\Notifications\DigestTracker;
use App\Queue\Jobs\SendDigestJob;
use App\Queue\QueueInterface;
use App\Seo\SitemapGenerator;

class ScheduleRunCommand implements CommandInterface
{
    public function __construct(
        private ?EntityStoreInterface $entityStore = null,
        private ?BackupManagerInterface $backupManager = null,
        private ?SitemapGenerator $sitemapGenerator = null,
        private ?OutboxRepositoryInterface $outboxRepository = null,
        private ?DigestDeliveryRepositoryInterface $digestRepo = null,
        private ?DigestTracker $digestTracker = null,
        private ?string $lockPath = null,
        private ?bool $forceLockFailure = null
    ) {
    }

    public function getName(): string
    {
        return 'schedule:run';
    }

    public function getDescription(): string
    {
        return __('cli.schedule_run_desc');
    }

    public function execute(array $args = []): int
    {
        if ($this->forceLockFailure === true) {
            echo __('cli.output_line', [
                'prefix' => __('cli.prefix_schedule'),
                'message' => __('cli.schedule_already_running'),
            ]) . PHP_EOL;
            return 0;
        }

        $lockHandle = null;
        if ($this->forceLockFailure === null) {
            $lockFile = $this->lockPath ?? (string)Config::get('schedule.lock_path', \App\Core\Path::storage('schedule.lock'));
            $lockDir = dirname($lockFile);
            if (!is_dir($lockDir)) {
                @mkdir($lockDir, 0775, true);
            }

            $lockHandle = @fopen($lockFile, 'c+');
            if ($lockHandle === false || !flock($lockHandle, LOCK_EX | LOCK_NB)) {
                if ($lockHandle !== false) {
                    fclose($lockHandle);
                }
                echo __('cli.output_line', [
                    'prefix' => __('cli.prefix_schedule'),
                    'message' => __('cli.schedule_already_running'),
                ]) . PHP_EOL;
                return 0;
            }
        }

        try {
            $this->runBackupTask();
            $this->runSitemapTask();
            $this->runSessionsCleanupTask();
            $this->runOutboxCleanupTask();
            $this->runDigestTask();
            $this->runPluginScheduledTasks();

            echo __('cli.output_line', [
                'prefix' => __('cli.prefix_schedule'),
                'message' => __('cli.schedule_all_completed'),
            ]) . PHP_EOL;

            return 0;
        } finally {
            if ($lockHandle !== null && is_resource($lockHandle)) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
            }
        }
    }

    private function runBackupTask(): void
    {
        if (!Config::get('schedule.tasks.backup.enabled', true)) {
            return;
        }

        $manager = $this->backupManager ?? (function_exists('app') && app()->has(BackupManagerInterface::class)
            ? app(BackupManagerInterface::class)
            : new BackupManager());

        $result = $manager->runScheduledBackupIfNeeded();
        $detail = $result !== null ? ($result['file'] ?? 'created') : 'skipped';

        echo __('cli.output_line', [
            'prefix' => __('cli.prefix_schedule'),
            'message' => __('cli.schedule_task_finished', [
                'task' => 'backup',
                'result' => (string)$detail,
            ]),
        ]) . PHP_EOL;
    }

    private function runSitemapTask(): void
    {
        if (!Config::get('schedule.tasks.sitemap.enabled', true)) {
            return;
        }

        $generator = $this->sitemapGenerator ?? new SitemapGenerator();
        $generator->generate();

        echo __('cli.output_line', [
            'prefix' => __('cli.prefix_schedule'),
            'message' => __('cli.schedule_task_finished', [
                'task' => 'sitemap',
                'result' => 'updated',
            ]),
        ]) . PHP_EOL;
    }

    private function runSessionsCleanupTask(): void
    {
        if (!Config::get('schedule.tasks.sessions.enabled', true)) {
            return;
        }

        $store = $this->entityStore ?? (function_exists('app') && app()->has(EntityStoreInterface::class)
            ? app(EntityStoreInterface::class)
            : null);

        $lifetimeDays = (int)Config::get('schedule.tasks.sessions.lifetime_days', 30);
        $cutoff = date('Y-m-d H:i:s', time() - ($lifetimeDays * 86400));

        $deletedSessions = 0;
        $deletedCodes = 0;

        if ($store !== null) {
            try {
                $deletedSessions = $store->deleteWhere(UserSecuritySession::class, [
                    'last_seen_at' => ['<', $cutoff],
                ]);
            } catch (\Throwable $e) {
                $deletedSessions = 0;
            }

            try {
                $deletedCodes = $store->deleteWhere(TwoFactorRecoveryCode::class, [
                    'used_at' => ['<', $cutoff],
                ]);
            } catch (\Throwable $e) {
                $deletedCodes = 0;
            }
        }

        echo __('cli.output_line', [
            'prefix' => __('cli.prefix_schedule'),
            'message' => __('cli.schedule_task_finished', [
                'task' => 'sessions',
                'result' => "sessions: {$deletedSessions}, 2fa_codes: {$deletedCodes}",
            ]),
        ]) . PHP_EOL;
    }

    private function runOutboxCleanupTask(): void
    {
        if (!Config::get('schedule.tasks.outbox.enabled', true)) {
            return;
        }

        $repo = $this->outboxRepository ?? (function_exists('app') && app()->has(OutboxRepositoryInterface::class)
            ? app(OutboxRepositoryInterface::class)
            : null);

        $purged = 0;
        if ($repo !== null) {
            $purged = $repo->purgeProcessed();
        }

        echo __('cli.output_line', [
            'prefix' => __('cli.prefix_schedule'),
            'message' => __('cli.schedule_task_finished', [
                'task' => 'outbox',
                'result' => "purged: {$purged}",
            ]),
        ]) . PHP_EOL;
    }

    private function runDigestTask(): void
    {
        if (!Config::get('schedule.tasks.digest.enabled', true)) {
            return;
        }

        $digestRepo = $this->digestRepo ?? (function_exists('app') && app()->has(DigestDeliveryRepositoryInterface::class)
            ? app(DigestDeliveryRepositoryInterface::class)
            : new DatabaseDigestDeliveryRepository());

        $tracker = $this->digestTracker ?? new DigestTracker();
        $store = $this->entityStore ?? (function_exists('app') && app()->has(EntityStoreInterface::class)
            ? app(EntityStoreInterface::class)
            : null);
        $queue = function_exists('app') && app()->has(QueueInterface::class) ? app(QueueInterface::class) : null;

        $dispatched = 0;
        $frequencies = ['daily'];
        if ((int)date('N') === 1) {
            $frequencies[] = 'weekly';
        }

        foreach ($frequencies as $frequency) {
            $periodKey = $frequency === 'daily' ? date('Y-m-d') : date('Y-W');
            $since = $frequency === 'daily' ? date('Y-m-d H:i:s', time() - 86400) : date('Y-m-d H:i:s', time() - 7 * 86400);
            $userIds = $digestRepo->findPendingUsers($frequency, $since);

            foreach ($userIds as $userId) {
                if ($tracker->hasRunForPeriod($userId, $frequency, $periodKey)) {
                    continue;
                }

                $user = $store !== null ? $store->find(User::class, $userId) : null;
                $email = $user instanceof User ? $user->email : '';

                if ($email !== '') {
                    $job = new SendDigestJob($userId, $frequency, $email);
                    if ($queue !== null) {
                        $queue->push($job);
                    }
                    $dispatched++;
                }

                $tracker->recordRun($userId, $frequency, $periodKey);
            }
        }

        echo __('cli.output_line', [
            'prefix' => __('cli.prefix_schedule'),
            'message' => __('cli.schedule_task_finished', [
                'task' => 'digest',
                'result' => "dispatched: {$dispatched}",
            ]),
        ]) . PHP_EOL;
    }

    private function runPluginScheduledTasks(): void
    {
        $registry = \App\Plugins\Registry\ScheduledTaskRegistry::getInstance();
        $container = function_exists('app') ? app() : null;
        $availability = $container !== null && $container->hasBindingOrInstance(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
            ? $container->get(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
            : null;
        $results = $registry->runActiveTasks(
            $container,
            $availability instanceof \Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface ? $availability : null
        );

        foreach ($results as $taskKey => $taskResult) {
            $status = (string)($taskResult['status'] ?? 'ok');
            echo __('cli.output_line', [
                'prefix' => __('cli.prefix_schedule'),
                'message' => __('cli.schedule_task_finished', [
                    'task' => (string)$taskKey,
                    'result' => $status,
                ]),
            ]) . PHP_EOL;
        }
    }
}
