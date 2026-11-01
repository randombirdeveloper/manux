<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Role;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Role;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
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
        if (!$command instanceof DeleteRoleCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . DeleteRoleCommand::class);
        }

        $role = $this->roles->find($command->id);
        if ($role === null) {
            throw new NotFoundException(__('errors.not_found'));
        }

        if ($role->is_system) {
            throw new ForbiddenException(__('errors.system_role_cannot_be_deleted'));
        }

        $this->roles->delete($role);

        return true;
    }
}
