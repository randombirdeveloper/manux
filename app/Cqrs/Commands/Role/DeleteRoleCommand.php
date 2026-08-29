<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Role;

class DeleteRoleCommand
{
    public function __construct(
        public int $id
    ) {}
}
