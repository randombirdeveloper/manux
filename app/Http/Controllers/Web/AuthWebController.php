<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Application\Contracts\LoginSecurityInterface;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\LoginUserCommand;
use App\Cqrs\Commands\RegisterUserCommand;
use App\Domain\Entities\User;
use App\Exceptions\ValidationException;
use App\Http\Psr7Request;
use App\Auth\PasswordResetManager;
use App\Notifications\MailerInterface;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AuthWebController
{
    private readonly ?PasswordResetManager $passwordResetManager;

    public function __construct(
        private readonly Translator $translator,
        private readonly TemplateEngine $view,
        private readonly CommandBus $commandBus,
        private readonly SessionAuthenticatorInterface $session,
        private readonly ?LoginSecurityInterface $loginSecurity = null,
        ?PasswordResetManager $passwordResetManager = null,
        private readonly ?MailerInterface $mailer = null
    ) {
        $this->passwordResetManager = $passwordResetManager ?? (\App\Core\Container::getInstance()->has(PasswordResetManager::class) ? \App\Core\Container::getInstance()->get(PasswordResetManager::class) : null);
    }

    public function showLogin(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('auth/login', [
            'title' => $this->translator->trans('messages.login'),
            'hideGlobalStats' => true,
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function login(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $ipAddress = (string)($request->getServerParams()['REMOTE_ADDR'] ?? '0.0.0.0');
        $decision = $this->loginSecurity?->inspect($email, $ipAddress) ?? ['retry_after' => 0, 'captcha_required' => false];
        if ((int)$decision['retry_after'] > 0 || ((bool)$decision['captcha_required'] && empty($body['captcha_verified']))) {
            $html = $this->view->render('auth/login', [
                'error' => $this->translator->trans((bool)$decision['captcha_required'] ? 'plugins.security_enhancements.captcha_required' : 'plugins.security_enhancements.too_many_attempts'),
                'title' => $this->translator->trans('messages.login'),
                'hideGlobalStats' => true,
            ], 'layouts/main');
            return new Psr7Response(429, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Retry-After' => (string)max(1, (int)$decision['retry_after']),
                'X-Captcha-Required' => (bool)$decision['captcha_required'] ? '1' : '0',
            ], $html);
        }

        $user = $this->commandBus->dispatch(new LoginUserCommand($email, $password));
        $this->loginSecurity?->recordAttempt(
            $email,
            $ipAddress,
            $request->getHeaderLine('User-Agent'),
            $user instanceof User,
            $user instanceof User ? (int)$user->id : null,
            $request->getHeaderLine('CF-IPCountry'),
            $request->getHeaderLine('X-Geo-City')
        );
        if ($user instanceof User) {
            $redirectUrl = function_exists('route') ? route('forum.index') : '/';
            return new Psr7Response(302, ['Location' => $redirectUrl], '');
        }

        $html = $this->view->render('auth/login', [
            'error' => $this->translator->trans('messages.invalid_credentials'),
            'title' => $this->translator->trans('messages.login'),
            'hideGlobalStats' => true,
        ], 'layouts/main');

        return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function showRegister(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('auth/register', [
            'title' => $this->translator->trans('messages.register'),
            'hideGlobalStats' => true,
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function register(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }
        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json') || str_contains($request->getHeaderLine('Content-Type'), 'application/json');

        if ($username === '' && $email !== '') {
            $username = explode('@', $email)[0] . '_' . substr(bin2hex(random_bytes(2)), 0, 4);
        }

        if ($username === '' || $email === '' || $password === '') {
            if ($isJson) {
                return new Psr7Response(422, ['Content-Type' => 'application/json'], (string)json_encode(['error' => $this->translator->trans('errors.validation_failed')]));
            }
            $html = $this->view->render('auth/register', [
                'error' => $this->translator->trans('errors.validation_failed'),
                'title' => $this->translator->trans('messages.register'),
                'hideGlobalStats' => true,
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        try {
            $this->commandBus->dispatch(new RegisterUserCommand($username, $email, $password));
        } catch (ValidationException $e) {
            if ($isJson) {
                return new Psr7Response(422, ['Content-Type' => 'application/json'], (string)json_encode(['error' => $e->getMessage()]));
            }
            $html = $this->view->render('auth/register', [
                'error' => $this->translator->trans('errors.validation_failed'),
                'title' => $this->translator->trans('messages.register'),
                'hideGlobalStats' => true,
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        if ($isJson) {
            return new Psr7Response(201, ['Content-Type' => 'application/json'], (string)json_encode(['success' => true, 'message' => 'User registered successfully']));
        }

        $redirectUrl = function_exists('route') ? route('forum.index') : '/';
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function showForgotPassword(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('auth/forgot-password', [
            'title' => $this->translator->trans('auth.password_reset_title'),
            'hideGlobalStats' => true,
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function forgotPassword(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $email = trim((string)($body['email'] ?? ''));

        if ($email === '') {
            $html = $this->view->render('auth/forgot-password', [
                'error' => $this->translator->trans('validation.required', ['field' => __('validation.fields.email')]),
                'title' => $this->translator->trans('auth.password_reset_title'),
                'hideGlobalStats' => true,
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $token = $this->passwordResetManager?->createResetToken($email);

        if ($token !== null) {
            $mailer = $this->mailer;
            if ($mailer !== null) {
                $baseUrl = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
                if ($baseUrl === '') {
                    $baseUrl = function_exists('url') ? url('') : '';
                }
                $resetUrl = $baseUrl . '/reset-password?token=' . rawurlencode($token);
                $mailer->send(
                    $email,
                    $this->translator->trans('messages.password_reset_subject'),
                    $this->translator->trans('messages.password_reset_body', ['url' => $resetUrl])
                );
            }
        }

        $html = $this->view->render('auth/forgot-password', [
            'success' => $this->translator->trans('messages.password_reset_sent'),
            'title' => $this->translator->trans('auth.password_reset_title'),
            'hideGlobalStats' => true,
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function showResetPassword(Psr7Request $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $token = (string)($params['token'] ?? '');

        $html = $this->view->render('auth/reset-password', [
            'token' => $token,
            'title' => $this->translator->trans('auth.password_reset_title'),
            'hideGlobalStats' => true,
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function resetPassword(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $token = trim((string)($body['token'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $passwordConfirmation = (string)($body['password_confirmation'] ?? '');

        if ($token === '' || $password === '') {
            $html = $this->view->render('auth/reset-password', [
                'token' => $token,
                'error' => $this->translator->trans('validation.required', ['field' => __('validation.fields.token_password')]),
                'title' => $this->translator->trans('auth.password_reset_title'),
                'hideGlobalStats' => true,
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        if ($password !== $passwordConfirmation) {
            $html = $this->view->render('auth/reset-password', [
                'token' => $token,
                'error' => $this->translator->trans('validation.confirmed', ['field' => __('theme.auth.password')]),
                'title' => $this->translator->trans('auth.password_reset_title'),
                'hideGlobalStats' => true,
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $success = (bool)$this->passwordResetManager?->resetPassword($token, $password);

        if (!$success) {
            $html = $this->view->render('auth/reset-password', [
                'token' => $token,
                'error' => $this->translator->trans('messages.invalid_reset_token'),
                'title' => $this->translator->trans('auth.password_reset_title'),
                'hideGlobalStats' => true,
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $redirectUrl = function_exists('route') ? route('login') : '/login';
        return new Psr7Response(302, ['Location' => $redirectUrl . '?reset=1'], '');
    }

    public function logout(Psr7Request $request): Psr7Response
    {
        $this->session->clear();

        $redirectUrl = function_exists('route') ? route('forum.index') : '/';
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }
}
