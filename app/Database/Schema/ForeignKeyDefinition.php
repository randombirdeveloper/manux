<?php

declare(strict_types=1);

namespace App\Database\Schema;

class ForeignKeyDefinition
{
    public string $column;
    public string $refColumn = 'id';
    public string $onTable = '';
    public string $onDelete = 'RESTRICT';
    public string $onUpdate = 'RESTRICT';

    public function __construct(string $column)
    {
        $this->column = $column;
    }

    public function references(string $column): self
    {
        $this->refColumn = $column;
        return $this;
    }

    public function on(string $table): self
    {
        $this->onTable = $table;
        return $this;
    }

    public function onDelete(string $action): self
    {
        $this->onDelete = strtoupper($action);
        return $this;
    }

    public function onUpdate(string $action): self
    {
        $this->onUpdate = strtoupper($action);
        return $this;
    }
}
