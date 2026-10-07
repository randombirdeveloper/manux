<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Api\resources\UserResource;
use App\Auth\PasswordResetManager;
use App\Auth\PersonalAccessToken;
use App\Auth\TwoFactorManager;
use App\Application\Contracts\LoginSecurityInterface;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Notifications\MailerInterface;
use App\Application\Contracts\CredentialVerificationServiceInterface;
use App\Settings\SettingsSchemaManager;

class AuthApiController extends ApiController
{
    private UserRepositoryInterface $users;
    private Translator $translator;
    private TwoFactorManager $totp;
    private PersonalAccessToken $personalAccessToken;
    private PasswordResetManager $passwordResetManager;
    private MailerInterface $mailer;
    private ?TemplatedMailSenderInterface $templatedMailSender;
    private ?LoginSecurityInterface $loginSecurity;
    private ?SettingsSchemaManager $settings;
    private ?CredentialVerificationServiceInterface $credentialVerifier;

    public function __construct(
        ?UserRepositoryInterface $users = null,
        ?Translator $translator = null,
        ?TwoFactorManager $totp = null,
        ?PersonalAccessToken $personalAccessToken = null,
        ?PasswordResetManager $passwordResetManager = null,
        ?MailerInterface $mailer = null,
        ?LoginSecurityInterface $loginSecurity = null,
        ?SettingsSchemaManager $settings = null,
        ?TemplatedMailSenderInterface $templatedMailSender = null,
        ?CredentialVerificationServiceInterface $credentialVerifier = null
    ) {
        $this->users = $users ?? app(UserRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->totp = $totp ?? app(TwoFactorManager::class);
        $this->personalAccessToken = $personalAccessToken ?? app(PersonalAccessToken::class);
        $this->passwordResetManager = $passwordResetManager ?? app(PasswordResetManager::class);
        $this->mailer = $mailer ?? app(MailerInterface::class);
        $this->templatedMailSender = $templatedMailSender ?? (function_exists('app') && app()->has(TemplatedMailSenderInterface::class) ? app(TemplatedMailSenderInterface::class) : null);
        $this->loginSecurity = $loginSecurity ?? (app()->has(LoginSecurityInterface::class) ? app(LoginSecurityInterface::class) : null);
        $this->settings = $settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : null);
        $this->credentialVerifier = $credentialVerifier ?? (function_exists('app') && app()->has(CredentialVerificationServiceInterface::class) ? app(CredentialVerificationServiceInterface::class) : null);
    }

    public function register(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $username = trim($body['username'] ?? '');
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        if (!$username || !$email || !$password) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.username_email_password')]), 422);
        }

        $existing = $this->users->findByEmail($email);
        if ($existing) {
            return $this->jsonError($this->translator->trans('messages.email_taken'), 400);
        }

