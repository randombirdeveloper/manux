<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Console;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use Throwable;

final class MigrationResumeCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationOrchestrator $orchestrator,
        private readonly Translator $translator
    ) {
    }

    public function getName(): string
    {
        return 'migration:resume';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.migration_resume_desc');
    }

    public function execute(array $args): int
    {
        $runUuid = (string)($args[0] ?? $args['uuid'] ?? '');
        if ($runUuid === '') {
            fwrite(STDERR, "Error: Migration Run UUID is required." . PHP_EOL);
            return 1;
        }

        try {
            fwrite(STDOUT, "Resuming migration run {$runUuid}..." . PHP_EOL);
            $success = $this->orchestrator->resume($runUuid);

            if ($success) {
                fwrite(STDOUT, "Migration run resumed and completed successfully." . PHP_EOL);
                return 0;
            }

            fwrite(STDERR, "Migration run failed after resumption." . PHP_EOL);
            return 1;
        } catch (Throwable $e) {
            fwrite(STDERR, $this->translator->trans('cli.migration_failed', ['error' => $e->getMessage()]) . PHP_EOL);
            return 1;
        }
    }
}
