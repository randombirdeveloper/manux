<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Role;

use App\Shared\Application\Bus\CommandInterface;

class CreateRoleCommand implements CommandInterface
{
    public function __construct(
        public string $name,
        public string $code,
        public ?string $description = null,
        public bool $isSystem = false
    ) {
    }
}
