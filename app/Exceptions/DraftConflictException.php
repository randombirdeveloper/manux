<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

final class DraftConflictException extends AppException
{
    public function __construct(string $message = 'Draft conflict detected', int $code = 409, ?Throwable $previous = null, array $context = [])
    {
        parent::__construct($message, $code, $previous, $context);
    }
}
