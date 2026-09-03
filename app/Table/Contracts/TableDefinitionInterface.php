<?php

declare(strict_types=1);

namespace App\Table\Contracts;

interface TableDefinitionInterface
{
    public function getColumns(): array;

    public function getRows(): array;

    public function getEmptyMessage(): string;
}
