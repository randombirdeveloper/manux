<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Console;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use Throwable;

final class MigrationAnalyzeCommand implements CommandInterface
{
    public function __construct(
        private readonly MigrationOrchestrator $orchestrator,
        private readonly Translator $translator
    ) {
    }

    public function getName(): string
    {
        return 'migration:analyze';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.migration_analyze_desc');
    }

    public function execute(array $args): int
    {
        $platform = (string)($args['platform'] ?? 'mybb');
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
            $run = $this->orchestrator->createRun(1, $platform, 'one_off', $connType, $config);
            $result = $this->orchestrator->analyze($run->run_uuid);

            fwrite(STDOUT, "=== Migration Source Analysis ({$platform}) ===" . PHP_EOL);
            fwrite(STDOUT, "Detected Version: " . ($result['schema']['detected_version'] ?? 'Unknown') . PHP_EOL);
            fwrite(STDOUT, "Table Prefix: " . ($result['schema']['table_prefix'] ?? 'None') . PHP_EOL);
            fwrite(STDOUT, "--- Inventory Counts ---" . PHP_EOL);
            foreach (($result['inventory']['counts'] ?? []) as $entity => $count) {
                fwrite(STDOUT, "  - {$entity}: {$count}" . PHP_EOL);
            }
            fwrite(STDOUT, "Estimated Disk Size: " . round(($result['inventory']['estimated_disk_bytes'] ?? 0) / 1048576, 2) . " MB" . PHP_EOL);
            fwrite(STDOUT, "Analysis Run UUID: {$run->run_uuid}" . PHP_EOL);

            return 0;
        } catch (Throwable $e) {
            fwrite(STDERR, $this->translator->trans('cli.migration_failed', ['error' => $e->getMessage()]) . PHP_EOL);
            return 1;
        }
    }
}
