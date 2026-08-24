<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class ValidationException extends HttpException
{
    protected array $errors = [];

    public function __construct(array $errors = [], string $message = "The given data was invalid.", int $code = 0, ?Throwable $previous = null, array $headers = [], array $context = [])
    {
        $this->errors = $errors;
        parent::__construct(422, $message, $code, $previous, $headers, $context);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}

