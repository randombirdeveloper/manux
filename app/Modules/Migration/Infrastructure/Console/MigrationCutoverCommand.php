<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Console;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use Throwable;

final class MigrationCutoverCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationOrchestrator $orchestrator,
        private readonly Translator $translator
    ) {
    }

    public function getName(): string
    {
        return 'migration:cutover';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.migration_cutover_desc');
    }

    public function execute(array $args): int
    {
        $runUuid = (string)($args[0] ?? $args['uuid'] ?? '');
        if ($runUuid === '') {
            fwrite(STDERR, "Error: Migration Run UUID is required." . PHP_EOL);
            return 1;
        }

        try {
            fwrite(STDOUT, "Executing cutover for run {$runUuid}..." . PHP_EOL);
            $res = $this->orchestrator->cutover($runUuid);

            if ($res->ready) {
                fwrite(STDOUT, "Cutover successfully executed. Forum is live on new platform." . PHP_EOL);
                return 0;
            }

            fwrite(STDERR, "Cutover readiness checks failed: " . implode(', ', $res->blockers) . PHP_EOL);
            return 1;
        } catch (Throwable $e) {
            fwrite(STDERR, $this->translator->trans('cli.migration_failed', ['error' => $e->getMessage()]) . PHP_EOL);
            return 1;
        }
    }
}
