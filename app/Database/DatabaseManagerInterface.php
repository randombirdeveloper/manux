<?php

declare(strict_types=1);

namespace App\Database;

use App\Database\Dialects\DialectInterface;
use PDO;

interface DatabaseManagerInterface
{
    public function connection(?string $name = null): Connection;

    public function pdo(?string $name = null): PDO|MemoryPdo;

    public function dialect(?string $name = null): DialectInterface;

    public function transaction(callable $callback, ?string $name = null): mixed;

    public function ping(?string $name = null): bool;
}
