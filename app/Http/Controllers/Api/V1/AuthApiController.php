<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Api\resources\UserResource;
use App\Auth\PersonalAccessToken;
use App\Auth\TwoFactorManager;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class AuthApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;
    private TwoFactorManager $totp;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null, ?TwoFactorManager $totp = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
        $this->totp = $totp ?? new TwoFactorManager();
    }

    public function register(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $username = trim($body['username'] ?? '');
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        if (!$username || !$email || !$password) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => 'username, email, password']), 422);
        }

        $existing = $this->em->findOneBy(User::class, ['email' => $email]);
        if ($existing) {
            return $this->jsonError($this->translator->trans('messages.email_taken', [], 'en'), 400);
        }

        $user = new User();
        $user->username = $username;
        $user->email = $email;
        $user->password_hash = password_hash($password, PASSWORD_ARGON2ID);
        $user->created_at = date('Y-m-d H:i:s');
        $this->em->save($user);

        $token = PersonalAccessToken::generate($user->id, ['*']);

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.logged_in'),
            'user' => UserResource::toArray($user),
            'token' => $token,
        ], 201);
    }

    public function login(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        /** @var User|null $user */
        $user = $this->em->findOneBy(User::class, ['email' => $email]);
        if (!$user || !password_verify($password, $user->password_hash ?? '')) {
            return $this->jsonError($this->translator->trans('messages.invalid_credentials'), 401);
        }

        $token = PersonalAccessToken::generate($user->id, ['*']);

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.logged_in'),
            'user' => UserResource::toArray($user),
            'token' => $token,
        ]);
    }

    public function me(Psr7Request $request): Psr7Response
    {
        $userId = (int)($request->getQueryParams()['user_id'] ?? 1);
        /** @var User|null $user */
        $user = $this->em->find(User::class, $userId);
        if (!$user) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }
        return $this->jsonResponse(['data' => UserResource::toArray($user)]);
    }

    public function verify2Fa(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $secret = $body['secret'] ?? '';
        $code = $body['code'] ?? '';

        if (!$secret || !$code) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => 'secret, code']), 422);
        }

        $valid = $this->totp->verifyCode($secret, $code);
        if (!$valid) {
            return $this->jsonError($this->translator->trans('messages.invalid_code'), 400);
        }

        return $this->jsonResponse(['message' => $this->translator->trans('messages.2fa_verified')]);
    }

    public function refreshToken(Psr7Request $request): Psr7Response
    {
        $userId = (int)($request->getQueryParams()['user_id'] ?? 1);
        $newToken = PersonalAccessToken::generate($userId, ['*']);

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
            return $this->jsonError($this->translator->trans('validation.required', ['field' => 'email']), 422);
        }

        $resetMgr = new \App\Auth\PasswordResetManager($this->em);
        $token = $resetMgr->createResetToken($email);

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.password_reset_sent'),
            'reset_token' => $token,
        ]);
    }

    public function resetPassword(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $token = $body['token'] ?? '';
        $password = $body['password'] ?? '';

        if (!$token || !$password) {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => 'token, password']), 422);
        }

        $resetMgr = new \App\Auth\PasswordResetManager($this->em);
        $success = $resetMgr->resetPassword($token, $password);

        if (!$success) {
            return $this->jsonError($this->translator->trans('messages.invalid_reset_token'), 400);
        }

        return $this->jsonResponse(['message' => $this->translator->trans('messages.password_reset_success')]);
    }

    public function revokeToken(Psr7Request $request): Psr7Response
    {
        return $this->jsonResponse(['message' => $this->translator->trans('messages.token_revoked')]);
    }
}
