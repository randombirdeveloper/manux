<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

use DomainException as BaseDomainException;
use Throwable;

class DomainException extends BaseDomainException
{
    public function __construct(
        private string $errorCode,
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null
    ) {
        parent::__construct($message !== '' ? $message : $errorCode, $code, $previous);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
