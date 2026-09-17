<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Events\UserRegisteredEvent;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Settings\SettingsSchemaManager;

final class RegistrationFlowService
{
    public const FLOW_TTL_SECONDS = 1800;

    public function __construct(
        private readonly ?UserRepositoryInterface $userRepository = null,
        private readonly ?PasswordPolicyService $passwordPolicy = null,
        private readonly ?SettingsSchemaManager $settings = null,
        private readonly ?SessionAuthenticatorInterface $session = null,
        private readonly ?OutboxDispatcher $outbox = null,
        private readonly ?EmailVerificationService $emailVerification = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function isRegistrationOpen(): bool
    {
        return (bool)($this->settings !== null ? $this->settings->getSetting('registration_open', true) : true);
    }

    public function getRegistrationClosedReason(): string
    {
        return (string)($this->settings !== null ? $this->settings->getSetting(
            'registration_closed_reason',
            $this->trans('auth.registration_closed_default_desc')
        ) : $this->trans('auth.registration_closed_default_desc'));
    }

    public function initiateFlow(): string
    {
        $flowId = bin2hex(random_bytes(16));
        $this->ensureSessionStarted();

        if (!isset($_SESSION['registration_flows']) || !is_array($_SESSION['registration_flows'])) {
            $_SESSION['registration_flows'] = [];
        }

        $_SESSION['registration_flows'][$flowId] = [
            'step' => 1,
            'created_at' => time(),
            'username' => '',
            'email' => '',
        ];

        return $flowId;
    }

    public function getFlow(string $flowId): ?array
    {
        $this->ensureSessionStarted();
        $flow = $_SESSION['registration_flows'][$flowId] ?? null;

        if (!is_array($flow)) {
            return null;
        }

        $createdAt = (int)($flow['created_at'] ?? 0);
        if ($createdAt <= 0 || (time() - $createdAt) > self::FLOW_TTL_SECONDS) {
            unset($_SESSION['registration_flows'][$flowId]);
            return null;
        }

        return $flow;
    }

    public function saveStep1(string $flowId, string $username, string $email): array
    {
        if (!$this->isRegistrationOpen()) {
            throw new ValidationException(['registration' => [$this->getRegistrationClosedReason()]]);
        }

        $flow = $this->getFlow($flowId);
        if ($flow === null) {
            throw new ValidationException(['flow' => [$this->trans('auth.flow_expired')]]);
        }

        $username = trim($username);
        $email = trim(mb_strtolower($email, 'UTF-8'));
        $errors = [];

        $usernameLen = mb_strlen($username, 'UTF-8');
        if ($usernameLen < 3 || $usernameLen > 100) {
            $errors['username'] = [$this->trans('auth.username_invalid')];
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = [$this->trans('validation.email', ['field' => $this->trans('auth.email')])];
        }

        if (empty($errors['username'])) {
            $existingUserByUsername = $this->userRepository->findByUsername($username);
            if ($existingUserByUsername instanceof User) {
                $errors['username'] = [$this->trans('auth.username_taken')];
            }
        }

        if (empty($errors['email'])) {
            $existingUserByEmail = $this->userRepository->findByEmail($email);
            if ($existingUserByEmail instanceof User) {
                $errors['email'] = [$this->trans('auth.email_taken')];
            }
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $_SESSION['registration_flows'][$flowId]['username'] = $username;
        $_SESSION['registration_flows'][$flowId]['email'] = $email;
        $_SESSION['registration_flows'][$flowId]['step'] = 2;

        return $_SESSION['registration_flows'][$flowId];
    }

    public function completeStep2(
        string $flowId,
        string $password,
        string $passwordConfirmation,
        bool $termsAgreed = false,
        ?string $locale = 'tr'
    ): array {
        if (!$this->isRegistrationOpen()) {
            throw new ValidationException(['registration' => [$this->getRegistrationClosedReason()]]);
        }

        $flow = $this->getFlow($flowId);
        if ($flow === null) {
            throw new ValidationException(['flow' => [$this->trans('auth.flow_expired')]]);
        }

        $username = (string)($flow['username'] ?? '');
        $email = (string)($flow['email'] ?? '');

        if ($username === '' || $email === '') {
            throw new ValidationException(['flow' => [$this->trans('auth.flow_expired')]]);
        }

        $errors = [];

        $passwordErrors = $this->passwordPolicy->validate($password, $passwordConfirmation);
        foreach ($passwordErrors as $field => $errorMsg) {
            $errors[$field] = [$errorMsg];
        }

        $termsRequired = (bool)$this->settings->getSetting('terms_acceptance_required', false);
        if ($termsRequired && !$termsAgreed) {
            $errors['terms'] = [$this->trans('auth.terms_required_error')];
        }

        $existingUserByUsername = $this->userRepository->findByUsername($username);
        if ($existingUserByUsername instanceof User) {
            $errors['username'] = [$this->trans('auth.username_taken')];
        }

        $existingUserByEmail = $this->userRepository->findByEmail($email);
        if ($existingUserByEmail instanceof User) {
            $errors['email'] = [$this->trans('auth.email_taken')];
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        unset($_SESSION['registration_flows'][$flowId]);

        $termsVersion = (string)$this->settings->getSetting('terms_version', 'v1.0');
        $requireVerification = (bool)$this->settings->getSetting('registration_email_verification_required', false);

        $now = date('Y-m-d H:i:s');
        $user = new User();
        $user->username = sanitize($username);
        $user->email = $email;
        $user->password_hash = password_hash($password, PASSWORD_ARGON2ID);
        $user->role_id = (int)$this->settings->getSetting('default_member_role_id', Role::ROLE_MEMBER);
        $user->email_verification_required = $requireVerification ? 1 : 0;
        $user->email_verified_at = null;
        $user->terms_agreed_version = $termsAgreed ? $termsVersion : null;
        $user->terms_agreed_at = $termsAgreed ? $now : null;
        $user->created_at = $now;
        $user->updated_at = $now;

        $this->userRepository->save($user);

        $this->outbox->dispatch(new UserRegisteredEvent((int)$user->id, $user->username, $user->email));

        if ($requireVerification) {
            $this->emailVerification->sendVerificationEmail($user, $locale ?? 'tr');
            return [
                'user' => $user,
                'requires_verification' => true,
            ];
        }

        $this->session->authenticate($user);

        return [
            'user' => $user,
            'requires_verification' => false,
        ];
    }

    private function ensureSessionStarted(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function trans(string $key, array $replace = []): string
    {
        if ($this->translator !== null) {
            return $this->translator->trans($key, $replace);
        }

        if (function_exists('__')) {
            return (string)__($key, $replace);
        }

        return $key;
    }
}
