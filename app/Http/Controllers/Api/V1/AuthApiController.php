<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Auth\PersonalAccessToken;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class AuthApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function register(Psr7Request $request): Psr7Response
    {
        $body = json_decode($request->getBody()->getContents(), true) ?? [];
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
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
            ],
            'token' => $token,
        ], 201);
    }

    public function login(Psr7Request $request): Psr7Response
    {
        $body = json_decode($request->getBody()->getContents(), true) ?? [];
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
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
            ],
            'token' => $token,
        ]);
    }
}
