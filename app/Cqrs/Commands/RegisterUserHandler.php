<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Events\UserRegisteredEvent;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Settings\SettingsSchemaManager;
use App\Validation\Validator;

final class RegisterUserHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly Validator $validator,
        private readonly SettingsSchemaManager $settings,
        private readonly SessionAuthenticatorInterface $session,
        private readonly OutboxDispatcher $outbox,
        private readonly Translator $translator
    ) {
    }

    public function handle(object $command): User
    {
        if (!$command instanceof RegisterUserCommand) { throw new \InvalidArgumentException('Expected instance of ' . RegisterUserCommand::class); }

        $this->validate($command);
        $this->ensureEmailIsAvailable($command->email);

        $user = new User();
        $user->username = htmlspecialchars($command->username, ENT_QUOTES, 'UTF-8');
        $user->email = $command->email;
        $user->password_hash = password_hash($command->password, PASSWORD_ARGON2ID);
        $user->role_id = (int)$this->settings->getSetting('default_member_role_id', Role::ROLE_MEMBER);
        $user->updated_at = date('Y-m-d H:i:s');
        $this->users->save($user);

        $this->outbox->dispatch(new UserRegisteredEvent((int)$user->id, $user->username, $user->email));
        $this->session->authenticate($user);

        return $user;
    }

    private function validate(RegisterUserCommand $command): void
    {
        $errors = $this->validator->validate([
            'username' => $command->username,
            'email' => $command->email,
            'password' => $command->password,
        ], [
            'username' => 'required|min:3|max:255',
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }
    }

    private function ensureEmailIsAvailable(string $email): void
    {
        $existing = $this->users->findByEmail($email);
        if ($existing instanceof User) {
            throw new ValidationException([
                'email' => [$this->translator->trans('validation.unique', ['attribute' => 'Email', 'field' => 'Email'])],
            ]);
        }
    }
}
