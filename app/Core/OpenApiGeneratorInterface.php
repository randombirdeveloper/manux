<?php

declare(strict_types=1);

namespace App\Core;

interface OpenApiGeneratorInterface
{
    public function generateSpecArray(): array;
    public function generateJson(): string;
}
