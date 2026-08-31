<?php

declare(strict_types=1);

namespace App\Database\Schema;

class Grammar
{
    public function compileCreateTable(Blueprint $blueprint, string $driver): string
    {
        $driver = strtolower($driver);
        if ($driver === 'mysql' || $driver === 'mariadb') {
            return $this->compileMysqlCreateTable($blueprint);
        } elseif ($driver === 'pgsql' || $driver === 'postgres' || $driver === 'postgresql') {
            return $this->compilePgsqlCreateTable($blueprint);
        }
        return $this->compileSqliteCreateTable($blueprint);
    }

    private function compileSqliteCreateTable(Blueprint $blueprint): string
    {
        $columns = [];
        $hasSinglePrimary = false;

        foreach ($blueprint->getColumns() as $col) {
            if ($col->primary && $col->autoIncrement) {
                $hasSinglePrimary = true;
                break;
            }
        }

        foreach ($blueprint->getColumns() as $col) {
            $def = "`{$col->name}` ";

            if ($col->primary && $col->autoIncrement) {
                $def .= "INTEGER PRIMARY KEY AUTOINCREMENT";
            } else {
                $def .= $this->mapTypeToSqlite($col->type, $col->length);

                if ($col->primary && !$hasSinglePrimary) {
                    $def .= " PRIMARY KEY";
                }
                if ($col->unique) {
                    $def .= " UNIQUE";
                }
                if (!$col->nullable) {
                    $def .= " NOT NULL";
                }
                if ($col->hasDefault) {
                    $def .= " DEFAULT " . $this->formatDefaultValue($col->default);
                }
            }
            $columns[] = $def;
        }

        // Composite primary keys
        foreach ($blueprint->getPrimaryKeys() as $cols) {
            $escaped = array_map(fn($c) => "`{$c}`", $cols);
            $columns[] = "PRIMARY KEY (" . implode(', ', $escaped) . ")";
        }

        // Uniques
        foreach ($blueprint->getUniques() as $cols) {
            $escaped = array_map(fn($c) => "`{$c}`", $cols);
            $columns[] = "UNIQUE (" . implode(', ', $escaped) . ")";
        }

        // Foreign Keys
        foreach ($blueprint->getForeignKeys() as $fk) {
            $columns[] = "FOREIGN KEY (`{$fk->column}`) REFERENCES `{$fk->onTable}`(`{$fk->refColumn}`) ON DELETE {$fk->onDelete}";
        }

        $ifNotExists = $blueprint->isIfNotExists() ? "IF NOT EXISTS " : "";
        return "CREATE TABLE {$ifNotExists}`{$blueprint->getTable()}` (\n    " . implode(",\n    ", $columns) . "\n)";
    }

    private function compileMysqlCreateTable(Blueprint $blueprint): string
    {
        $columns = [];
        $primaryCols = [];

        foreach ($blueprint->getColumns() as $col) {
            $typeSql = $this->mapTypeToMysql($col);
            $def = "`{$col->name}` {$typeSql}";

            if ($col->unsigned) {
                $def .= " UNSIGNED";
            }
            if ($col->autoIncrement) {
                $def .= " AUTO_INCREMENT";
            }
            if ($col->primary) {
                $primaryCols[] = $col->name;
            }
            if ($col->unique) {
                $def .= " UNIQUE";
            }
            if (!$col->nullable) {
                $def .= " NOT NULL";
            }
            if ($col->hasDefault) {
                $def .= " DEFAULT " . $this->formatDefaultValue($col->default);
            }
            $columns[] = $def;
        }

        // Composite / Explicit Primary Keys
        foreach ($blueprint->getPrimaryKeys() as $cols) {
            $primaryCols = array_merge($primaryCols, $cols);
        }
        $primaryCols = array_unique($primaryCols);
        if (!empty($primaryCols)) {
            $escaped = array_map(fn($c) => "`{$c}`", $primaryCols);
            $columns[] = "PRIMARY KEY (" . implode(', ', $escaped) . ")";
        }

        // Uniques
        foreach ($blueprint->getUniques() as $name => $cols) {
            $escaped = array_map(fn($c) => "`{$c}`", $cols);
            $columns[] = "UNIQUE KEY `{$name}` (" . implode(', ', $escaped) . ")";
        }

        // Indexes
        foreach ($blueprint->getIndexes() as $name => $cols) {
            $escaped = array_map(fn($c) => "`{$c}`", $cols);
            $columns[] = "INDEX `{$name}` (" . implode(', ', $escaped) . ")";
        }

        // Foreign Keys
        foreach ($blueprint->getForeignKeys() as $fk) {
            $fkName = "fk_{$blueprint->getTable()}_{$fk->column}";
            $columns[] = "CONSTRAINT `{$fkName}` FOREIGN KEY (`{$fk->column}`) REFERENCES `{$fk->onTable}` (`{$fk->refColumn}`) ON DELETE {$fk->onDelete}";
        }

        $ifNotExists = $blueprint->isIfNotExists() ? "IF NOT EXISTS " : "";
        $engine = $blueprint->getEngine();
        $charset = $blueprint->getCharset();

        return "CREATE TABLE {$ifNotExists}`{$blueprint->getTable()}` (\n    " . implode(",\n    ", $columns) . "\n) ENGINE={$engine} DEFAULT CHARSET={$charset}";
    }

