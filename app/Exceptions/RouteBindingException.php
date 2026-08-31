<?php

declare(strict_types=1);

namespace App\Exceptions;

final class RouteBindingException extends HttpException
{
    public function __construct(string $message)
    {
        parent::__construct(400, $message);
    }
}
