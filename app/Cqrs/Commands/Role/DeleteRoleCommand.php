<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Role;

use App\Shared\Application\Bus\CommandInterface;

class DeleteRoleCommand implements CommandInterface
{
    public function __construct(
        public int $id
    ) {
    }
}
