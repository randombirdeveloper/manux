<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class HttpException extends AppException
{
    protected int $statusCode;
    protected array $headers;

    public function __construct(
        int $statusCode = 500,
        string $message = "",
        int $code = 0,
        ?Throwable $previous = null,
        array $headers = [],
        array $context = []
    ) {
        $this->statusCode = $statusCode;
        $this->headers = $headers;
        parent::__construct($message, $code !== 0 ? $code : $statusCode, $previous, $context);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }
}
