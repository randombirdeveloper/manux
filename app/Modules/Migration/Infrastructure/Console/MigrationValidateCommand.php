<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Console;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use Throwable;

final class MigrationValidateCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationOrchestrator $orchestrator,
        private readonly Translator $translator
    ) {
    }

    public function getName(): string
    {
        return 'migration:validate';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.migration_validate_desc');
    }

    public function execute(array $args): int
    {
        $runUuid = (string)($args[0] ?? $args['uuid'] ?? '');
        if ($runUuid === '') {
            fwrite(STDERR, "Error: Migration Run UUID is required." . PHP_EOL);
            return 1;
        }

        try {
            fwrite(STDOUT, "Validating migration integrity for {$runUuid}..." . PHP_EOL);
            $report = $this->orchestrator->validate($runUuid);

            fwrite(STDOUT, "Validation Status: " . ($report->passed ? "PASSED" : "FAILED") . PHP_EOL);
            fwrite(STDOUT, "--- Checks ---" . PHP_EOL);
            foreach ($report->checks as $check) {
                $status = ($check['passed'] ?? false) ? '[OK]' : '[FAIL]';
                fwrite(STDOUT, "  {$status} " . ($check['name'] ?? 'Check') . PHP_EOL);
            }

            return $report->passed ? 0 : 1;
        } catch (Throwable $e) {
            fwrite(STDERR, $this->translator->trans('cli.migration_failed', ['error' => $e->getMessage()]) . PHP_EOL);
            return 1;
        }
    }
}
