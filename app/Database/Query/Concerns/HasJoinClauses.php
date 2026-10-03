<?php

declare(strict_types=1);

namespace App\Database\Query\Concerns;

use App\Database\Query\Expression;
use App\Database\Query\JoinClause;
use Closure;

trait HasJoinClauses
{
    public function join(string $table, string|Closure $first, ?string $operator = null, string|Expression|null $second = null, ?string $alias = null): self
    {
        return $this->addJoin('INNER', $table, $first, $operator, $second, $alias);
    }

    public function leftJoin(string $table, string|Closure $first, ?string $operator = null, string|Expression|null $second = null, ?string $alias = null): self
    {
        return $this->addJoin('LEFT', $table, $first, $operator, $second, $alias);
    }

    public function rightJoin(string $table, string|Closure $first, ?string $operator = null, string|Expression|null $second = null, ?string $alias = null): self
    {
        return $this->addJoin('RIGHT', $table, $first, $operator, $second, $alias);
    }

    public function joinSub(mixed $query, string $alias, string|Closure $first, ?string $operator = null, string|Expression|null $second = null): self
    {
        return $this->addSubJoin('INNER', $query, $alias, $first, $operator, $second);
    }

    public function leftJoinSub(mixed $query, string $alias, string|Closure $first, ?string $operator = null, string|Expression|null $second = null): self
    {
        return $this->addSubJoin('LEFT', $query, $alias, $first, $operator, $second);
    }

    public function rightJoinSub(mixed $query, string $alias, string|Closure $first, ?string $operator = null, string|Expression|null $second = null): self
    {
        return $this->addSubJoin('RIGHT', $query, $alias, $first, $operator, $second);
    }

    private function addSubJoin(string $type, mixed $query, string $alias, string|Closure $first, ?string $operator = null, string|Expression|null $second = null): self
    {
        if ($query instanceof Closure) {
            $sub = $this->newQuery();
            $query($sub);
        } else {
            $sub = $query;
        }

        $subSql = '(' . $sub->toSql() . ')';
        foreach ($sub->getBindings() as $k => $v) {
            $this->bindings[$k] = $v;
        }

        return $this->addJoin($type, $subSql, $first, $operator, $second, $alias);
    }

    private function addJoin(string $type, string $table, string|Closure $first, ?string $operator = null, string|Expression|null $second = null, ?string $alias = null): self
    {
        if ($first instanceof Closure) {
            $joinAlias = is_string($operator) ? $operator : $alias;
            $clause = new JoinClause($type, $table, $joinAlias);
            $first($clause);
            $this->joins[] = $clause;
            foreach ($clause->getBindings() as $k => $v) {
                $this->bindings[$k] = $v;
            }
            return $this;
        }

        $this->joins[] = [
            'type' => $type,
            'table' => $table,
            'first' => $first,
            'operator' => $operator ?? '=',
            'second' => (string)$second,
            'alias' => $alias,
        ];
        return $this;
    }
}
