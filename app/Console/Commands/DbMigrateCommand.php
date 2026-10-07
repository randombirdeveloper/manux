<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\MigrationRunner;
use App\I18n\Translator;
use App\Security\PermissionSynchronizer;
use Throwable;

final class DbMigrateCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationRunner $runner,
        private readonly Translator $translator,
        private readonly ?PermissionSynchronizer $permissionSynchronizer = null
    ) {
    }

    public function getName(): string
    {
        return 'db:migrate';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.db_migrate_desc');
    }

    public function execute(array $args): int
    {
        try {
            $executed = $this->runner->runUp();
            $synchronizer = $this->permissionSynchronizer ?? new PermissionSynchronizer();
            $report = $synchronizer->sync($this->runner->getConnection());

            $key = $executed === [] ? 'cli.migration_up_to_date' : 'cli.migration_applied';
            fwrite(STDOUT, $this->translator->trans($key, ['count' => count($executed)]) . PHP_EOL);

            if (!empty($report->unknownPermissions)) {
                fwrite(STDOUT, '[INFO] Preserved unknown database permissions: ' . implode(', ', $report->unknownPermissions) . PHP_EOL);
            }

            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, $this->translator->trans('cli.migration_failed', ['error' => $exception->getMessage()]) . PHP_EOL);
            return 1;
        }
    }
}
