<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class RateLimitExceededException extends HttpException
{
    public function __construct(int $retryAfter = 60, string $message = "Too Many Requests", int $code = 0, ?Throwable $previous = null, array $headers = [], array $context = [])
    {
        $headers['Retry-After'] = (string) $retryAfter;
        $headers['X-RateLimit-Remaining'] = '0';
        parent::__construct(429, $message, $code, $previous, $headers, $context);
    }
}

