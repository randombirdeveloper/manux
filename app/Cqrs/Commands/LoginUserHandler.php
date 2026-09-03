<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\User;
use App\Validation\Validator;

final class LoginUserHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly Validator $validator,
        private readonly SessionAuthenticatorInterface $session
    ) {
    }

    public function handle(object $command): ?User
    {
        assert($command instanceof LoginUserCommand);

        $errors = $this->validator->validate([
            'email' => $command->email,
            'password' => $command->password,
        ], [
            'email' => 'required|email',
            'password' => 'required',
        ]);
        if ($errors !== []) {
            return null;
        }

        $user = $this->entities->findOneBy(User::class, ['email' => $command->email]);
        if (!$user instanceof User || !password_verify($command->password, $user->password_hash)) {
            return null;
        }

        if (password_needs_rehash($user->password_hash, PASSWORD_ARGON2ID)) {
            $user->password_hash = password_hash($command->password, PASSWORD_ARGON2ID);
            $user->updated_at = date('Y-m-d H:i:s');
            $this->entities->save($user);
        }

        $this->session->authenticate($user);

        return $user;
    }
}
