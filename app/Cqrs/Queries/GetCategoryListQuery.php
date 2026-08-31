<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

class GetCategoryListQuery
{
    public function __construct(
        public ?int $parentId = null
    ) {}
}
