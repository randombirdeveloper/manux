<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class NotFoundException extends HttpException
{
    public function __construct(string $message = "Resource not found", int $code = 0, ?Throwable $previous = null, array $headers = [], array $context = [])
    {
        parent::__construct(404, $message, $code, $previous, $headers, $context);
    }
}

