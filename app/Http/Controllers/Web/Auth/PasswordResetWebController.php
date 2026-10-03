<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Auth;

use App\Application\Auth\PasswordPolicyService;
use App\Application\Auth\RememberLoginService;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Auth\PasswordResetManager;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;
use App\Notifications\MailerInterface;
use App\View\TemplateEngine;

class PasswordResetWebController
{
    public function __construct(
        private readonly Translator $translator,
        private readonly TemplateEngine $view,
        private readonly SessionAuthenticatorInterface $session,
        private readonly PasswordPolicyService $passwordPolicyService,
        private readonly RememberLoginService $rememberLoginService,
        private readonly ?PasswordResetManager $passwordResetManager = null,
        private readonly ?MailerInterface $mailer = null,
        private readonly ?TemplatedMailSenderInterface $templatedMailSender = null
    ) {
    }

    public function showForgotPassword(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('auth/forgot-password', [
            'title' => $this->trans('auth.password_reset_title'),
            'error' => null,
            'success' => null,
        ], 'layouts/auth');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function forgotPassword(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $email = trim(mb_strtolower((string)($body['email'] ?? ''), 'UTF-8'));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $html = $this->view->render('auth/forgot-password', [
                'error' => $this->trans('validation.required', ['field' => $this->trans('auth.email')]),
                'title' => $this->trans('auth.password_reset_title'),
                'success' => null,
            ], 'layouts/auth');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $token = $this->passwordResetManager?->createResetToken($email);

        if ($token !== null) {
            $resetUrl = route('password.reset') . '?token=' . rawurlencode($token);
            $sender = $this->templatedMailSender ?? (function_exists('app') && app()->has(TemplatedMailSenderInterface::class) ? app(TemplatedMailSenderInterface::class) : null);

            if ($sender !== null) {
                $sender->send('password_reset', $email, [
                    'username' => $email,
                    'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
                    'reset_url' => $resetUrl,
                    'action_url' => $resetUrl,
                ], function_exists('current_locale') ? current_locale() : 'tr');
            } elseif ($this->mailer !== null) {
                $this->mailer->send(
                    $email,
                    $this->trans('messages.password_reset_subject'),
                    $this->trans('messages.password_reset_body', ['url' => $resetUrl])
                );
            }
        }

        $html = $this->view->render('auth/forgot-password', [
            'success' => $this->trans('auth.password_reset_sent'),
            'title' => $this->trans('auth.password_reset_title'),
            'error' => null,
        ], 'layouts/auth');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function showResetPassword(Psr7Request $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $token = (string)($params['token'] ?? '');

        $html = $this->view->render('auth/reset-password', [
            'token' => $token,
            'title' => $this->trans('auth.password_reset_title'),
            'error' => null,
        ], 'layouts/auth');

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
                'error' => $this->trans('validation.required', ['field' => $this->trans('auth.password')]),
                'title' => $this->trans('auth.password_reset_title'),
            ], 'layouts/auth');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $passwordErrors = $this->passwordPolicyService->validate($password, $passwordConfirmation);
        if (!empty($passwordErrors)) {
            $html = $this->view->render('auth/reset-password', [
                'token' => $token,
                'error' => reset($passwordErrors),
                'title' => $this->trans('auth.password_reset_title'),
            ], 'layouts/auth');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $success = (bool)$this->passwordResetManager?->resetPassword($token, $password);

        if (!$success) {
            $html = $this->view->render('auth/reset-password', [
                'token' => $token,
                'error' => $this->trans('messages.invalid_reset_token'),
                'title' => $this->trans('auth.password_reset_title'),
            ], 'layouts/auth');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $this->rememberLoginService->clearCookie();
        $this->session->clear();

        $redirectUrl = route('login') . '?reset=1';
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    private function trans(string $key, array $replace = []): string
    {
        return $this->translator->trans($key, $replace);
    }
}
