<?php

declare(strict_types=1);

namespace App\Exceptions;

class OptimisticLockException extends PersistenceException
{
    public static function forConflict(): self
    {
        return new self(__('errors.optimistic_lock_conflict'), 409);
    }
}
