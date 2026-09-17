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
        if (!$command instanceof RegisterUserCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . RegisterUserCommand::class);
        }

        if (!(bool)$this->settings->getSetting('registration_open', true)) {
            $reason = (string)$this->settings->getSetting('registration_closed_reason', $this->translator->trans('auth.registration_closed_default_desc'));
            throw new ValidationException(['registration' => [$reason]]);
        }

        $this->validate($command);
        $this->ensureUsernameIsAvailable($command->username);
        $this->ensureEmailIsAvailable($command->email);

        $requiresVerification = (bool)$this->settings->getSetting('registration_email_verification_required', false);

        $user = new User();
        $user->username = sanitize($command->username);
        $user->email = $command->email;
        $user->password_hash = password_hash($command->password, PASSWORD_ARGON2ID);
        $user->role_id = (int)$this->settings->getSetting('default_member_role_id', Role::ROLE_MEMBER);
        $user->email_verification_required = $requiresVerification ? 1 : 0;
        $user->email_verified_at = null;
        $user->updated_at = date('Y-m-d H:i:s');
        $this->users->save($user);

        $this->outbox->dispatch(new UserRegisteredEvent((int)$user->id, $user->username, $user->email));

        if (!$requiresVerification) {
            $this->session->authenticate($user);
        }

        return $user;
    }

    private function validate(RegisterUserCommand $command): void
    {
        $errors = $this->validator->validate([
            'username' => $command->username,
            'email' => $command->email,
            'password' => $command->password,
        ], [
            'username' => 'required|min:3|max:100',
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }
    }

    private function ensureUsernameIsAvailable(string $username): void
    {
        $existing = $this->users->findByUsername($username);
        if ($existing instanceof User) {
            throw new ValidationException([
                'username' => [$this->translator->trans('validation.unique', ['attribute' => 'Username', 'field' => 'Username'])],
            ]);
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
