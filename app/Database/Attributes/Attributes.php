<?php

declare(strict_types=1);

namespace App\Database\Attributes;

#[\Attribute(\Attribute::TARGET_CLASS)]
class Entity
{
    public function __construct(public string $table = '') {}
}

#[\Attribute(\Attribute::TARGET_PROPERTY)]
class PrimaryKey
{
    public function __construct(public string $strategy = 'auto') {}
}

#[\Attribute(\Attribute::TARGET_PROPERTY)]
class Column
{
    public function __construct(
        public string $type = 'string',
        public ?string $name = null,
        public bool $nullable = false
    ) {}
}

#[\Attribute(\Attribute::TARGET_PROPERTY)]
class Version {}

#[\Attribute(\Attribute::TARGET_CLASS)]
class SoftDeletable
{
    public function __construct(public string $column = 'deleted_at') {}
}

