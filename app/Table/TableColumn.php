<?php

declare(strict_types=1);

namespace App\Table;

final class TableColumn
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly mixed $formatter = null,
        public readonly string $align = 'left',
        public readonly bool $sortable = true
    ) {
    }

    public function formatValue(mixed $val, array $row): string
    {
        if (is_callable($this->formatter)) {
            return (string)($this->formatter)($val, $row);
        }
        return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
