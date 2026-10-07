<?php

declare(strict_types=1);

namespace App\Database\Backup;

use App\Database\Connection;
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
        $driver = $this->connection->getDriver();
        $isSqlite = $driver === 'sqlite' || $this->connection->isSqlite();

        $output = '';

        if ($isSqlite) {
            $tablesStmt = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            $tables = $tablesStmt ? $tablesStmt->fetchAll(PDO::FETCH_ASSOC) : [];

            foreach ($tables as $t) {
                $tableName = (string)$t['name'];
                $tableSql = (string)$t['sql'];

                $output .= "DROP TABLE IF EXISTS `{$tableName}`;\n";
                $output .= "{$tableSql};\n\n";

                $rowsStmt = $pdo->query("SELECT * FROM `{$tableName}`");
                if ($rowsStmt) {
                    $rows = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($rows as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $cols = array_map(fn ($col) => "`" . str_replace("`", "``", (string)$col) . "`", array_keys($row));
                        $vals = array_map(function ($val) use ($pdo) {
                            if ($val === null) {
                                return "NULL";
                            }
                            return $pdo->quote((string)$val);
                        }, array_values($row));

                        $output .= "INSERT INTO `{$tableName}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
                    }
                    $output .= "\n";
                }
            }
        } else {
            $output .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
            $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStmt ? $tablesStmt->fetchAll(PDO::FETCH_NUM) : [];

            foreach ($tables as $t) {
                $tableName = (string)$t[0];
                $output .= "DROP TABLE IF EXISTS `{$tableName}`;\n";

                $createStmt = $pdo->query("SHOW CREATE TABLE `{$tableName}`");
                if ($createStmt) {
                    $createRows = $createStmt->fetchAll(PDO::FETCH_NUM);
                    $createRow = $createRows[0] ?? null;
                    if ($createRow && isset($createRow[1])) {
                        $output .= "{$createRow[1]};\n\n";
                    }
                }

                $rowsStmt = $pdo->query("SELECT * FROM `{$tableName}`");
                if ($rowsStmt) {
                    $rows = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($rows as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $cols = array_map(fn ($col) => "`" . str_replace("`", "``", (string)$col) . "`", array_keys($row));
                        $vals = array_map(function ($val) use ($pdo) {
                            if ($val === null) {
                                return "NULL";
                            }
                            return $pdo->quote((string)$val);
                        }, array_values($row));

                        $output .= "INSERT INTO `{$tableName}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
                    }
                    $output .= "\n";
                }
            }
            $output .= "SET FOREIGN_KEY_CHECKS=1;\n";
        }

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
        $isSqlite = $this->connection->isSqlite();

        if (!($pdo instanceof PDO)) {
            return;
        }

        $queries = $this->splitSqlStatements($content);

        if (!$isSqlite) {
            $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
        }

        try {
            foreach ($queries as $q) {
                $trimmed = trim($q);
                if ($trimmed !== '') {
                    $pdo->exec($trimmed);
                }
            }
        } catch (Throwable $e) {
            if (!$isSqlite) {
                try {
                    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
                } catch (Throwable $fkError) {
                    error_log('[backup.restore] reset fk warning: ' . $fkError->getMessage());
                }
            }
            throw new RuntimeException("Database restore failed: " . $e->getMessage(), 0, $e);
        }

        if (!$isSqlite) {
            $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
        }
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
