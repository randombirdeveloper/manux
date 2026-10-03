<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Cqrs\Outbox\OutboxProcessor;
use App\I18n\Translator;

class OutboxWorkCommand implements CommandInterface
{
    private OutboxProcessor $processor;
    private Translator $translator;

    public function __construct(?OutboxProcessor $processor = null, ?Translator $translator = null)
    {
        $this->processor = $processor ?? new OutboxProcessor();
        $this->translator = $translator ?? new Translator();
    }

    public function getName(): string
    {
        return 'outbox:work';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('outbox.cli.work_desc');
    }

    public function execute(array $args): int
    {
        $once = false;
        $sleep = 2;
        $batchSize = 50;
        $tenantId = null;
        $eventType = null;
        $maxEvents = 0;
        $totalProcessed = 0;

        foreach ($args as $key => $value) {
            $arg = is_string($key) ? $key : (is_string($value) ? $value : '');
            if ($arg === '--once' || $key === '--once') {
                $once = true;
            } elseif (str_starts_with($arg, '--sleep=')) {
                $sleep = max(1, (int)substr($arg, 8));
            } elseif ($key === '--sleep') {
                $sleep = max(1, (int)$value);
            } elseif (str_starts_with($arg, '--batch-size=')) {
                $batchSize = max(1, (int)substr($arg, 13));
            } elseif ($key === '--batch-size') {
                $batchSize = max(1, (int)$value);
            } elseif (str_starts_with($arg, '--tenant=')) {
                $tenantId = substr($arg, 9);
            } elseif ($key === '--tenant') {
                $tenantId = (string)$value;
            } elseif (str_starts_with($arg, '--event-type=')) {
                $eventType = substr($arg, 13);
            } elseif ($key === '--event-type') {
                $eventType = (string)$value;
            } elseif (str_starts_with($arg, '--max-events=')) {
                $maxEvents = max(1, (int)substr($arg, 13));
            } elseif ($key === '--max-events') {
                $maxEvents = max(1, (int)$value);
            }
        }

        echo $this->translator->trans('outbox.cli.starting') . PHP_EOL;

        while (true) {
            $count = $this->processor->processPending($batchSize, $tenantId, $eventType);
            $totalProcessed += $count;

            if ($count > 0) {
                echo $this->translator->trans('outbox.cli.processed_count', ['count' => (string)$count]) . PHP_EOL;
            }

            if ($once) {
                break;
            }

            if ($maxEvents > 0 && $totalProcessed >= $maxEvents) {
                break;
            }

            if ($count === 0) {
                sleep($sleep);
            }
        }

        return 0;
    }
}
