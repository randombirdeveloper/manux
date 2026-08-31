<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Category;

class DeleteCategoryCommand
{
    public function __construct(
        public int $id
    ) {}
}
