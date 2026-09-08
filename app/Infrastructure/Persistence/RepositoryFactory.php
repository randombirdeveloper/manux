<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;

final class RepositoryFactory
{
    public static function create(string $repositoryClass, mixed $source = null): ?object
    {
        if (!class_exists($repositoryClass)) {
            return null;
        }

        if ($source instanceof EntityStoreInterface || $source instanceof Connection) {
            return new $repositoryClass($source);
        }

        if ($source === null) {
            return new $repositoryClass();
        }

        return null;
    }
}
