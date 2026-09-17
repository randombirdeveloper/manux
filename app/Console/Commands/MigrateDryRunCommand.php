<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\MigrationRunner;
use App\I18n\Translator;

final class MigrateDryRunCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationRunner $runner,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'migrate:dry-run';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.migrate_dry_run_desc') ?? __('debug.cli.migrate_dry_run_desc');
    }

    public function execute(array $args): int
    {
        $title = $this->translator?->trans('debug.cli.migrate_dry_run_title') ?? __('debug.cli.migrate_dry_run_title');
        echo $title . PHP_EOL;
        echo str_repeat('-', max(20, strlen($title))) . PHP_EOL;

        $pending = $this->runner->getPendingMigrations();

        if (empty($pending)) {
            $noneMsg = $this->translator?->trans('debug.cli.migrate_dry_run_none') ?? __('debug.cli.migrate_dry_run_none');
            echo $noneMsg . PHP_EOL;
            return 0;
        }

        $pendingMsg = $this->translator?->trans('debug.cli.migrate_dry_run_pending', ['count' => (string)count($pending)])
            ?? __('debug.cli.migrate_dry_run_pending', ['count' => (string)count($pending)]);
        echo $pendingMsg . PHP_EOL;

        $hasWarnings = false;
        foreach ($pending as $item) {
            $name = (string)($item['name'] ?? '');
            $isDestructive = !empty($item['is_destructive']);

            if ($isDestructive) {
                $hasWarnings = true;
                $msg = $this->translator?->trans('debug.cli.migrate_dry_run_warning', ['migration' => $name])
                    ?? __('debug.cli.migrate_dry_run_warning', ['migration' => $name]);
                echo $msg . PHP_EOL;
            } else {
                $msg = $this->translator?->trans('debug.cli.migrate_dry_run_safe', ['migration' => $name])
                    ?? __('debug.cli.migrate_dry_run_safe', ['migration' => $name]);
                echo $msg . PHP_EOL;
            }
        }

        echo str_repeat('-', max(20, strlen($title))) . PHP_EOL;

        return $hasWarnings ? 2 : 0;
    }
}
