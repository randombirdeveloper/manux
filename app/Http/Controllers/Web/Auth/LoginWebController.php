<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Auth;

use App\Application\Auth\AuthenticationFlowService;
use App\Application\Auth\RememberLoginService;
use App\Application\Contracts\LoginSecurityInterface;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\LoginUserCommand;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class LoginWebController
{
    public function __construct(
        private readonly Translator $translator,
        private readonly TemplateEngine $view,
        private readonly CommandBus $commandBus,
        private readonly SessionAuthenticatorInterface $session,
        private readonly AuthenticationFlowService $authenticationFlowService,
        private readonly RememberLoginService $rememberLoginService,
        private readonly ?LoginSecurityInterface $loginSecurity = null,
        private readonly ?SettingsSchemaManager $settings = null
    ) {
    }

    public function showLogin(Psr7Request $request): Psr7Response
    {
        if (AuthHelper::isAlreadyLoggedIn($this->session)) {
            return new Psr7Response(302, ['Location' => route('forum.index')], '');
        }

        $params = $request->getQueryParams();
        $returnTo = AuthHelper::sanitizeReturnTo((string)($params['return_to'] ?? ($params['return'] ?? '')));

        $html = $this->view->render('auth/login', [
            'title' => $this->trans('auth.login_title'),
            'returnTo' => $returnTo,
            'identifier' => '',
            'error' => null,
            'retryAfter' => 0,
            'captchaRequired' => false,
        ], 'layouts/auth');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function login(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $identifier = trim((string)($body['identifier'] ?? ($body['email'] ?? '')));
        $password = (string)($body['password'] ?? '');
        $remember = !empty($body['remember']);
        $returnTo = AuthHelper::sanitizeReturnTo((string)($body['return_to'] ?? ($body['return'] ?? '')));

        $ipAddress = (new \App\Security\ClientIpResolver())->resolve($request);
        $userAgent = (string)($request->getHeaderLine('User-Agent'));
        $country = (string)($request->getHeaderLine('CF-IPCountry'));
        $city = (string)($request->getHeaderLine('X-Geo-City'));

        $decision = $this->loginSecurity?->inspect($identifier, $ipAddress) ?? ['retry_after' => 0, 'captcha_required' => false];
        $captchaToken = (string)($body['captcha_token'] ?? ($body['g-recaptcha-response'] ?? ($body['cf-turnstile-response'] ?? '')));
        $captchaValid = true;
        if ((bool)$decision['captcha_required']) {
            $verifier = (function_exists('app') && app()->has(\App\Application\Contracts\CaptchaProviderInterface::class))
                ? app(\App\Application\Contracts\CaptchaProviderInterface::class)
                : \App\Security\CaptchaVerifier::createNative();
            $captchaValid = $verifier->verify($captchaToken, $ipAddress);
        }
        if ((int)$decision['retry_after'] > 0 || !$captchaValid) {
            $errorMessage = (bool)$decision['captcha_required']
                ? $this->trans('plugins.security_enhancements.captcha_required')
                : $this->trans('auth.too_many_attempts', ['seconds' => (int)$decision['retry_after']]);

            $html = $this->view->render('auth/login', [
                'error' => $errorMessage,
                'title' => $this->trans('auth.login_title'),
                'returnTo' => $returnTo,
                'identifier' => $identifier,
                'retryAfter' => (int)$decision['retry_after'],
                'captchaRequired' => (bool)$decision['captcha_required'],
            ], 'layouts/auth');

            return new Psr7Response(429, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Retry-After' => (string)max(1, (int)$decision['retry_after']),
                'X-Captcha-Required' => (bool)$decision['captcha_required'] ? '1' : '0',
            ], $html);
        }

        $user = $this->commandBus->dispatch(new LoginUserCommand($identifier, $password));

        if ($user instanceof User) {
            $this->loginSecurity?->recordAttempt(
                $identifier,
                $ipAddress,
                $userAgent,
                true,
                (int)$user->id,
                $country,
                $city
            );

            if ($user->isBanned() || $user->isSuspended()) {
                $this->session->clear();
                $html = $this->view->render('auth/login', [
                    'error' => $this->trans('auth.account_banned'),
                    'title' => $this->trans('auth.login_title'),
                    'returnTo' => $returnTo,
                    'identifier' => $identifier,
                    'retryAfter' => 0,
                    'captchaRequired' => false,
                ], 'layouts/auth');
                return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
            }

            if ($user->requiresEmailVerification()) {
                $this->session->clear();
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['unverified_user_id'] = (int)$user->id;
                $_SESSION['unverified_user_email'] = $user->email;
                return new Psr7Response(302, ['Location' => route('verification.notice')], '');
            }

            $twoFactorRequired = (bool)($this->settings?->getSetting('two_factor_required', false) ?? false);
            $hasTwoFactor = !empty($user->two_factor_secret);
            if ($hasTwoFactor || $twoFactorRequired) {
                $this->session->clear();
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['2fa_pending_user_id'] = (int)$user->id;
                $_SESSION['2fa_remember_me'] = $remember;
                return new Psr7Response(302, ['Location' => route('login') . '?2fa=1'], '');
            }

            if ($remember) {
                $this->rememberLoginService->createRememberToken((int)$user->id, $userAgent, $ipAddress);
            }

            $destination = $returnTo !== '' ? $returnTo : route('forum.index');
            return new Psr7Response(302, ['Location' => $destination], '');
        }

        $this->loginSecurity?->recordAttempt(
            $identifier,
            $ipAddress,
            $userAgent,
            false,
            null,
            $country,
            $city
        );

        $html = $this->view->render('auth/login', [
            'error' => $this->trans('auth.login_failed'),
            'title' => $this->trans('auth.login_title'),
            'returnTo' => $returnTo,
            'identifier' => $identifier,
            'retryAfter' => 0,
            'captchaRequired' => false,
        ], 'layouts/auth');

        return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function logout(Psr7Request $request): Psr7Response
    {
        $this->authenticationFlowService->logout();

        $redirectUrl = route('forum.index');
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    private function trans(string $key, array $replace = []): string
    {
        return $this->translator->trans($key, $replace);
    }
}
