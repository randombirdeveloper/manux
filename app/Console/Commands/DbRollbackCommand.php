<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\MigrationRunner;
use App\I18n\Translator;
use Throwable;

final class DbRollbackCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationRunner $runner,
        private readonly Translator $translator
    ) {
    }

    public function getName(): string
    {
        return 'db:rollback';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.db_rollback_desc');
    }

    public function execute(array $args): int
    {
        try {
            $rolledBack = $this->runner->rollback();
            $key = $rolledBack === [] ? 'cli.rollback_up_to_date' : 'cli.rollback_completed';
            fwrite(STDOUT, $this->translator->trans($key, ['count' => count($rolledBack)]) . PHP_EOL);
            return 0;
        } catch (Throwable $exception) {
            fwrite(STDERR, $this->translator->trans('cli.rollback_failed', ['error' => $exception->getMessage()]) . PHP_EOL);
            return 1;
        }
    }
}
