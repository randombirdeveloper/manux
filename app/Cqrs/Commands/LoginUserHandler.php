<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Application\Contracts\CredentialVerificationServiceInterface;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Validation\Validator;

final class LoginUserHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly Validator $validator,
        private readonly SessionAuthenticatorInterface $session,
        private readonly ?CredentialVerificationServiceInterface $credentialVerifier = null
    ) {
    }

    public function handle(object $command): ?User
    {
        if (!$command instanceof LoginUserCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . LoginUserCommand::class);
        }

        $errors = $this->validator->validate([
            'email' => $command->email,
            'password' => $command->password,
        ], [
            'email' => 'required',
            'password' => 'required',
        ]);
        if ($errors !== []) {
            return null;
        }

        $user = null;
        if (filter_var($command->email, FILTER_VALIDATE_EMAIL) !== false) {
            $user = $this->users->findByEmail($command->email);
        }

        if (!$user instanceof User) {
            $user = $this->users->findByUsername($command->email);
        }

        if (!$user instanceof User) {
            return null;
        }

        $verifier = $this->credentialVerifier ?? (function_exists('app') && app()->has(CredentialVerificationServiceInterface::class) ? app(CredentialVerificationServiceInterface::class) : null);
        $isValid = false;

        if ($verifier instanceof CredentialVerificationServiceInterface) {
            $isValid = $verifier->verifyPassword($user, $command->password);
        } else {
            $isValid = password_verify($command->password, (string)$user->password_hash);
            if ($isValid && password_needs_rehash((string)$user->password_hash, PASSWORD_ARGON2ID)) {
                $user->password_hash = password_hash($command->password, PASSWORD_ARGON2ID);
                $user->updated_at = date('Y-m-d H:i:s');
                $this->users->save($user);
            }
        }

        if (!$isValid) {
            return null;
        }

        $this->session->authenticate($user);

        return $user;
    }
}
