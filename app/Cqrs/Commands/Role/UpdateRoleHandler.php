<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Role;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Role;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class UpdateRoleHandler implements CommandHandlerInterface
{
    private RoleRepositoryInterface $roles;
    private Validator $validator;

    public function __construct(?RoleRepositoryInterface $roles = null, ?Validator $validator = null)
    {
        $this->roles = $roles ?? app(RoleRepositoryInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): Role
    {
        if (!$command instanceof UpdateRoleCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . UpdateRoleCommand::class);
        }

        $errors = $this->validator->validate([
            'name' => $command->name,
        ], [
            'name' => 'required|min:2|max:100',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $role = $this->roles->find($command->id);
        if ($role === null) {
            throw new NotFoundException(__('errors.not_found'));
        }

        $role->name = $command->name;
        $role->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $command->name), '-'));
        $role->description = $command->description;
        $role->updated_at = date('Y-m-d H:i:s');

        $this->roles->save($role);

        return $role;
    }
}
