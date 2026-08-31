<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface SchemaDriftInspectorInterface
{
    public function inspect(): array;
}
