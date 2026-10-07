<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Console;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use Throwable;

final class MigrationReportCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationOrchestrator $orchestrator,
        private readonly Translator $translator
    ) {
    }

    public function getName(): string
    {
        return 'migration:report';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.migration_report_desc');
    }

    public function execute(array $args): int
    {
        $runUuid = (string)($args[0] ?? $args['uuid'] ?? '');
        if ($runUuid === '') {
            fwrite(STDERR, "Error: Migration Run UUID is required." . PHP_EOL);
            return 1;
        }

        try {
            $status = $this->orchestrator->getStatus($runUuid);
            $report = $this->orchestrator->validate($runUuid);

            if (isset($args['json'])) {
                fwrite(STDOUT, (string)json_encode(['status' => $status, 'validation' => $report->toArray()], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL);
                return 0;
            }

            fwrite(STDOUT, "=== Migration Report for {$runUuid} ===" . PHP_EOL);
            fwrite(STDOUT, "Platform: " . ($status['run']['platform'] ?? 'Unknown') . PHP_EOL);
            fwrite(STDOUT, "Status: " . ($status['run']['status'] ?? 'Unknown') . PHP_EOL);
            fwrite(STDOUT, "Validation Passed: " . ($report->passed ? "YES" : "NO") . PHP_EOL);
            fwrite(STDOUT, "--- Steps Progress ---" . PHP_EOL);
            foreach (($status['steps'] ?? []) as $s) {
                fwrite(STDOUT, "  - {$s['key']}: {$s['processed']}/{$s['total']} ({$s['progress']}%) [Failed: {$s['failed']}]" . PHP_EOL);
            }

            return 0;
        } catch (Throwable $e) {
            fwrite(STDERR, $this->translator->trans('cli.migration_failed', ['error' => $e->getMessage()]) . PHP_EOL);
            return 1;
        }
    }
}
