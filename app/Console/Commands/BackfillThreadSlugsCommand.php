<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Path;
use App\Database\Connection;
use App\I18n\Translator;
use App\Services\ThreadSlugService;
use PDO;
use Throwable;

class BackfillThreadSlugsCommand implements CommandInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function getName(): string
    {
        return 'threads:backfill-slugs';
    }

    public function getDescription(): string
    {
        return 'Re-generates canonical thread slugs from title and ID with preview, rollback logging, and resume support.';
    }

    public function execute(array $args): int
    {
        $dryRun = in_array('--dry-run', $args, true);
        $resume = in_array('--resume', $args, true);
        $chunkSize = 100;
        $rollbackFile = null;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--chunk=')) {
                $chunkSize = max(1, (int)substr($arg, 8));
            } elseif (str_starts_with($arg, '--rollback=')) {
                $rollbackFile = substr($arg, 11);
            }
        }

        if ($rollbackFile !== null) {
            return $this->executeRollback($rollbackFile, $dryRun);
        }

        return $this->executeBackfill($chunkSize, $dryRun, $resume);
    }

    private function executeBackfill(int $chunkSize, bool $dryRun, bool $resume): int
    {
        $pdo = $this->connection->getPdo();

        echo $dryRun ? "[DRY RUN] Scanning threads for slug updates...\n" : "Backfilling thread slugs (chunk size: {$chunkSize})...\n";

        $lastId = 0;
        $totalScanned = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;
        $rollbackEntries = [];

        $selectStmt = $pdo->prepare('SELECT id, title, slug FROM threads WHERE id > :last_id ORDER BY id ASC LIMIT :limit');
        $updateStmt = $dryRun ? null : $pdo->prepare('UPDATE threads SET slug = :slug WHERE id = :id');

        while (true) {
            $selectStmt->bindValue(':last_id', $lastId, PDO::PARAM_INT);
            $selectStmt->bindValue(':limit', $chunkSize, PDO::PARAM_INT);
            $selectStmt->execute();
            $rows = $selectStmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                break;
            }

            if (!$dryRun) {
                $pdo->beginTransaction();
            }

            try {
                foreach ($rows as $row) {
                    $totalScanned++;
                    $id = (int)$row['id'];
                    $title = (string)($row['title'] ?? '');
                    $oldSlug = (string)($row['slug'] ?? '');
                    $lastId = $id;

                    $newSlug = ThreadSlugService::generate($title, $id);

                    if ($oldSlug === $newSlug) {
                        $totalSkipped++;
                        continue;
                    }

                    if ($resume && str_ends_with($oldSlug, '-' . $id) && $oldSlug === $newSlug) {
                        $totalSkipped++;
                        continue;
                    }

                    $rollbackEntries[] = [
                        'id' => $id,
                        'title' => $title,
                        'old_slug' => $oldSlug,
                        'new_slug' => $newSlug,
                    ];

                    if (!$dryRun && $updateStmt !== null) {
                        $updateStmt->execute([
                            ':slug' => $newSlug,
                            ':id' => $id,
                        ]);
                    }

                    $totalUpdated++;
                    if ($totalUpdated <= 10 || $dryRun) {
                        echo sprintf("  #%-6d: %s -> %s\n", $id, $oldSlug, $newSlug);
                    }
                }

                if (!$dryRun) {
                    $pdo->commit();
                }
            } catch (Throwable $e) {
                if (!$dryRun && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                echo "Error processing batch at ID {$lastId}: " . $e->getMessage() . "\n";
                return 1;
            }
        }

        $summaryText = "================ Summary ================";
        echo "\n{$summaryText}\n";
        echo "Total scanned : {$totalScanned}\n";
        echo "Total updated : {$totalUpdated}\n";
        echo "Total skipped : {$totalSkipped}\n";

        if (!empty($rollbackEntries)) {
            $logsDir = Path::storage('logs');
            if (!is_dir($logsDir)) {
                @mkdir($logsDir, 0775, true);
            }

            $logFilename = sprintf(
                'thread_slug_backfill_%s_%s.json',
                date('Ymd_His'),
                $dryRun ? 'dryrun' : 'applied'
            );
            $logPath = $logsDir . '/' . $logFilename;

            $logPayload = [
                'created_at' => date('Y-m-d H:i:s'),
                'dry_run' => $dryRun,
                'total_updated' => $totalUpdated,
                'entries' => $rollbackEntries,
            ];

            file_put_contents($logPath, json_encode($logPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            echo "Rollback log  : {$logPath}\n";
        }

        echo "=========================================\n";

        return 0;
    }

    private function executeRollback(string $rollbackFilePath, bool $dryRun): int
    {
        $resolvedPath = file_exists($rollbackFilePath) ? $rollbackFilePath : Path::storage('logs/' . ltrim($rollbackFilePath, '/'));
        if (!file_exists($resolvedPath)) {
            echo "Rollback file not found: {$rollbackFilePath}\n";
            return 1;
        }

        $content = file_get_contents($resolvedPath);
        if ($content === false) {
            echo "Failed to read rollback file: {$resolvedPath}\n";
            return 1;
        }

        $data = json_decode($content, true);
        if (!is_array($data) || !isset($data['entries']) || !is_array($data['entries'])) {
            echo "Invalid rollback file structure: {$resolvedPath}\n";
            return 1;
        }

        $entries = $data['entries'];
        echo ($dryRun ? "[DRY RUN] " : "") . "Rolling back " . count($entries) . " thread slugs from {$resolvedPath}...\n";

        $pdo = $this->connection->getPdo();
        $updateStmt = $dryRun ? null : $pdo->prepare('UPDATE threads SET slug = :slug WHERE id = :id');

        if (!$dryRun) {
            $pdo->beginTransaction();
        }

        try {
            $restoredCount = 0;
            foreach ($entries as $entry) {
                $id = (int)($entry['id'] ?? 0);
                $oldSlug = (string)($entry['old_slug'] ?? '');
                if ($id <= 0 || $oldSlug === '') {
                    continue;
                }

                if (!$dryRun && $updateStmt !== null) {
                    $updateStmt->execute([
                        ':slug' => $oldSlug,
                        ':id' => $id,
                    ]);
                }
                $restoredCount++;
            }

            if (!$dryRun) {
                $pdo->commit();
            }

            echo "Successfully restored {$restoredCount} thread slugs.\n";
            return 0;
        } catch (Throwable $e) {
            if (!$dryRun && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errPrefix = "Rollback failed: ";
            echo "{$errPrefix}" . $e->getMessage() . "\n";
            return 1;
        }
    }
}
