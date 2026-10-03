<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

class AutoCloseInactiveThreadsCommand implements CommandInterface
{
    public function __construct(
        public ?int $categoryId = null,
        public ?string $tenantId = null
    ) {
    }
}
