<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class UnauthorizedException extends HttpException
{
    public function __construct(string $message = "Unauthenticated", int $code = 0, ?Throwable $previous = null, array $headers = [], array $context = [])
    {
        parent::__construct(401, $message, $code, $previous, $headers, $context);
    }
}

