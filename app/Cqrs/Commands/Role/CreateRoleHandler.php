<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Role;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Role;
use App\Domain\Repositories\RoleRepositoryInterface;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class CreateRoleHandler implements CommandHandlerInterface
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
        if (!$command instanceof CreateRoleCommand) { throw new \InvalidArgumentException('Expected instance of ' . CreateRoleCommand::class); }

        $errors = $this->validator->validate([
            'name' => $command->name,
            'code' => $command->code,
        ], [
            'name' => 'required|min:2|max:100',
            'code' => 'required|min:2|max:50',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $existing = $this->roles->findByCode($command->code);
        if ($existing !== null) {
            throw new ValidationException(['code' => [__('validation.unique')]]);
        }

        $role = new Role();
        $role->name = $command->name;
        $role->code = $command->code;
        $role->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $command->name), '-'));
        $role->description = $command->description;
        $role->is_system = $command->isSystem;

        $this->roles->save($role);

        return $role;
    }
}
