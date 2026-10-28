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

    public function __construct(
        ?UserRepositoryInterface $users = null,
        ?Translator $translator = null,
        ?TwoFactorManager $totp = null,
        ?PersonalAccessToken $personalAccessToken = null,
        ?PasswordResetManager $passwordResetManager = null,
        ?MailerInterface $mailer = null,
        private ?LoginSecurityInterface $loginSecurity = null,
        private ?SettingsSchemaManager $settings = null,
        private ?TemplatedMailSenderInterface $templatedMailSender = null,
        private ?CredentialVerificationServiceInterface $credentialVerifier = null
    ) {
        $this->users = $users ?? $this->resolveService(UserRepositoryInterface::class);
        $this->translator = $translator ?? $this->resolveService(Translator::class);
        $this->totp = $totp ?? $this->resolveService(TwoFactorManager::class);
        $this->personalAccessToken = $personalAccessToken ?? $this->resolveService(PersonalAccessToken::class);
        $this->passwordResetManager = $passwordResetManager ?? $this->resolveService(PasswordResetManager::class);
        $this->mailer = $mailer ?? $this->resolveService(MailerInterface::class);
        $this->templatedMailSender ??= $this->resolveOptionalService(TemplatedMailSenderInterface::class);
        $this->loginSecurity ??= $this->resolveOptionalService(LoginSecurityInterface::class);
        $this->settings ??= $this->resolveOptionalService(SettingsSchemaManager::class);
        $this->credentialVerifier ??= $this->resolveOptionalService(CredentialVerificationServiceInterface::class);
    }

    public function register(Psr7Request $request): Psr7Response
    {
        $settingsManager = $this->settings ?? (class_exists(SettingsSchemaManager::class) ? $this->resolveOptionalService(SettingsSchemaManager::class) : null);
        if ($settingsManager !== null && !(bool)$settingsManager->getSetting('registration_open', true)) {
            return $this->jsonError($this->translator->trans('auth.registration_closed_title'), 403);
        }

        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if (!$username || !$email || !$password) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.username_email_password')]), 422);
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->jsonError($this->translator->trans('validation.email', ['field' => $this->translator->trans('auth.email')]), 422);
        }
        if (mb_strlen($password, 'UTF-8') < 8) {
            return $this->jsonError($this->translator->trans('auth.password_min_length'), 422);
        }
        if ($this->users->findByEmail($email)) {
            return $this->jsonError($this->translator->trans('messages.email_taken'), 400);
        }
        if ($this->users->findByUsername($username) instanceof User) {
            return $this->jsonError($this->translator->trans('auth.username_taken'), 400);
        }

        $defaultRoleId = $settingsManager ? (int)$settingsManager->getSetting('default_member_role_id', Role::ROLE_MEMBER) : Role::ROLE_MEMBER;
        $requireVerification = $settingsManager !== null && (bool)$settingsManager->getSetting('registration_email_verification_required', false);

        $user = new User();
        $user->username = $username;
        $user->email = $email;
        $user->password_hash = password_hash($password, PASSWORD_ARGON2ID);
        $user->role_id = $defaultRoleId;
        $user->email_verification_required = $requireVerification ? 1 : 0;
        $user->created_at = date('Y-m-d H:i:s');
        $this->users->save($user);

        if ($user->requiresEmailVerification()) {
            return $this->jsonResponse(['message' => $this->translator->trans('auth.verification_required'), 'user' => UserResource::toArray($user), 'token' => null, 'requires_verification' => true], 201);
        }

        $token = $this->personalAccessToken->issueToken((int)$user->id, 'api');
        return $this->jsonResponse(['message' => $this->translator->trans('messages.logged_in'), 'user' => UserResource::toArray($user), 'token' => $token], 201);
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
        $ipAddress = (new \App\Security\ClientIpResolver())->resolve($request);
        $decision = $this->loginSecurity?->inspect($email, $ipAddress) ?? ['retry_after' => 0, 'captcha_required' => false];
        $captchaToken = (string)($body['captcha_token'] ?? ($body['g-recaptcha-response'] ?? ($body['cf-turnstile-response'] ?? '')));
        $captchaValid = true;
        if ((bool)$decision['captcha_required']) {
            $verifier = $this->resolveOptionalService(\App\Application\Contracts\CaptchaProviderInterface::class) ?? \App\Security\CaptchaVerifier::createNative();
            $captchaValid = $verifier->verify($captchaToken, $ipAddress);
        }
        if ((int)$decision['retry_after'] > 0 || !$captchaValid) {
            return $this->jsonError($this->translator->trans((bool)$decision['captcha_required'] ? 'plugins.security_enhancements.captcha_required' : 'plugins.security_enhancements.too_many_attempts'), 429);
        }

        $user = $this->users->findByEmail($email) ?? $this->users->findByUsername($email);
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

        if ($user->isBanned() || $user->isSuspended()) {
            return $this->jsonError($this->translator->trans('auth.account_banned'), 403);
        }

        if ($user->requiresEmailVerification()) {
            return $this->jsonError($this->translator->trans('auth.email_unverified'), 403);
        }

        if (password_needs_rehash((string)$user->password_hash, PASSWORD_ARGON2ID)) {
            $user->password_hash = password_hash($password, PASSWORD_ARGON2ID);
            $user->updated_at = date('Y-m-d H:i:s');
            $this->users->save($user);
        }

        $is2FaRequired = (bool)($this->settings?->getSetting('two_factor_required', false) ?? false);
        $requires2Fa = $is2FaRequired || !empty($user->two_factor_secret);
        $token = $requires2Fa ? null : $this->personalAccessToken->issueToken((int)$user->id, 'api');
        $this->loginSecurity?->recordAttempt($email, $ipAddress, $request->getHeaderLine('User-Agent'), true, (int)$user->id, $request->getHeaderLine('CF-IPCountry'), $request->getHeaderLine('X-Geo-City'));

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.logged_in'),
            'user' => UserResource::toArray($user),
            'token' => $token,
            'access_token' => $token,
            'token_type' => $token !== null ? 'Bearer' : null,
            'requires_2fa' => $requires2Fa,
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
        $code = (string)($body['code'] ?? '');
        $userId = $this->authenticatedUserId($request);
        $ipAddress = (new \App\Security\ClientIpResolver())->resolve($request);
        $rateKey = '2fa_user_' . $userId;
        $decision = $this->loginSecurity?->inspect($rateKey, $ipAddress) ?? ['retry_after' => 0];
        if ((int)($decision['retry_after'] ?? 0) > 0) {
            return $this->jsonError($this->translator->trans('plugins.security_enhancements.too_many_attempts'), 429);
        }

        $user = $this->users->find($userId);
        $secret = $user instanceof User ? ($user->two_factor_secret ?? '') : '';
        if (!$secret || !$code) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.secret_code')]), 422);
        }

        if (!$this->totp->verifyCode($secret, $code)) {
            $this->loginSecurity?->recordAttempt($rateKey, $ipAddress, $request->getHeaderLine('User-Agent'), false, $userId > 0 ? $userId : null);
            return $this->jsonError($this->translator->trans('messages.invalid_code'), 400);
        }

        $this->loginSecurity?->recordAttempt($rateKey, $ipAddress, $request->getHeaderLine('User-Agent'), true, $userId > 0 ? $userId : null);
        return $this->jsonResponse(['message' => $this->translator->trans('messages.2fa_verified')]);
    }

    public function refreshToken(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $auth = $request->getHeaderLine('Authorization');
        $oldToken = str_starts_with($auth, 'Bearer ') ? trim(substr($auth, 7)) : '';
        $scopes = ['*'];
        $tenantId = null;
        if ($oldToken !== '') {
            $verified = $this->personalAccessToken->verifyToken($oldToken);
            if (is_array($verified)) {
                $scopes = is_array($verified['scopes'] ?? null) && $verified['scopes'] !== [] ? $verified['scopes'] : ['*'];
                $tenantId = isset($verified['tenant_id']) ? (int)$verified['tenant_id'] : null;
            }
            $this->personalAccessToken->revokeToken($oldToken, $userId);
        }

        $newToken = $this->personalAccessToken->issueToken($userId, 'api-refresh', $scopes, 2592000, $tenantId);
        return $this->jsonResponse(['message' => $this->translator->trans('messages.token_refreshed'), 'token' => $newToken, 'access_token' => $newToken]);
    }

    public function forgotPassword(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $email = trim((string)($body['email'] ?? ''));
        if (!$email) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.email')]), 422);
        }

        $token = $this->passwordResetManager->createResetToken($email);
        if ($token !== null) {
            $resetUrl = route('password.reset') . '?token=' . rawurlencode($token);
            if ($this->templatedMailSender !== null) {
                $this->templatedMailSender->send('password_reset', $email, ['username' => $email, 'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum', 'reset_url' => $resetUrl, 'action_url' => $resetUrl], function_exists('current_locale') ? current_locale() : 'tr');
            } else {
                $this->mailer->send($email, $this->translator->trans('messages.password_reset_subject'), $this->translator->trans('messages.password_reset_body', ['url' => $resetUrl]));
            }
        }

        return $this->jsonResponse(['message' => $this->translator->trans('messages.password_reset_sent')]);
    }

    public function resetPassword(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $token = (string)($body['token'] ?? '');
        $password = (string)($body['password'] ?? '');

        if (!$token || !$password) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.token_password')]), 422);
        }
        if (mb_strlen($password, 'UTF-8') < 8) {
            return $this->jsonError($this->translator->trans('auth.password_min_length'), 422);
        }

        if (!$this->passwordResetManager->resetPassword($token, $password)) {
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
        return $this->jsonResponse(['success' => true, 'message' => $this->translator->trans('auth.guest_nickname_saved'), 'nickname' => $nickname]);
    }
}
