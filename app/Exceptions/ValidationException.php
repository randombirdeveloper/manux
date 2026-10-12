<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

class ValidationException extends HttpException
{
    protected array $errors = [];

    public function __construct(
        array $errors = [],
        ?string $message = null,
        int $code = 0,
        ?Throwable $previous = null,
        array $headers = [],
        array $context = []
    ) {
        $this->errors = $errors;

        if ($message === null || $message === '' || $message === 'The given data was invalid.') {
            $message = function_exists('__') ? (string)__('validation.given_data_invalid') : 'The given data was invalid.';
            if ($message === 'validation.given_data_invalid') {
                $message = function_exists('__') ? (string)__('errors.validation_failed') : 'The given data was invalid.';
            }
        }

        parent::__construct(422, $message, $code, $previous, $headers, $context);
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
