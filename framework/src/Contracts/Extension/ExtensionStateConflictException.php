<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class ExtensionStateConflictException extends StateConflictException
{
    public function __construct(string $message = 'Extension state revision conflict detected.')
    {
        parent::__construct($message);
    }
}
