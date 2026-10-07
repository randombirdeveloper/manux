<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Role;

use App\Shared\Application\Bus\CommandInterface;

class UpdateRoleCommand implements CommandInterface
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description = null
    ) {
    }
}
