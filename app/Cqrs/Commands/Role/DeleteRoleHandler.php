<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Role;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Role;
use App\Domain\Repositories\RoleRepositoryInterface;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;

class DeleteRoleHandler implements CommandHandlerInterface
{
    private RoleRepositoryInterface $roles;

    public function __construct(?RoleRepositoryInterface $roles = null)
    {
        $this->roles = $roles ?? app(RoleRepositoryInterface::class);
    }

    public function handle(object $command): bool
    {
        assert($command instanceof DeleteRoleCommand);

        $role = $this->roles->find($command->id);
        if ($role === null) {
            throw new NotFoundException(__('errors.not_found'));
        }

        assert($role instanceof Role);

        if ($role->is_system) {
            throw new ForbiddenException(__('errors.system_role_cannot_be_deleted'));
        }

        $this->roles->delete($role);

        return true;
    }
}