    private function compilePgsqlCreateTable(Blueprint $blueprint): string
    {
        $columns = [];
        $primaryCols = [];

        foreach ($blueprint->getColumns() as $col) {
            if ($col->primary && $col->autoIncrement) {
                $typeSql = ($col->type === 'biginteger') ? "BIGSERIAL" : "SERIAL";
            } else {
                $typeSql = $this->mapTypeToPgsql($col);
            }

            $def = "\"{$col->name}\" {$typeSql}";

            if ($col->primary) {
                $primaryCols[] = $col->name;
            }
            if ($col->unique) {
                $def .= " UNIQUE";
            }
            if (!$col->nullable) {
                $def .= " NOT NULL";
            }
            if ($col->hasDefault && !($col->primary && $col->autoIncrement)) {
                $def .= " DEFAULT " . $this->formatDefaultValue($col->default);
            }
            $columns[] = $def;
        }

        // Primary Keys
        foreach ($blueprint->getPrimaryKeys() as $cols) {
            $primaryCols = array_merge($primaryCols, $cols);
        }
        $primaryCols = array_unique($primaryCols);
        if (!empty($primaryCols)) {
            $escaped = array_map(fn($c) => "\"{$c}\"", $primaryCols);
            $columns[] = "PRIMARY KEY (" . implode(', ', $escaped) . ")";
        }

        // Uniques
        foreach ($blueprint->getUniques() as $name => $cols) {
            $escaped = array_map(fn($c) => "\"{$c}\"", $cols);
            $columns[] = "CONSTRAINT \"{$name}\" UNIQUE (" . implode(', ', $escaped) . ")";
        }

        // Foreign Keys
        foreach ($blueprint->getForeignKeys() as $fk) {
            $fkName = "fk_{$blueprint->getTable()}_{$fk->column}";
            $columns[] = "CONSTRAINT \"{$fkName}\" FOREIGN KEY (\"{$fk->column}\") REFERENCES \"{$fk->onTable}\" (\"{$fk->refColumn}\") ON DELETE {$fk->onDelete}";
        }

        $ifNotExists = $blueprint->isIfNotExists() ? "IF NOT EXISTS " : "";
        return "CREATE TABLE {$ifNotExists}\"{$blueprint->getTable()}\" (\n    " . implode(",\n    ", $columns) . "\n)";
    }

    private function mapTypeToSqlite(string $type, ?int $length): string
    {
        return match ($type) {
            'integer', 'tinyinteger', 'biginteger', 'boolean' => 'INTEGER',
            'string' => 'VARCHAR(' . ($length ?? 255) . ')',
            'text', 'json' => 'TEXT',
            'datetime', 'timestamp' => 'DATETIME',
            'decimal', 'double', 'float' => 'REAL',
            default => strtoupper($type),
        };
    }

    private function mapTypeToMysql(ColumnDefinition $col): string
    {
        return match ($col->type) {
            'integer' => 'INT',
            'biginteger' => 'BIGINT',
            'tinyinteger', 'boolean' => 'TINYINT(1)',
            'string' => 'VARCHAR(' . ($col->length ?? 255) . ')',
            'text', 'json' => 'TEXT',
            'datetime', 'timestamp' => 'DATETIME',
            'decimal' => 'DECIMAL(' . ($col->precision ?? 8) . ',' . ($col->scale ?? 2) . ')',
            'double' => 'DOUBLE',
            default => strtoupper($col->type),
        };
    }

    private function mapTypeToPgsql(ColumnDefinition $col): string
    {
        return match ($col->type) {
            'integer' => 'INTEGER',
            'biginteger' => 'BIGINT',
            'tinyinteger', 'boolean' => 'BOOLEAN',
            'string' => 'VARCHAR(' . ($col->length ?? 255) . ')',
            'text' => 'TEXT',
            'json' => 'JSONB',
            'datetime', 'timestamp' => 'TIMESTAMP',
            'decimal' => 'DECIMAL(' . ($col->precision ?? 8) . ',' . ($col->scale ?? 2) . ')',
            'double' => 'DOUBLE PRECISION',
            default => strtoupper($col->type),
        };
    }

    private function formatDefaultValue(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_numeric($value)) {
            return (string)$value;
        }
        if (strtoupper((string)$value) === 'CURRENT_TIMESTAMP') {
            return 'CURRENT_TIMESTAMP';
        }
        return "'" . addslashes((string)$value) . "'";
    }
}
