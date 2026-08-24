<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class ForbiddenException extends HttpException
{
    public function __construct(string $message = "Forbidden", int $code = 0, ?Throwable $previous = null, array $headers = [], array $context = [])
    {
        parent::__construct(403, $message, $code, $previous, $headers, $context);
    }
}

