<?php

declare(strict_types=1);

namespace App\Database\Backup;

use App\Database\Connection;
use App\Database\Dialects\DialectFactory;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class DatabaseBackupService
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function exportSql(string $destinationPath): void
    {
        $pdo = $this->connection->getPdo();
        $dialect = DialectFactory::fromPdo($pdo);
        $output = $dialect->exportDatabaseSql($pdo);

        $dir = dirname($destinationPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        file_put_contents($destinationPath, $output);
    }

    public function restoreSql(string $sourcePath): void
    {
        if (!file_exists($sourcePath)) {
            throw new InvalidArgumentException("Backup file does not exist: {$sourcePath}");
        }

        $content = (string)file_get_contents($sourcePath);
        $pdo = $this->connection->getPdo();

        if (!($pdo instanceof PDO)) {
            return;
        }

        $dialect = DialectFactory::fromPdo($pdo);
        $queries = $this->splitSqlStatements($content);

        $dialect->setForeignKeyChecks($pdo, false);

        try {
            foreach ($queries as $q) {
                $trimmed = trim($q);
                if ($trimmed !== '') {
                    $pdo->exec($trimmed);
                }
            }
        } catch (Throwable $e) {
            try {
                $dialect->setForeignKeyChecks($pdo, true);
            } catch (Throwable $fkError) {
                error_log('[backup.restore] reset fk warning: ' . $fkError->getMessage());
            }
            throw new RuntimeException('Database restore failed: ' . $e->getMessage(), 0, $e);
        }

        $dialect->setForeignKeyChecks($pdo, true);
    }

    public function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $length = strlen($sql);
        $inSingleQuote = false;
        $inDoubleQuote = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($char === "\n" || $char === "\r") {
                    $inLineComment = false;
                }
                continue;
            }

            if ($inBlockComment) {
                if ($char === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }

            if (!$inSingleQuote && !$inDoubleQuote && !$inBacktick) {
                if ($char === '-' && $next === '-') {
                    $inLineComment = true;
                    $i++;
                    continue;
                }
                if ($char === '#') {
                    $inLineComment = true;
                    continue;
                }
                if ($char === '/' && $next === '*') {
                    $inBlockComment = true;
                    $i++;
                    continue;
                }
            }

            if ($char === "'" && !$inDoubleQuote && !$inBacktick) {
                if ($inSingleQuote) {
                    if ($next === "'") {
                        $current .= "''";
                        $i++;
                        continue;
                    }
                    $escapeCount = 0;
                    $backTrack = $i - 1;
                    while ($backTrack >= 0 && $sql[$backTrack] === '\\') {
                        $escapeCount++;
                        $backTrack--;
                    }
                    if ($escapeCount % 2 === 0) {
                        $inSingleQuote = false;
                    }
                } else {
                    $inSingleQuote = true;
                }
                $current .= $char;
                continue;
            }

            if ($char === '"' && !$inSingleQuote && !$inBacktick) {
                if ($inDoubleQuote) {
                    $escapeCount = 0;
                    $backTrack = $i - 1;
                    while ($backTrack >= 0 && $sql[$backTrack] === '\\') {
                        $escapeCount++;
                        $backTrack--;
                    }
                    if ($escapeCount % 2 === 0) {
                        $inDoubleQuote = false;
                    }
                } else {
                    $inDoubleQuote = true;
                }
                $current .= $char;
                continue;
            }

            if ($char === '`' && !$inSingleQuote && !$inDoubleQuote) {
                if ($inBacktick) {
                    if ($next === '`') {
                        $current .= '``';
                        $i++;
                        continue;
                    }
                    $inBacktick = false;
                } else {
                    $inBacktick = true;
                }
                $current .= $char;
                continue;
            }

            if ($char === ';' && !$inSingleQuote && !$inDoubleQuote && !$inBacktick) {
                $trimmed = trim($current);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $current = '';
                continue;
            }

            $current .= $char;
        }

        $finalTrim = trim($current);
        if ($finalTrim !== '') {
            $statements[] = $finalTrim;
        }

        return $statements;
    }
}
