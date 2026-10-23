<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Source;

use App\Core\Path;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use PDO;
use RuntimeException;

final class ScratchDatabaseManager
{
    private string $scratchDir;

    public function __construct(?string $scratchDir = null)
    {
        $this->scratchDir = $scratchDir ?? Path::storage('scratch');
        if (!is_dir($this->scratchDir)) {
            @mkdir($this->scratchDir, 0775, true);
        }
    }

    public function createFromDump(string $sqlFilePath, string $runUuid, string $tablePrefix = ''): SourceConnectionInterface
    {
        if (str_contains($sqlFilePath, '..') || str_contains($sqlFilePath, "\0") || !preg_match('/\.(sql|sql\.gz)$/i', $sqlFilePath)) {
            throw new RuntimeException('Invalid SQL dump file path.');
        }
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $runUuid)) {
            throw new RuntimeException('Invalid migration run identifier.');
        }
        if (!file_exists($sqlFilePath)) {
            throw new RuntimeException("SQL dump file not found: {$sqlFilePath}");
        }

        $scratchFile = "{$this->scratchDir}/migration_{$runUuid}.sqlite";
        if (file_exists($scratchFile)) {
            @unlink($scratchFile);
        }

        $pdo = new PDO("sqlite:{$scratchFile}", null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $pdo->exec("PRAGMA journal_mode = OFF; PRAGMA synchronous = 0; PRAGMA cache_size = 10000;");

        $this->importSqlDumpStream($pdo, $sqlFilePath);

        return new PdoSourceConnection($pdo, $tablePrefix);
    }

    public function cleanup(string $runUuid): void
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $runUuid)) {
            return;
        }
        $scratchFile = "{$this->scratchDir}/migration_{$runUuid}.sqlite";
        if (file_exists($scratchFile)) {
            @unlink($scratchFile);
        }
    }

    private function importSqlDumpStream(PDO $pdo, string $sqlFilePath): void
    {
        $handle = str_ends_with($sqlFilePath, '.gz')
            ? gzopen($sqlFilePath, 'rb')
            : fopen($sqlFilePath, 'rb');

        if (!$handle) {
            throw new RuntimeException("Unable to open SQL file stream: {$sqlFilePath}");
        }

        $isGz = str_ends_with($sqlFilePath, '.gz');
        $buffer = '';
        $inMultiLineComment = false;

        $pdo->beginTransaction();
        $counter = 0;

        while (!($isGz ? gzeof($handle) : feof($handle))) {
            $line = $isGz ? gzgets($handle, 65536) : fgets($handle, 65536);
            if ($line === false) {
                break;
            }

            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (str_starts_with($trimmed, '/*') && str_ends_with($trimmed, '*/;')) {
                continue;
            }

            if (str_starts_with($trimmed, '/*')) {
                $inMultiLineComment = true;
            }

            if ($inMultiLineComment) {
                if (str_contains($trimmed, '*/')) {
                    $inMultiLineComment = false;
                }
                continue;
            }

            $buffer .= $line;

            if (str_ends_with(rtrim($buffer), ';')) {
                $statement = trim($buffer);
                $buffer = '';

                $converted = $this->convertMySqlToSqlite($statement);
                if ($converted !== null && $converted !== '') {
                    try {
                        $pdo->exec($converted);
                        $counter++;
                        if ($counter % 1000 === 0) {
                            $pdo->commit();
                            $pdo->beginTransaction();
                        }
                    } catch (\Throwable $e) {
                        error_log('[migration] ' . $e->getMessage());
                    }
                }
            }
        }

        if ($isGz) {
            gzclose($handle);
        } else {
            fclose($handle);
        }

        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
    }

    private function convertMySqlToSqlite(string $sql): ?string
    {
        $upper = strtoupper(ltrim($sql));
        if (
            str_starts_with($upper, 'SET ')
            || str_starts_with($upper, 'LOCK TABLES')
            || str_starts_with($upper, 'UNLOCK TABLES')
            || str_starts_with($upper, '/*!')
            || str_starts_with($upper, 'START TRANSACTION')
            || str_starts_with($upper, 'COMMIT')
            || str_starts_with($upper, 'ATTACH')
            || str_starts_with($upper, 'DETACH')
            || str_starts_with($upper, 'PRAGMA')
            || preg_match('/\b(ATTACH\s+DATABASE|DETACH\s+DATABASE|PRAGMA\s+)\b/i', $sql)
        ) {
            return null;
        }

        if (str_starts_with($upper, 'CREATE TABLE')) {
            $clean = preg_replace('/ENGINE\s*=\s*[A-Za-z0-9_]+/i', '', $sql);
            $clean = preg_replace('/DEFAULT\s+CHARSET\s*=\s*[A-Za-z0-9_]+/i', '', (string)$clean);
            $clean = preg_replace('/COLLATE\s*=\s*[A-Za-z0-9_]+/i', '', (string)$clean);
            $clean = preg_replace('/AUTO_INCREMENT\s*=\s*\d+/i', '', (string)$clean);
            $clean = preg_replace('/AUTO_INCREMENT/i', 'AUTOINCREMENT', (string)$clean);
            $clean = preg_replace('/unsigned/i', '', (string)$clean);
            $clean = preg_replace('/int\(\d+\)/i', 'INTEGER', (string)$clean);
            $clean = preg_replace('/tinyint\(\d+\)/i', 'INTEGER', (string)$clean);
            $clean = preg_replace('/smallint\(\d+\)/i', 'INTEGER', (string)$clean);
            $clean = preg_replace('/mediumint\(\d+\)/i', 'INTEGER', (string)$clean);
            $clean = preg_replace('/bigint\(\d+\)/i', 'INTEGER', (string)$clean);
            $clean = preg_replace('/mediumtext|longtext/i', 'TEXT', (string)$clean);
            $clean = preg_replace('/mediumblob|longblob/i', 'BLOB', (string)$clean);
            $clean = preg_replace('/,\s*KEY\s+[^\(]+\([^\)]+\)/i', '', (string)$clean);
            $clean = preg_replace('/,\s*UNIQUE\s+KEY\s+[^\(]+\([^\)]+\)/i', '', (string)$clean);
            $clean = preg_replace('/,\s*FULLTEXT\s+KEY\s+[^\(]+\([^\)]+\)/i', '', (string)$clean);
            return (string)$clean;
        }

        return $sql;
    }
}
