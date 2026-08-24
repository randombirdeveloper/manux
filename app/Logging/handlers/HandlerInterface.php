<?php

declare(strict_types=1);

namespace App\Logging\handlers;

interface HandlerInterface
{
    public function handle(string $level, string $message, array $context = []): void;
}

