<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Path;
use App\Database\Config\DatabaseConfigResolver;
use App\Database\Connection;
use App\Database\LiveMigration\DataIntegrityVerifier;
use App\Database\LiveMigration\SnapshotReplicator;
use App\Database\MigrationRunner;
use App\Domain\Enums\DatabaseDriver;
use App\I18n\Translator;
use Throwable;

final class DatabaseTransferCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null,
        private readonly ?Connection $sourceConnection = null,
        private readonly ?Connection $targetConnection = null
    ) {
    }

    public function getName(): string
    {
        return 'db:transfer';
    }

    public function getDescription(): string
    {
        return $this->trans('cli.db_transfer_desc');
    }

    public function execute(array $args): int
    {
        $from = DatabaseDriver::SQLITE->value;
        $to = DatabaseDriver::MARIADB->value;
        $dryRun = false;
        $resume = false;
        $chunkSize = 500;
        $verify = true;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--from=')) {
                $from = strtolower(trim(substr($arg, 7)));
            } elseif (str_starts_with($arg, '--to=')) {
                $to = strtolower(trim(substr($arg, 5)));
            } elseif ($arg === '--dry-run') {
                $dryRun = true;
            } elseif ($arg === '--resume') {
                $resume = true;
            } elseif (str_starts_with($arg, '--chunk-size=')) {
                $chunkSize = max(50, (int)substr($arg, 13));
            } elseif ($arg === '--skip-verify') {
                $verify = false;
            }
        }

        $from = DatabaseConfigResolver::normalizeDriverFamily($from);
        $to = DatabaseConfigResolver::normalizeDriverFamily($to);

        if ($from === $to) {
            echo $this->trans('cli.command_failed', ['error' => $this->trans('cli.db_transfer_identical_drivers')]) . PHP_EOL;
            return 1;
        }

        echo $this->trans('cli.db_transfer_started', [
            'from' => $from,
            'to' => $to,
            'dry_run' => $dryRun ? 'true' : 'false',
        ]) . PHP_EOL;

        try {
            $sourceConn = $this->sourceConnection ?? $this->createConnectionForDriver($from);
            $sourcePdo = $sourceConn->getPdo();

            $verifier = new DataIntegrityVerifier();
            $replicator = new SnapshotReplicator($chunkSize);
            $tables = $this->filterTransferTables($replicator->discoverTables($sourcePdo));

            if ($dryRun) {
                $totalRows = 0;
                foreach ($tables as $t) {
                    $totalRows += $verifier->getTableRowCount($sourcePdo, $t);
                }
                echo $this->trans('cli.db_transfer_dry_run', [
                    'tables' => (string)count($tables),
                    'rows' => (string)$totalRows,
                ]) . PHP_EOL;
                return 0;
            }

            $targetConn = $this->targetConnection ?? $this->createConnectionForDriver($to);
            $targetPdo = $targetConn->getPdo();

            $targetRunner = new MigrationRunner($targetConn);
            $targetRunner->runUp();

            $tablesToCopy = $tables;
            if ($resume) {
                $tablesToCopy = [];
                foreach ($tables as $t) {
                    $targetCount = $verifier->getTableRowCount($targetPdo, $t);
                    if ($targetCount === 0) {
                        $tablesToCopy[] = $t;
                    }
                }
            }

            $stats = $replicator->replicateTables($sourcePdo, $targetPdo, $tablesToCopy);

            $manifestData = [
                'timestamp' => date('c'),
                'from_driver' => $from,
                'to_driver' => $to,
                'tables_replicated' => $stats['tables_replicated'],
                'rows_copied' => $stats['rows_copied'],
                'duration_ms' => $stats['duration_ms'],
                'tables' => $stats['tables'],
            ];

            if ($verify) {
                $verification = $verifier->verifyParity($sourcePdo, $targetPdo, $tables);
                $manifestData['verification'] = $verification;

                if ($verification['is_consistent']) {
                    echo $this->trans('cli.db_transfer_parity_matched', [
                        'tables' => (string)$verification['total_tables'],
                    ]) . PHP_EOL;
                } else {
                    echo $this->trans('cli.db_transfer_parity_mismatched') . PHP_EOL;
                    return 1;
                }
            }

            $manifestPath = Path::storage('database_transfer_rollback.json');
            file_put_contents($manifestPath, json_encode($manifestData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);

            echo $this->trans('cli.db_transfer_manifest_written', ['path' => $manifestPath]) . PHP_EOL;
            echo $this->trans('cli.db_transfer_success', [
                'tables' => (string)$stats['tables_replicated'],
                'rows' => (string)$stats['rows_copied'],
                'duration' => (string)$stats['duration_ms'],
            ]) . PHP_EOL;

            return 0;
        } catch (Throwable $e) {
            echo $this->trans('cli.db_transfer_failed', ['error' => $e->getMessage()]) . PHP_EOL;
            return 1;
        }
    }

    private function createConnectionForDriver(string $driver): Connection
    {
        $resolved = DatabaseConfigResolver::resolve();
        $config = $resolved['connections'][$driver] ?? ['driver' => $driver];
        return new Connection($config);
    }

    private function filterTransferTables(array $tables): array
    {
        $filtered = [];
        foreach ($tables as $name) {
            $tableName = (string)$name;
            if ($tableName !== '' && !in_array($tableName, ['migrations', 'migration_locks'], true)) {
                $filtered[] = $tableName;
            }
        }
        sort($filtered);
        return $filtered;
    }

    private function trans(string $key, array $replace = []): string
    {
        if ($this->translator !== null) {
            return $this->translator->trans($key, $replace);
        }

        if (function_exists('__')) {
            return __($key, $replace);
        }

        return $key;
    }
}
