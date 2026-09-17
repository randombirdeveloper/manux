<?php

declare(strict_types=1);

namespace App\Database\Query\Concerns;

use Closure;

trait HasWhereClauses
{
    public function where(string|Closure $column, mixed $operator = null, mixed $value = null): self
    {
        return $this->addWhereCondition('AND', $column, $operator, $value);
    }

    public function orWhere(string|Closure $column, mixed $operator = null, mixed $value = null): self
    {
        return $this->addWhereCondition('OR', $column, $operator, $value);
    }

    private function addWhereCondition(string $boolean, string|Closure $column, mixed $operator = null, mixed $value = null): self
    {
        if ($column instanceof Closure) {
            $nested = $this->newQuery();
            $column($nested);
            $this->wheres[] = [
                'type' => 'nested',
                'boolean' => $boolean,
                'query' => $nested,
            ];
            return $this;
        }

        if (func_num_args() === 3 || $value === null) {
            $value = $operator;
            $operator = '=';
        }

        $paramName = 'w_' . preg_replace('/[^a-zA-Z0-9_]/', '_', (string)$column) . '_' . $this->paramCounter++;
        $this->bindings[$paramName] = is_bool($value) ? ($value ? 1 : 0) : $value;

        $this->wheres[] = [
            'type' => 'basic',
            'boolean' => $boolean,
            'column' => $column,
            'operator' => strtoupper((string)$operator),
            'param' => $paramName,
        ];

        return $this;
    }

    public function whereIn(string $column, array $values, string $boolean = 'AND', bool $not = false): self
    {
        if (empty($values)) {
            $this->wheres[] = [
                'type' => 'raw',
                'boolean' => $boolean,
                'sql' => $not ? '1=1' : '1=0',
            ];
            return $this;
        }

        $placeholders = [];
        foreach (array_values($values) as $val) {
            $paramName = 'win_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $column) . '_' . $this->paramCounter++;
            $this->bindings[$paramName] = $val;
            $placeholders[] = ":{$paramName}";
        }

        $this->wheres[] = [
            'type' => 'in',
            'boolean' => $boolean,
            'column' => $column,
            'not' => $not,
            'placeholders' => implode(', ', $placeholders),
        ];

        return $this;
    }

    public function whereNotIn(string $column, array $values, string $boolean = 'AND'): self
    {
        return $this->whereIn($column, $values, $boolean, true);
    }

    public function whereNull(string $column, string $boolean = 'AND', bool $not = false): self
    {
        $this->wheres[] = [
            'type' => 'null',
            'boolean' => $boolean,
            'column' => $column,
            'not' => $not,
        ];
        return $this;
    }

    public function whereNotNull(string $column, string $boolean = 'AND'): self
    {
        return $this->whereNull($column, $boolean, true);
    }

    public function whereBetween(string $column, mixed $min, mixed $max, string $boolean = 'AND'): self
    {
        $p1 = 'wb1_' . $this->paramCounter++;
        $p2 = 'wb2_' . $this->paramCounter++;
        $this->bindings[$p1] = $min;
        $this->bindings[$p2] = $max;

        $this->wheres[] = [
            'type' => 'between',
            'boolean' => $boolean,
            'column' => $column,
            'p1' => $p1,
            'p2' => $p2,
        ];

        return $this;
    }

    public function whereExists(self|Closure $callback, string $boolean = 'AND', bool $not = false): self
    {
        if ($callback instanceof Closure) {
            $sub = $this->newQuery();
            $callback($sub);
            $callback = $sub;
        }

        $sql = $callback->toSql();
        foreach ($callback->getBindings() as $k => $v) {
            $paramName = 'we_' . $this->paramCounter++;
            $sql = str_replace(":{$k}", ":{$paramName}", $sql);
            $this->bindings[$paramName] = $v;
        }

        $this->wheres[] = [
            'type' => 'exists',
            'boolean' => $boolean,
            'not' => $not,
            'sql' => $sql,
        ];

        return $this;
    }

    public function whereNotExists(self|Closure $callback, string $boolean = 'AND'): self
    {
        return $this->whereExists($callback, $boolean, true);
    }

    public function whereRaw(string $sql, array $bindings = [], string $boolean = 'AND'): self
    {
        foreach ($bindings as $k => $v) {
            $paramName = is_string($k) ? ltrim($k, ':') : 'wraw_' . $this->paramCounter++;
            if (is_int($k)) {
                $pos = strpos($sql, '?');
                if ($pos !== false) {
                    $sql = substr_replace($sql, ":{$paramName}", $pos, 1);
                }
            }
            $this->bindings[$paramName] = $v;
        }

        $this->wheres[] = [
            'type' => 'raw',
            'boolean' => $boolean,
            'sql' => $sql,
        ];

        return $this;
    }

    public function orWhereRaw(string $sql, array $bindings = []): self
    {
        return $this->whereRaw($sql, $bindings, 'OR');
    }
}
