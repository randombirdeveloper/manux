<?php

declare(strict_types=1);

namespace App\Database\Query;

use Closure;

final class JoinClause
{
    private string $type;
    private string $table;
    private ?string $alias = null;
    private array $clauses = [];
    private array $bindings = [];
    private int $paramCounter = 0;

    public function __construct(string $type, string $table, ?string $alias = null)
    {
        $this->type = strtoupper($type);
        $this->table = $table;
        $this->alias = $alias;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTable(): string
    {
        return $this->table;
    }

    public function getAlias(): ?string
    {
        return $this->alias;
    }

    public function getClauses(): array
    {
        return $this->clauses;
    }

    public function getBindings(): array
    {
        return $this->bindings;
    }

    public function on(string $first, string $operator, string|Expression $second, string $boolean = 'AND'): self
    {
        $this->clauses[] = [
            'type' => 'on',
            'first' => $first,
            'operator' => $operator,
            'second' => (string)$second,
            'boolean' => strtoupper($boolean),
        ];
        return $this;
    }

    public function orOn(string $first, string $operator, string|Expression $second): self
    {
        return $this->on($first, $operator, $second, 'OR');
    }

    public function whereColumn(string $first, string $operator, string|Expression $second, string $boolean = 'AND'): self
    {
        return $this->on($first, $operator, $second, $boolean);
    }

    public function orWhereColumn(string $first, string $operator, string|Expression $second): self
    {
        return $this->orOn($first, $operator, $second);
    }

    public function where(string|Closure $column, mixed $operator = null, mixed $value = null, string $boolean = 'AND'): self
    {
        if ($column instanceof Closure) {
            $nested = new self($this->type, $this->table, $this->alias);
            $column($nested);
            $nestedClauses = [];
            foreach ($nested->getClauses() as $idx => $clause) {
                $p = $idx === 0 ? '' : $clause['boolean'] . ' ';
                if ($clause['type'] === 'on') {
                    $nestedClauses[] = $p . SqlCompiler::escapeColumn($clause['first']) . ' ' . $clause['operator'] . ' ' . SqlCompiler::escapeColumn($clause['second']);
                } elseif ($clause['type'] === 'where') {
                    $nestedClauses[] = $p . SqlCompiler::escapeColumn($clause['column']) . ' ' . $clause['operator'] . ' :' . $clause['param'];
                } elseif ($clause['type'] === 'null') {
                    $not = $clause['not'] ? 'NOT NULL' : 'NULL';
                    $nestedClauses[] = $p . SqlCompiler::escapeColumn($clause['column']) . ' IS ' . $not;
                } elseif ($clause['type'] === 'raw') {
                    $nestedClauses[] = $p . '(' . $clause['sql'] . ')';
                }
            }
            if (!empty($nestedClauses)) {
                $this->clauses[] = [
                    'type' => 'raw',
                    'sql' => implode(' ', $nestedClauses),
                    'boolean' => strtoupper($boolean),
                ];
                foreach ($nested->getBindings() as $k => $v) {
                    $this->bindings[$k] = $v;
                }
            }
            return $this;
        }

        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }

        $paramName = 'join_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $column) . '_' . $this->paramCounter++;
        $this->bindings[$paramName] = is_bool($value) ? ($value ? 1 : 0) : $value;

        $this->clauses[] = [
            'type' => 'where',
            'column' => $column,
            'operator' => strtoupper((string)$operator),
            'param' => $paramName,
            'boolean' => strtoupper($boolean),
        ];

        return $this;
    }

    public function orWhere(string|Closure $column, mixed $operator = null, mixed $value = null): self
    {
        return $this->where($column, $operator, $value, 'OR');
    }

    public function whereNull(string $column, string $boolean = 'AND'): self
    {
        $this->clauses[] = [
            'type' => 'null',
            'column' => $column,
            'not' => false,
            'boolean' => strtoupper($boolean),
        ];
        return $this;
    }

    public function orWhereNull(string $column): self
    {
        return $this->whereNull($column, 'OR');
    }

    public function whereNotNull(string $column, string $boolean = 'AND'): self
    {
        $this->clauses[] = [
            'type' => 'null',
            'column' => $column,
            'not' => true,
            'boolean' => strtoupper($boolean),
        ];
        return $this;
    }

    public function orWhereNotNull(string $column): self
    {
        return $this->whereNotNull($column, 'OR');
    }

    public function whereRaw(string $sql, array $bindings = [], string $boolean = 'AND'): self
    {
        $this->clauses[] = [
            'type' => 'raw',
            'sql' => $sql,
            'boolean' => strtoupper($boolean),
        ];
        foreach ($bindings as $k => $v) {
            $this->bindings[$k] = $v;
        }
        return $this;
    }
}
