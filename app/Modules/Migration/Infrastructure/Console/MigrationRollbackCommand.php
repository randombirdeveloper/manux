<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Console;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use Throwable;

final class MigrationRollbackCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationOrchestrator $orchestrator,
        private readonly Translator $translator
    ) {
    }

    public function getName(): string
    {
        return 'migration:rollback';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.migration_rollback_desc');
    }

    public function execute(array $args): int
    {
        $runUuid = (string)($args[0] ?? $args['uuid'] ?? '');
        if ($runUuid === '') {
            fwrite(STDERR, "Error: Migration Run UUID is required." . PHP_EOL);
            return 1;
        }

        try {
            fwrite(STDOUT, "Rolling back migration run {$runUuid}..." . PHP_EOL);
            $success = $this->orchestrator->rollback($runUuid);

            if ($success) {
                fwrite(STDOUT, "Rollback completed cleanly. Target records removed." . PHP_EOL);
                return 0;
            }

            fwrite(STDERR, "Rollback failed or encountered errors." . PHP_EOL);
            return 1;
        } catch (Throwable $e) {
            fwrite(STDERR, $this->translator->trans('cli.migration_failed', ['error' => $e->getMessage()]) . PHP_EOL);
            return 1;
        }
    }
}
