<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Console;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use Throwable;

final class MigrationRunCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationOrchestrator $orchestrator,
        private readonly Translator $translator
    ) {
    }

    public function getName(): string
    {
        return 'migration:run';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.migration_run_desc');
    }

    public function execute(array $args): int
    {
        $platform = (string)($args['platform'] ?? 'mybb');
        $mode = (string)($args['mode'] ?? 'one_off');
        $tenantId = (int)($args['tenant'] ?? 1);
        $connType = isset($args['dump']) ? 'upload_dump' : 'direct_db';

        $config = [
            'host' => (string)($args['host'] ?? '127.0.0.1'),
            'port' => (int)($args['port'] ?? 3306),
            'database' => (string)($args['database'] ?? ''),
            'username' => (string)($args['username'] ?? 'root'),
            'password' => (string)($args['password'] ?? ''),
            'table_prefix' => (string)($args['prefix'] ?? ''),
            'sql_dump_path' => $args['dump'] ?? null,
            'connection_type' => $connType,
        ];

        try {
            fwrite(STDOUT, $this->translator->trans('cli.migration_initializing', ['platform' => $platform, 'mode' => $mode]) . PHP_EOL);
            $run = $this->orchestrator->createRun($tenantId, $platform, $mode, $connType, $config);

            fwrite(STDOUT, $this->translator->trans('cli.migration_analyzing') . PHP_EOL);
            $this->orchestrator->analyze($run->run_uuid);

            $this->orchestrator->saveSelection($run->run_uuid, ['users', 'forums', 'threads', 'posts', 'direct_messages', 'reactions', 'moderation', 'branding']);

            fwrite(STDOUT, $this->translator->trans('cli.migration_starting', ['uuid' => $run->run_uuid]) . PHP_EOL);
            $success = $this->orchestrator->start($run->run_uuid);

            if ($success) {
                fwrite(STDOUT, $this->translator->trans('cli.migration_completed_success') . PHP_EOL);
                return 0;
            }

            fwrite(STDERR, $this->translator->trans('cli.migration_failed', ['error' => $this->translator->trans('cli.migration_step_failed')]) . PHP_EOL);
            return 1;
        } catch (Throwable $e) {
            fwrite(STDERR, $this->translator->trans('cli.migration_failed', ['error' => $e->getMessage()]) . PHP_EOL);
            return 1;
        }
    }
}
