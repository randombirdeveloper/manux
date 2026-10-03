<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Config;
use App\I18n\Translator;
use App\Scheduler\ScheduledTaskRunner;
use App\Scheduler\SchedulerLeaseManager;
use Throwable;

class ScheduleWorkCommand implements CommandInterface
{
    private SchedulerLeaseManager $leaseManager;
    private ScheduledTaskRunner $taskRunner;
    private Translator $translator;
    private bool $shouldQuit = false;

    public function __construct(
        ?SchedulerLeaseManager $leaseManager = null,
        ?ScheduledTaskRunner $taskRunner = null,
        ?Translator $translator = null
    ) {
        $this->leaseManager = $leaseManager ?? new SchedulerLeaseManager();
        $this->taskRunner = $taskRunner ?? new ScheduledTaskRunner();
        $this->translator = $translator ?? new Translator();

        if (extension_loaded('pcntl')) {
            pcntl_signal(SIGTERM, function (): void {
                $this->shouldQuit = true;
            });
            pcntl_signal(SIGINT, function (): void {
                $this->shouldQuit = true;
            });
        }
    }

    public function getName(): string
    {
        return 'schedule:work';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.schedule_work_desc');
    }

    public function execute(array $args): int
    {
        $once = false;
        $sleep = 5;
        $ownerToken = bin2hex(random_bytes(16));
        $leaseKey = 'scheduler_master';
        $tenantId = 'default';

        foreach ($args as $key => $value) {
            $arg = is_string($key) ? $key : (is_string($value) ? $value : '');
            if ($arg === '--once' || $key === '--once') {
                $once = true;
            } elseif (str_starts_with($arg, '--sleep=')) {
                $sleep = max(1, (int)substr($arg, 8));
            } elseif ($key === '--sleep') {
                $sleep = max(1, (int)$value);
            } elseif (str_starts_with($arg, '--tenant=')) {
                $tenantId = substr($arg, 9);
            } elseif ($key === '--tenant') {
                $tenantId = (string)$value;
            }
        }

        echo $this->translator->trans('cli.output_line', [
            'prefix' => $this->translator->trans('cli.prefix_schedule'),
            'message' => $this->translator->trans('cli.schedule_work_starting'),
        ]) . PHP_EOL;

        try {
            while (!$this->shouldQuit) {
                if (extension_loaded('pcntl')) {
                    pcntl_signal_dispatch();
                }

                $hasLease = $this->leaseManager->acquireLease($leaseKey, $ownerToken, 90)
                    || $this->leaseManager->renewLease($leaseKey, $ownerToken, 90);

                if ($hasLease) {
                    $slot = date('Y-m-d H:i');
                    $this->runTick($slot, $tenantId);
                }

                if ($once) {
                    break;
                }

                sleep($sleep);
            }
        } finally {
            $this->leaseManager->releaseLease($leaseKey, $ownerToken);
        }

        return 0;
    }

    private function runTick(string $slot, string $tenantId): void
    {
        $runner = new ScheduleRunCommand();

        $this->taskRunner->executeTask('schedule.master_tick', $tenantId, $slot, function () use ($runner): string {
            $runner->execute([]);
            return 'tick_completed';
        });
    }
}
