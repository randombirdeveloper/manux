<?php

declare(strict_types=1);

namespace App\Database\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
class SoftDeletable
{
    public function __construct(public string $column = 'deleted_at')
    {
    }
}
