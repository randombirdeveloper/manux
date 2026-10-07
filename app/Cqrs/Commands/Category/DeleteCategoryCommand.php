<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Category;

use App\Shared\Application\Bus\CommandInterface;

class DeleteCategoryCommand implements CommandInterface
{
    public function __construct(
        public int $id
    ) {
    }
}
