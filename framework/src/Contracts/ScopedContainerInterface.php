<?php

declare(strict_types=1);

namespace Framework\Contracts;

interface ScopedContainerInterface
{
    public function forgetScoped(): void;
}
