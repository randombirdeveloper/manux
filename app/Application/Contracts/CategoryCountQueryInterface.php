<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface CategoryCountQueryInterface
{
    public function countsByCategory(): array;
}
