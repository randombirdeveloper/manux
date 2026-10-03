<?php

declare(strict_types=1);

namespace App\Database\Query;

use App\Application\Contracts\QueryBuilderInterface;
use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\Concerns\ExecutesQueries;
use App\Database\Query\Concerns\HasJoinClauses;
use App\Database\Query\Concerns\HasWhereClauses;
use Closure;
use PDO;

final class QueryBuilder implements QueryBuilderInterface
{
    use ExecutesQueries;
    use HasJoinClauses;
    use HasWhereClauses;

    private Connection|PDO|MemoryPdo $connection;
    private QueryExecutor $executor;
    private string $table = '';
    private ?string $tableAlias = null;
    private array $columns = ['*'];
    private bool $isDistinct = false;
    private array $joins = [];
    private array $wheres = [];
    private array $groups = [];
    private array $havings = [];
    private array $orders = [];
    private ?int $limitValue = null;
    private ?int $offsetValue = null;
    private array $bindings = [];
    private static int $paramCounter = 0;
    private ?string $lock = null;

    public function __construct(Connection|PDO|MemoryPdo|null $connection = null)
    {
        if ($connection === null) {
            $this->connection = function_exists('app') && app()->has(Connection::class)
                ? app(Connection::class)
                : new Connection();
        } else {
            $this->connection = $connection;
        }
        $this->executor = new QueryExecutor($this->connection);
    }

    public function __clone()
    {
        $this->executor = new QueryExecutor($this->connection);
    }

    public function newQuery(): self { return new self($this->connection); }

    public function table(string $table, ?string $alias = null): self
    {
        $this->table = $table;
        $this->tableAlias = $alias;
        return $this;
    }

    public function from(string $table, ?string $alias = null): self { return $this->table($table, $alias); }

    public function select(string|Expression|array ...$columns): self
    {
        $flattened = [];
        foreach ($columns as $col) {
            if (is_array($col)) {
                $flattened = array_merge($flattened, $col);
            } else {
                $flattened[] = $col;
            }
        }
        $this->columns = !empty($flattened) ? $flattened : ['*'];
        return $this;
    }

    public function addSelect(string|Expression|array ...$columns): self
    {
        $flattened = [];
        foreach ($columns as $col) {
            if (is_array($col)) {
                $flattened = array_merge($flattened, $col);
            } else {
                $flattened[] = $col;
            }
        }
        if ($this->columns === ['*']) {
            $this->columns = $flattened;
        } else {
            $this->columns = array_merge($this->columns, $flattened);
        }
        return $this;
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

    public function selectSub(self|Closure|string $query, string $as): self
    {
        if ($query instanceof Closure) {
            $sub = $this->newQuery();
            $query($sub);
            $query = $sub;
        }

        if ($query instanceof self) {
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

    public function selectSubCoalesce(self|\Closure|string $query, string $fallbackColumn, string $as): self
    {
        if ($query instanceof \Closure) {
            $sub = $this->newQuery();
            $query($sub);
            $query = $sub;
        }

        if ($query instanceof self) {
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

    public function groupBy(string ...$columns): self
    {
        $this->groups = array_merge($this->groups, $columns);
        return $this;
    }

    public function having(string $column, string $operator, mixed $value, string $boolean = 'AND'): self
    {
        $pName = 'h_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $column) . '_' . self::$paramCounter++;
        $this->bindings[$pName] = $value;
        $this->havings[] = [
            'boolean' => $boolean,
            'column' => $column,
            'operator' => $operator,
            'param' => $pName,
        ];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $dir = strtoupper(trim($direction)) === 'DESC' ? 'DESC' : 'ASC';
        $this->orders[] = [
            'column' => $column,
            'direction' => $dir,
        ];
        return $this;
    }

    public function orderByRaw(string $sql): self
    {
        $this->orders[] = ['raw' => $sql];
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limitValue = max(0, $limit);
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offsetValue = max(0, $offset);
        return $this;
    }

    public function toSql(): string { return SqlCompiler::compileSelect($this, $this->bindings); }
    public function compileWheres(): string { return SqlCompiler::compileWheres($this->wheres, $this->bindings); }
    public function getBindings(): array { return $this->bindings; }
    public function getConnection(): Connection|PDO|MemoryPdo { return $this->connection; }
    public function getExecutor(): QueryExecutor { return $this->executor; }
    public function getTable(): string { return $this->table; }
    public function getTableAlias(): ?string { return $this->tableAlias; }
    public function getColumns(): array { return $this->columns; }
    public function isDistinct(): bool { return $this->isDistinct; }
    public function getJoins(): array { return $this->joins; }
    public function getWheres(): array { return $this->wheres; }
    public function getGroups(): array { return $this->groups; }
    public function getHavings(): array { return $this->havings; }
    public function getOrders(): array { return $this->orders; }
    public function getLimit(): ?int { return $this->limitValue; }
    public function getOffset(): ?int { return $this->offsetValue; }
    public function clearSelect(): self { $this->columns = []; return $this; }
    public function clearLimit(): self { $this->limitValue = null; $this->offsetValue = null; return $this; }
    public function reorder(): self { $this->orders = []; return $this; }
    public function nextParam(string $prefix = 'p'): string { return $prefix . '_' . self::$paramCounter++; }
    public function nextParamIndex(): int { return self::$paramCounter++; }
    public function lockForUpdate(): self { $this->lock = 'update'; return $this; }
    public function sharedLock(): self { $this->lock = 'shared'; return $this; }
    public function getLock(): ?string { return $this->lock; }
    public static function raw(string $value): Expression { return new Expression($value); }
}
