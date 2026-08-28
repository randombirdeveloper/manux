<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\EntityStoreInterface;
use App\Auth\OAuth\DiscordProvider;
use App\Auth\OAuth\GitHubProvider;
use App\Auth\OAuth\GoogleProvider;
use App\Auth\OAuth\OAuthProvider;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class AuthOAuthWebController
{
    private EntityStoreInterface $em;

    public function __construct(
        ?EntityStoreInterface $em = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function redirect(Psr7Request $request, string $provider): Psr7Response
    {
        $oauthProvider = $this->resolveProvider($provider);
        if ($oauthProvider === null) {
            $redirectUrl = function_exists('route') ? route('login') : '/login';
            return new Psr7Response(302, ['Location' => $redirectUrl], '');
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $state = bin2hex(random_bytes(16));
        $verifier = bin2hex(random_bytes(32));
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $_SESSION['oauth_state'] = $state;
        $_SESSION['oauth_verifier'] = $verifier;
        $_SESSION['oauth_provider'] = $provider;

        $authUrl = $oauthProvider->getAuthorizationUrl($state, $challenge);
        return new Psr7Response(302, ['Location' => $authUrl], '');
    }

    public function callback(Psr7Request $request, string $provider): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $queryParams = $request->getQueryParams();
        $code = trim((string)($queryParams['code'] ?? ''));
        $state = trim((string)($queryParams['state'] ?? ''));
        $savedState = (string)($_SESSION['oauth_state'] ?? '');
        $verifier = (string)($_SESSION['oauth_verifier'] ?? '');

        unset($_SESSION['oauth_state'], $_SESSION['oauth_verifier'], $_SESSION['oauth_provider']);

        if ($code === '' || $state === '' || !hash_equals($savedState, $state)) {
            $redirectUrl = function_exists('route') ? route('login') : '/login';
            return new Psr7Response(302, ['Location' => $redirectUrl], '');
        }

        $oauthProvider = $this->resolveProvider($provider);
        if ($oauthProvider === null) {
            $redirectUrl = function_exists('route') ? route('login') : '/login';
            return new Psr7Response(302, ['Location' => $redirectUrl], '');
        }

        try {
            $profile = $oauthProvider->fetchUserFromCode($code, $verifier !== '' ? $verifier : null);
            $email = trim((string)($profile['email'] ?? ''));
            $username = trim((string)($profile['username'] ?? ''));

            if ($email === '') {
                $email = strtolower($provider) . '_' . ($profile['id'] ?? bin2hex(random_bytes(4))) . '@oauth.local';
            }

            $users = $this->em->findBy(User::class, ['email' => $email]);
            $user = $users[0] ?? null;

            if (!$user instanceof User) {
                if ($username === '') {
                    $username = 'user_' . substr(bin2hex(random_bytes(4)), 0, 8);
                }
                $existingUsername = $this->em->findBy(User::class, ['username' => $username]);
                if (!empty($existingUsername)) {
                    $username .= '_' . substr(bin2hex(random_bytes(2)), 0, 4);
                }

                $user = new User();
                $user->username = $username;
                $user->email = $email;
                $user->password_hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                $user->role_id = 2;
                $user->is_active = true;
                $user->created_at = date('Y-m-d H:i:s');
                $user->updated_at = date('Y-m-d H:i:s');

                $this->em->persist($user);
                $this->em->flush();
            }

            $_SESSION['user_id'] = $user->id;
            $_SESSION['username'] = $user->username;
            $_SESSION['role_id'] = $user->role_id;

            $redirectUrl = function_exists('route') ? route('forum.index') : '/';
            return new Psr7Response(302, ['Location' => $redirectUrl], '');
        } catch (\Throwable) {
            $redirectUrl = function_exists('route') ? route('login') : '/login';
            return new Psr7Response(302, ['Location' => $redirectUrl], '');
        }
    }

    private function resolveProvider(string $provider): ?OAuthProvider
    {
        return match (strtolower($provider)) {
            'github' => new GitHubProvider(),
            'google' => new GoogleProvider(),
            'discord' => new DiscordProvider(),
            default => null,
        };
    }
}
