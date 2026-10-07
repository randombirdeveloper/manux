<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Application\Contracts\CredentialVerificationServiceInterface;
use App\Application\Contracts\LoginSecurityInterface;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Domain\Entities\User;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Settings\SettingsSchemaManager;

final class AuthenticationFlowService
{
    public function __construct(
        private readonly ?UserRepositoryInterface $userRepository = null,
        private readonly ?SessionAuthenticatorInterface $session = null,
        private readonly ?RememberLoginService $rememberLoginService = null,
        private readonly ?LoginSecurityInterface $loginSecurity = null,
        private readonly ?SettingsSchemaManager $settings = null,
        private readonly ?Translator $translator = null,
        private readonly ?CredentialVerificationServiceInterface $credentialVerifier = null
    ) {
    }

    public function authenticate(
        string $identifier,
        string $password,
        bool $remember = false,
        string $ipAddress = '0.0.0.0',
        string $userAgent = '',
        string $country = '',
        string $city = ''
    ): array {
        $identifier = trim($identifier);
        $password = trim($password);

        if ($this->userRepository === null) {
            return [
                'status' => 'failed',
                'user' => null,
                'message' => $this->trans('auth.login_failed'),
                'error' => $this->trans('auth.login_failed'),
            ];
        }

        if ($identifier === '' || $password === '') {
            return [
                'status' => 'failed',
                'message' => $this->trans('auth.login_failed'),
                'user' => null,
            ];
        }

        $user = null;
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false) {
            $user = $this->userRepository->findByEmail(mb_strtolower($identifier, 'UTF-8'));
        }

        if (!$user instanceof User) {
            $user = $this->userRepository->findByUsername($identifier);
        }

        $verifier = $this->credentialVerifier ?? (function_exists('app') && app()->has(CredentialVerificationServiceInterface::class) ? app(CredentialVerificationServiceInterface::class) : null);
        $isValid = $user instanceof User && ($verifier instanceof CredentialVerificationServiceInterface
            ? $verifier->verifyPassword($user, $password)
            : password_verify($password, (string)$user->password_hash));

        if (!$user instanceof User || !$isValid) {
            $this->loginSecurity?->recordAttempt(
                $identifier,
                $ipAddress,
                $userAgent,
                false,
                null,
                $country,
                $city
            );

            return [
                'status' => 'failed',
                'message' => $this->trans('auth.login_failed'),
                'user' => null,
            ];
        }

        if ($user->isBanned() || $user->isSuspended()) {
            return [
                'status' => 'banned',
                'message' => $this->trans('auth.account_banned'),
                'user' => null,
            ];
        }

        if (!$user->isActive()) {
            return [
                'status' => 'inactive',
                'message' => $this->trans('auth.account_inactive'),
                'user' => null,
            ];
        }

        if ($user->requiresEmailVerification()) {
            return [
                'status' => 'unverified',
                'message' => $this->trans('auth.verification_required_error'),
                'user' => $user,
            ];
        }

        $twoFactorRequired = (bool)($this->settings?->getSetting('two_factor_required', false) ?? false);
        $hasTwoFactor = !empty($user->two_factor_secret);

        if ($hasTwoFactor || $twoFactorRequired) {
            $this->ensureSessionStarted();
            $_SESSION['2fa_pending_user_id'] = (int)$user->id;
            $_SESSION['2fa_remember_me'] = $remember;

            return [
                'status' => '2fa_required',
                'message' => $this->trans('auth.two_factor_required'),
                'user' => $user,
            ];
        }

        $this->ensureSessionStarted();
        session_regenerate_id(true);
        \App\Security\SessionManager::bindFingerprint($ipAddress, $userAgent);

        $this->session->authenticate($user);

        $this->loginSecurity?->recordAttempt(
            $identifier,
            $ipAddress,
            $userAgent,
            true,
            (int)$user->id,
            $country,
            $city
        );

        if ($remember) {
            $rememberToken = $this->rememberLoginService->createRememberToken((int)$user->id, $userAgent, $ipAddress);
            $this->rememberLoginService->setCookie($rememberToken);
        }

        return [
            'status' => 'success',
            'message' => $this->trans('auth.login_success'),
            'user' => $user,
        ];
    }

    public function logout(): void
    {
        $this->rememberLoginService->revokeCurrentDevice();
        $this->session->clear();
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
