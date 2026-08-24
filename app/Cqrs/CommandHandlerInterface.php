<?php

declare(strict_types=1);

namespace App\Cqrs;

interface CommandHandlerInterface
{
    public function handle(object $command): mixed;
}

