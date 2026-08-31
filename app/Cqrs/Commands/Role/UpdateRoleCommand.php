<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Role;

class UpdateRoleCommand
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description = null
    ) {}
}
