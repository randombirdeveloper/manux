<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Auth\OAuthAccountLinker;
use App\Auth\Contracts\OAuthProviderResolverInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use Psr\Log\LoggerInterface;
use Throwable;

final class AuthOAuthWebController
{
    private readonly bool $enabled;

    public function __construct(
        private readonly ?OAuthAccountLinker $accountLinker = null,
        private readonly ?OAuthProviderResolverInterface $providers = null,
        ?bool $enabled = null,
        private readonly ?LoggerInterface $logger = null
    ) {
        $this->enabled = $enabled ?? filter_var($_ENV['OAUTH_ENABLED'] ?? false, FILTER_VALIDATE_BOOL);
    }

    public function redirect(Psr7Request $request, string $provider): Psr7Response
    {
        if (!$this->enabled) {
            return $this->loginRedirect();
        }
        $oauthProvider = $this->providerResolver()->resolve($provider);
        if ($oauthProvider === null) {
            return $this->loginRedirect();
        }

        $this->startSession();
        $state = bin2hex(random_bytes(32));
        $verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $_SESSION['oauth_state'] = $state;
        $_SESSION['oauth_verifier'] = $verifier;
        $_SESSION['oauth_provider'] = strtolower(trim($provider));

        return new Psr7Response(302, ['Location' => $oauthProvider->getAuthorizationUrl($state, $challenge)], '');
    }

    public function callback(Psr7Request $request, string $provider): Psr7Response
    {
        $this->startSession();
        $query = $request->getQueryParams();
        $code = trim((string)($query['code'] ?? ''));
        $state = trim((string)($query['state'] ?? ''));
        $savedState = (string)($_SESSION['oauth_state'] ?? '');
        $verifier = (string)($_SESSION['oauth_verifier'] ?? '');
        $savedProvider = (string)($_SESSION['oauth_provider'] ?? '');
        $currentUserId = (int)($_SESSION['user_id'] ?? 0);

        unset($_SESSION['oauth_state'], $_SESSION['oauth_verifier'], $_SESSION['oauth_provider']);

        if (!$this->enabled
            || $code === ''
            || $state === ''
            || $savedState === ''
            || !hash_equals($savedState, $state)
            || !hash_equals($savedProvider, strtolower(trim($provider)))) {
            return $this->loginRedirect();
        }

        $oauthProvider = $this->providerResolver()->resolve($provider);
        if ($oauthProvider === null) {
            return $this->loginRedirect();
        }

        try {
            $profile = $oauthProvider->fetchUserFromCode($code, $verifier !== '' ? $verifier : null);
            $user = $this->linker()->authenticate($provider, $profile, $currentUserId > 0 ? $currentUserId : null);
            if ($user->isBanned()) {
                return $this->loginRedirect();
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user->id;
            $_SESSION['username'] = $user->username;
            $_SESSION['role_id'] = $user->role_id;

            return new Psr7Response(302, ['Location' => route('forum.index')], '');
        } catch (Throwable $exception) {
            $this->applicationLogger()->warning(__('errors.oauth_failed'), [
                'provider' => strtolower(trim($provider)),
                'exception_type' => $exception::class,
            ]);
            return $this->loginRedirect();
        }
    }

    private function providerResolver(): OAuthProviderResolverInterface
    {
        return $this->providers ?? app(OAuthProviderResolverInterface::class);
    }

    private function linker(): OAuthAccountLinker
    {
        return $this->accountLinker ?? app(OAuthAccountLinker::class);
    }

    private function applicationLogger(): LoggerInterface
    {
        return $this->logger ?? app(LoggerInterface::class);
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function loginRedirect(): Psr7Response
    {
        return new Psr7Response(302, ['Location' => route('login')], '');
    }
}
