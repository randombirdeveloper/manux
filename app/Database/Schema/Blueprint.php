<?php

declare(strict_types=1);

namespace App\Database\Schema;

class Blueprint
{
    private string $table;
    
    private array $columns = [];
    
    private array $primaryKeys = [];
    
    private array $uniques = [];
    
    private array $indexes = [];
    
    private array $foreignKeys = [];
    private bool $ifNotExists = true;
    private string $engine = 'InnoDB';
    private string $charset = 'utf8mb4';
    private string $collation = 'utf8mb4_unicode_ci';

    public function __construct(string $table)
    {
        $this->table = $table;
    }

    public function getTable(): string
    {
        return $this->table;
    }

    public function ifNotExists(bool $value = true): self
    {
        $this->ifNotExists = $value;
        return $this;
    }

    public function isIfNotExists(): bool
    {
        return $this->ifNotExists;
    }

    public function getEngine(): string
    {
        return $this->engine;
    }

    public function getCharset(): string
    {
        return $this->charset;
    }

    public function getCollation(): string
    {
        return $this->collation;
    }

    public function id(string $column = 'id'): ColumnDefinition
    {
        return $this->addColumn($column, 'integer')->primary()->autoIncrement();
    }

    public function bigId(string $column = 'id'): ColumnDefinition
    {
        return $this->addColumn($column, 'biginteger')->primary()->autoIncrement();
    }

    public function string(string $column, int $length = 255): ColumnDefinition
    {
        return $this->addColumn($column, 'string', $length);
    }

    public function text(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'text');
    }

    public function integer(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'integer');
    }

    public function bigInteger(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'biginteger');
    }

    public function tinyInteger(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'tinyinteger');
    }

    public function boolean(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'boolean');
    }

    public function dateTime(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'datetime');
    }

    public function timestamp(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'timestamp');
    }

    public function timestamps(): void
    {
        $this->dateTime('created_at')->default('CURRENT_TIMESTAMP');
        $this->dateTime('updated_at')->default('CURRENT_TIMESTAMP');
    }

    public function decimal(string $column, int $precision = 8, int $scale = 2): ColumnDefinition
    {
        $col = $this->addColumn($column, 'decimal');
        $col->precision = $precision;
        $col->scale = $scale;
        return $col;
    }

    public function double(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'double');
    }

    public function json(string $column): ColumnDefinition
    {
        return $this->addColumn($column, 'json');
    }

    public function addColumn(string $name, string $type, ?int $length = null): ColumnDefinition
    {
        $column = new ColumnDefinition($name, $type, $length);
        $this->columns[] = $column;
        return $column;
    }

    
    public function addColumns(array $definitions): void
    {
        foreach ($definitions as $name => $config) {
            if (is_string($config)) {
                $type = $config;
                $config = ['type' => $type];
            } else {
                $type = $config['type'] ?? 'string';
            }

            $col = $this->addColumn($name, $type, $config['length'] ?? null);

            if (!empty($config['nullable'])) {
                $col->nullable();
            }
            if (array_key_exists('default', $config)) {
                $col->default($config['default']);
            }
            if (!empty($config['primary']) || !empty($config['pk'])) {
                $col->primary();
            }
            if (!empty($config['autoincrement']) || !empty($config['auto_increment'])) {
                $col->autoIncrement();
            }
            if (!empty($config['unique'])) {
                $col->unique();
            }
            if (!empty($config['unsigned'])) {
                $col->unsigned();
            }
        }
    }

    public function primary(array|string $columns, ?string $name = null): self
    {
        $cols = (array)$columns;
        $keyName = $name ?? ($this->table . '_primary');
        $this->primaryKeys[$keyName] = $cols;
        return $this;
    }

    public function unique(array|string $columns, ?string $name = null): self
    {
        $cols = (array)$columns;
        $keyName = $name ?? ('uq_' . $this->table . '_' . implode('_', $cols));
        if (strlen($keyName) > 64) {
            $keyName = 'uq_' . substr(hash('xxh128', $keyName), 0, 16) . '_' . substr($this->table, 0, 40);
        }
        $this->uniques[$keyName] = $cols;
        return $this;
    }

    public function index(array|string $columns, ?string $name = null): self
    {
        $cols = (array)$columns;
        $keyName = $name ?? ('idx_' . $this->table . '_' . implode('_', $cols));
        if (strlen($keyName) > 64) {
            $keyName = 'idx_' . substr(hash('xxh128', $keyName), 0, 16) . '_' . substr($this->table, 0, 39);
        }
        $this->indexes[$keyName] = $cols;
        return $this;
    }

    public function foreign(string $column): ForeignKeyDefinition
    {
        $fk = new ForeignKeyDefinition($column);
        $this->foreignKeys[] = $fk;
        return $fk;
    }

    
    public function getColumns(): array
    {
        return $this->columns;
    }

    public function getPrimaryKeys(): array
    {
        return $this->primaryKeys;
    }

    public function getUniques(): array
    {
        return $this->uniques;
    }

    public function getIndexes(): array
    {
        return $this->indexes;
    }

    
    public function getForeignKeys(): array
    {
        return $this->foreignKeys;
    }
}
