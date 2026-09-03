<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Api\resources\UserResource;
use App\Auth\PersonalAccessToken;
use App\Auth\PasswordResetManager;
use App\Auth\TwoFactorManager;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\LoginSecurityInterface;
use App\Domain\Entities\User;
use App\Domain\Entities\Role;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Notifications\MailerInterface;

class AuthApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;
    private TwoFactorManager $totp;
    private PersonalAccessToken $personalAccessToken;
    private PasswordResetManager $passwordResetManager;
    private MailerInterface $mailer;
    private ?LoginSecurityInterface $loginSecurity;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Translator $translator = null,
        ?TwoFactorManager $totp = null,
        ?PersonalAccessToken $personalAccessToken = null,
        ?PasswordResetManager $passwordResetManager = null,
        ?MailerInterface $mailer = null,
        ?LoginSecurityInterface $loginSecurity = null
    )
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->totp = $totp ?? app(TwoFactorManager::class);
        $this->personalAccessToken = $personalAccessToken ?? app(PersonalAccessToken::class);
        $this->passwordResetManager = $passwordResetManager ?? app(PasswordResetManager::class);
        $this->mailer = $mailer ?? app(MailerInterface::class);
        $this->loginSecurity = $loginSecurity ?? (app()->has(LoginSecurityInterface::class) ? app(LoginSecurityInterface::class) : null);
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

        $existing = $this->em->findOneBy(User::class, ['email' => $email]);
        if ($existing) {
            return $this->jsonError($this->translator->trans('messages.email_taken'), 400);
        }

        $settingsManager = class_exists(\App\Settings\SettingsSchemaManager::class) ? app(\App\Settings\SettingsSchemaManager::class) : null;
        $defaultRoleId = $settingsManager ? (int)$settingsManager->getSetting('default_member_role_id', Role::ROLE_MEMBER) : Role::ROLE_MEMBER;

        $user = new User();
        $user->username = $username;
        $user->email = $email;
        $user->password_hash = password_hash($password, PASSWORD_ARGON2ID);
        $user->role_id = $defaultRoleId;
        $user->created_at = date('Y-m-d H:i:s');
        $this->em->save($user);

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
        $decision = $this->loginSecurity?->inspect($email, $ipAddress) ?? ['retry_after' => 0, 'captcha_required' => false];
        if ((int)$decision['retry_after'] > 0 || ((bool)$decision['captcha_required'] && empty($body['captcha_verified']))) {
            return $this->jsonError($this->translator->trans((bool)$decision['captcha_required'] ? 'plugins.security_enhancements.captcha_required' : 'plugins.security_enhancements.too_many_attempts'), 429);
        }

        $user = $this->em->findOneBy(User::class, ['email' => $email]);
        if (!$user instanceof User || !password_verify($password, (string)$user->password_hash)) {
            $this->loginSecurity?->recordAttempt($email, $ipAddress, $request->getHeaderLine('User-Agent'), false, null, $request->getHeaderLine('CF-IPCountry'), $request->getHeaderLine('X-Geo-City'));
            return $this->jsonError($this->translator->trans('messages.invalid_credentials'), 401);
        }

        $token = $this->personalAccessToken->issueToken((int)$user->id, 'api');
        $settingsManager = new \App\Settings\SettingsSchemaManager();
        $is2FaRequired = (bool)$settingsManager->getSetting('two_factor_required', false);
        $this->loginSecurity?->recordAttempt($email, $ipAddress, $request->getHeaderLine('User-Agent'), true, (int)$user->id, $request->getHeaderLine('CF-IPCountry'), $request->getHeaderLine('X-Geo-City'));

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.logged_in'),
            'user' => UserResource::toArray($user),
            'token' => $token,
            'requires_2fa' => $is2FaRequired || !empty($user->two_factor_secret),
        ]);
    }

    public function me(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);

        $user = $this->em->find(User::class, $userId);
        if (!$user instanceof User) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }
        return $this->jsonResponse(['data' => UserResource::toArray($user)]);
    }

    public function verify2Fa(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $code = $body['code'] ?? '';
        $user = $this->em->find(User::class, $this->authenticatedUserId($request));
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
        $newToken = $this->personalAccessToken->issueToken($userId, 'api-refresh');

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.token_refreshed'),
            'token' => $newToken,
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
            $baseUrl = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
            $resetUrl = $baseUrl . '/reset-password?token=' . rawurlencode($token);
            $this->mailer->send(
                $email,
                $this->translator->trans('messages.password_reset_subject'),
                $this->translator->trans('messages.password_reset_body', ['url' => $resetUrl])
            );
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
}
