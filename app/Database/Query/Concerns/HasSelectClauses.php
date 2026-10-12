<?php

declare(strict_types=1);

namespace App\Database\Query\Concerns;

use App\Database\Query\Expression;
use App\Database\Query\SqlCompiler;
use App\Application\Contracts\QueryBuilderInterface;
use Closure;

trait HasSelectClauses
{
    public function select(string|Expression|array ...$columns): self
    {
        $flattened = $this->flattenColumns($columns);
        $this->columns = !empty($flattened) ? $flattened : ['*'];
        return $this;
    }

    public function addSelect(string|Expression|array ...$columns): self
    {
        $flattened = $this->flattenColumns($columns);
        $this->columns = $this->columns === ['*'] ? $flattened : array_merge($this->columns, $flattened);
        return $this;
    }

    private function flattenColumns(array $columns): array
    {
        $flattened = [];
        foreach ($columns as $col) {
            if (is_array($col)) {
                $flattened = array_merge($flattened, $col);
            } else {
                $flattened[] = $col;
            }
        }
        return $flattened;
    }

    public function selectRaw(string $expression, array $bindings = []): self
    {
        $this->columns[] = ['raw' => $expression];
        foreach ($bindings as $k => $v) {
            $paramName = is_string($k) ? $k : 'sraw_' . self::$paramCounter++;
            $this->bindings[$paramName] = $v;
        }
        return $this;
    }

    public function selectSub(QueryBuilderInterface|Closure|string $query, string $as): self
    {
        if ($query instanceof Closure) {
            $sub = $this->newQuery();
            $query($sub);
            $query = $sub;
        }

        if ($query instanceof QueryBuilderInterface) {
            $sql = $query->toSql();
            foreach ($query->getBindings() as $k => $v) {
                $paramName = 'sub_' . self::$paramCounter++;
                $sql = str_replace(":{$k}", ":{$paramName}", $sql);
                $this->bindings[$paramName] = $v;
            }
            $this->columns[] = ['raw' => "({$sql}) AS " . SqlCompiler::escapeIdentifier($as)];
        } else {
            $this->columns[] = ['raw' => "({$query}) AS " . SqlCompiler::escapeIdentifier($as)];
        }

        return $this;
    }

    public function selectSubCoalesce(QueryBuilderInterface|Closure|string $query, string $fallbackColumn, string $as): self
    {
        if ($query instanceof Closure) {
            $sub = $this->newQuery();
            $query($sub);
            $query = $sub;
        }

        if ($query instanceof QueryBuilderInterface) {
            $sql = $query->toSql();
            foreach ($query->getBindings() as $k => $v) {
                $paramName = 'sub_' . self::$paramCounter++;
                $sql = str_replace(":{$k}", ":{$paramName}", $sql);
                $this->bindings[$paramName] = $v;
            }
            $this->columns[] = ['raw' => "COALESCE(({$sql}), {$fallbackColumn}) AS " . SqlCompiler::escapeIdentifier($as)];
        } else {
            $this->columns[] = ['raw' => "COALESCE(({$query}), {$fallbackColumn}) AS " . SqlCompiler::escapeIdentifier($as)];
        }

        return $this;
    }

    public function distinct(): self
    {
        $this->isDistinct = true;
        return $this;
    }

    public function clearSelect(): self
    {
        $this->columns = [];
        return $this;
    }
}