        $settingsManager = class_exists(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : null;
        $defaultRoleId = $settingsManager ? (int)$settingsManager->getSetting('default_member_role_id', Role::ROLE_MEMBER) : Role::ROLE_MEMBER;

        $user = new User();
        $user->username = $username;
        $user->email = $email;
        $user->password_hash = password_hash($password, PASSWORD_ARGON2ID);
        $user->role_id = $defaultRoleId;
        $user->created_at = date('Y-m-d H:i:s');
        $this->users->save($user);

        $token = $this->personalAccessToken->issueToken((int)$user->id, 'api');

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.logged_in'),
            'user' => UserResource::toArray($user),
            'token' => $token,
        ], 201);
    }

    public function login(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $ipAddress = (string)($request->getServerParams()['REMOTE_ADDR'] ?? '0.0.0.0');
        $isLocal = in_array($ipAddress, ['127.0.0.1', '::1', '0.0.0.0'], true) || str_starts_with($ipAddress, '172.') || str_starts_with($ipAddress, '192.168.');
        $decision = $isLocal ? ['retry_after' => 0, 'captcha_required' => false] : ($this->loginSecurity?->inspect($email, $ipAddress) ?? ['retry_after' => 0, 'captcha_required' => false]);
        if ((int)$decision['retry_after'] > 0 || ((bool)$decision['captcha_required'] && empty($body['captcha_verified']))) {
            return $this->jsonError($this->translator->trans((bool)$decision['captcha_required'] ? 'plugins.security_enhancements.captcha_required' : 'plugins.security_enhancements.too_many_attempts'), 429);
        }

        $user = $this->users->findByEmail($email);
        if (!$user instanceof User) {
            $user = $this->users->findByUsername($email);
        }

        $isValid = false;
        if ($user instanceof User) {
            $isValid = $this->credentialVerifier instanceof CredentialVerificationServiceInterface
                ? $this->credentialVerifier->verifyPassword($user, $password)
                : password_verify($password, (string)$user->password_hash);
        }

        if (!$isValid || !$user instanceof User) {
            $this->loginSecurity?->recordAttempt($email, $ipAddress, $request->getHeaderLine('User-Agent'), false, null, $request->getHeaderLine('CF-IPCountry'), $request->getHeaderLine('X-Geo-City'));
            return $this->jsonError($this->translator->trans('messages.invalid_credentials'), 401);
        }

        if (password_needs_rehash((string)$user->password_hash, PASSWORD_ARGON2ID)) {
            $user->password_hash = password_hash($password, PASSWORD_ARGON2ID);
            $user->updated_at = date('Y-m-d H:i:s');
            $this->users->save($user);
        }

        $token = $this->personalAccessToken->issueToken((int)$user->id, 'api');
        $is2FaRequired = (bool)($this->settings?->getSetting('two_factor_required', false) ?? false);
        $this->loginSecurity?->recordAttempt($email, $ipAddress, $request->getHeaderLine('User-Agent'), true, (int)$user->id, $request->getHeaderLine('CF-IPCountry'), $request->getHeaderLine('X-Geo-City'));

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.logged_in'),
            'user' => UserResource::toArray($user),
            'token' => $token,
            'access_token' => $token,
            'token_type' => 'Bearer',
            'requires_2fa' => $is2FaRequired || !empty($user->two_factor_secret),
        ]);
    }

    public function me(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);

        $user = $this->users->find($userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }
        return $this->jsonResponse(['data' => UserResource::toArray($user)]);
    }

    public function verify2Fa(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $code = $body['code'] ?? '';
        $user = $this->users->find($this->authenticatedUserId($request));
        $secret = $user instanceof User ? ($user->two_factor_secret ?? '') : '';

        if (!$secret || !$code) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.secret_code')]), 422);
        }

        $valid = $this->totp->verifyCode($secret, $code);
        if (!$valid) {
            return $this->jsonError($this->translator->trans('messages.invalid_code'), 400);
        }

        return $this->jsonResponse(['message' => $this->translator->trans('messages.2fa_verified')]);
    }

    public function refreshToken(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $auth = $request->getHeaderLine('Authorization');
        $oldToken = str_starts_with($auth, 'Bearer ') ? trim(substr($auth, 7)) : '';
        if ($oldToken !== '') {
            $this->personalAccessToken->revokeToken($oldToken, $userId);
        }

        $newToken = $this->personalAccessToken->issueToken($userId, 'api-refresh');

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.token_refreshed'),
            'token' => $newToken,
            'access_token' => $newToken,
        ]);
    }

    public function forgotPassword(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $email = trim($body['email'] ?? '');
        if (!$email) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.email')]), 422);
        }

        $token = $this->passwordResetManager->createResetToken($email);
        if ($token !== null) {
            $resetUrl = route('password.reset') . '?token=' . rawurlencode($token);
            if ($this->templatedMailSender !== null) {
                $this->templatedMailSender->send('password_reset', $email, [
                    'username' => $email,
                    'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
                    'reset_url' => $resetUrl,
                    'action_url' => $resetUrl,
                ], function_exists('current_locale') ? current_locale() : 'tr');
            } else {
                $this->mailer->send(
                    $email,
                    $this->translator->trans('messages.password_reset_subject'),
                    $this->translator->trans('messages.password_reset_body', ['url' => $resetUrl])
                );
            }
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.password_reset_sent'),
        ]);
    }

    public function resetPassword(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $token = $body['token'] ?? '';
        $password = $body['password'] ?? '';

        if (!$token || !$password) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.token_password')]), 422);
        }

        $success = $this->passwordResetManager->resetPassword($token, $password);

        if (!$success) {
            return $this->jsonError($this->translator->trans('messages.invalid_reset_token'), 400);
        }

        return $this->jsonResponse(['message' => $this->translator->trans('messages.password_reset_success')]);
    }

    public function revokeToken(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $authorization = $request->getHeaderLine('Authorization');
        $token = str_starts_with($authorization, 'Bearer ') ? trim(substr($authorization, 7)) : '';
        if ($token === '' || !$this->personalAccessToken->revokeToken($token, $userId)) {
            return $this->jsonError($this->translator->trans('messages.invalid_token'), 400);
        }

        return $this->jsonResponse(['message' => $this->translator->trans('messages.token_revoked')]);
    }

    public function logout(Psr7Request $request): Psr7Response
    {
        return $this->revokeToken($request);
    }

    public function storeGuestNickname(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        $nickname = trim((string)($body['nickname'] ?? ''));
        $guestService = new \App\Auth\GuestIdentityService($this->users, $this->translator);
        $validation = $guestService->validateNickname($nickname);

        if (!$validation->isValid()) {
            return $this->jsonError($validation->getMessage() ?? $this->translator->trans('auth.guest_nickname_invalid'), 422);
        }

        $guestService->storeGuestNickname($nickname);

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('auth.guest_nickname_saved'),
            'nickname' => $nickname,
        ]);
    }
}
