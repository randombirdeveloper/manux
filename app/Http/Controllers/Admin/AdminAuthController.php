<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Auth\AdminAuthService;
use App\Auth\PasswordResetManager;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;
use App\Notifications\MailerInterface;

class AdminAuthController extends AbstractAdminController
{
    public function __construct(
        private readonly AdminAuthService $authService,
        private readonly PasswordResetManager $passwordResetManager,
        private readonly MailerInterface $mailer,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function showLogin(Psr7Request $request): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            $cookieParams = $request->getCookieParams();
            $sessName = session_name() ?: 'PHPSESSID';
            $sid = $cookieParams[$sessName] ?? $cookieParams['session'] ?? $_COOKIE[$sessName] ?? $_COOKIE['session'] ?? null;
            if ($sid !== null && $sid !== '' && is_string($sid)) {
                session_id($sid);
            }
            session_start();
        }

        $userId = (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? 0);
        $isAuthenticated = $userId > 0 && $this->authService->isAuthorized($userId);

        if ($isAuthenticated) {
            return $this->responder->html('admin/login/already_logged_in', [
                'pageTitle' => $this->trans('admin.login.already_logged_in_title'),
                'redirectUrl' => route('admin.dashboard'),
                'userName' => $_SESSION['user_name'] ?? $_SESSION['username'] ?? $this->trans('admin.common.admin_user'),
            ], 200, '');
        }

        return $this->responder->html('admin/login/index', [
            'pageTitle' => $this->trans('admin.login.title'),
            'error' => null,
        ], 200, '');
    }

    public function login(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $usernameOrEmail = trim((string)($body['username'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $isJson = $this->isJsonRequest($request);

        if ($usernameOrEmail === '' || $password === '') {
            $validationError = $this->trans('admin.login.validation_required');
            if ($isJson) {
                return $this->responder->json([
                    'success' => false,
                    'title' => $this->trans('admin.login.login_failed_title'),
                    'error' => $validationError,
                    'message' => $validationError,
                ], 400);
            }

            return $this->responder->html('admin/login/index', [
                'pageTitle' => $this->trans('admin.login.title'),
                'error' => $validationError,
            ], 400, '');
        }

        $user = $this->authService->authenticate($usernameOrEmail, $password);

        if ($user instanceof User) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            session_regenerate_id(true);
            $sid = session_id() ?: '';
            $sessName = session_name() ?: 'PHPSESSID';
            $isHttps = function_exists('is_https') ? is_https($request) : (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            setcookie($sessName, $sid, 0, '/', '', $isHttps, true);
            setcookie('session', $sid, 0, '/', '', $isHttps, true);
            $_SESSION['user_id'] = $user->id;
            $_SESSION['user_name'] = $user->username;
            $_SESSION['username'] = $user->username;
            $_SESSION['role_id'] = $user->role_id;
            $_SESSION['role'] = 'admin';
            $_SESSION['is_admin'] = 1;
            $_SESSION['demo_user'] = $user->demo_user;
            $_SESSION['avatar'] = (string)($user->avatar ?? '');

            $targetUrl = route('admin.dashboard');

            if ($isJson) {
                $resp = $this->responder->json([
                    'success' => true,
                    'title' => $this->trans('admin.login.login_success_title'),
                    'message' => $this->trans('admin.login.login_success'),
                    'redirect' => $targetUrl,
                ], 200);
                $resp = $resp->withAddedHeader('Set-Cookie', $sessName . '=' . $sid . '; Path=/; HttpOnly; SameSite=Lax');
                return $resp->withAddedHeader('Set-Cookie', 'session=' . $sid . '; Path=/; HttpOnly; SameSite=Lax');
            }

            $this->flashSuccess($this->trans('admin.login.login_success'));
            $resp = $this->redirect($targetUrl);
            $resp = $resp->withAddedHeader('Set-Cookie', $sessName . '=' . $sid . '; Path=/; HttpOnly; SameSite=Lax');
            return $resp->withAddedHeader('Set-Cookie', 'session=' . $sid . '; Path=/; HttpOnly; SameSite=Lax');
        }

        $invalidCredentialsError = $this->trans('messages.invalid_credentials');
        if ($isJson) {
            return $this->responder->json([
                'success' => false,
                'title' => $this->trans('admin.login.login_failed_title'),
                'error' => $invalidCredentialsError,
                'message' => $invalidCredentialsError,
            ], 401);
        }

        return $this->responder->html('admin/login/index', [
            'pageTitle' => $this->trans('admin.login.title'),
            'error' => $invalidCredentialsError,
        ], 401, '');
    }

    private function isJsonRequest(Psr7Request $request): bool
    {
        $header = $request->getHeaderLine('X-Requested-With');
        if (strtolower($header) === 'xmlhttprequest') {
            return true;
        }

        $accept = $request->getHeaderLine('Accept');
        if (str_contains($accept, 'application/json')) {
            return true;
        }

        $contentType = $request->getHeaderLine('Content-Type');
        return str_contains($contentType, 'application/json');
    }

    public function logout(Psr7Request $request): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            $cookieParams = $request->getCookieParams();
            $sessName = session_name() ?: 'PHPSESSID';
            $sid = $cookieParams[$sessName] ?? $cookieParams['session'] ?? $_COOKIE[$sessName] ?? $_COOKIE['session'] ?? null;
            if ($sid !== null && $sid !== '' && is_string($sid)) {
                session_id($sid);
            }
            session_start();
        }
        unset(
            $_SESSION['user_id'],
            $_SESSION['user_name'],
            $_SESSION['username'],
            $_SESSION['role_id'],
            $_SESSION['role'],
            $_SESSION['is_admin'],
            $_SESSION['demo_user'],
            $_SESSION['avatar']
        );
        session_regenerate_id(true);
        $loc = $this->translator->getLocale();
        return $this->redirect(route('admin.login.post', [], $loc));
    }

    public function showForgotPassword(Psr7Request $request): Psr7Response
    {
        return $this->responder->html('admin/login/forgot_password', [
            'pageTitle' => $this->trans('admin.login.forgot_password_title'),
            'error' => null,
            'success' => null,
        ], 200, '');
    }

    public function forgotPassword(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $email = trim(mb_strtolower((string)($body['email'] ?? ''), 'UTF-8'));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->responder->html('admin/login/forgot_password', [
                'pageTitle' => $this->trans('admin.login.forgot_password_title'),
                'error' => $this->trans('validation.required', ['field' => $this->trans('admin.login.email')]),
                'success' => null,
            ], 400, '');
        }

        $token = $this->passwordResetManager->createResetToken($email);

        if ($token !== null) {
            $resetUrl = route('password.reset') . '?token=' . rawurlencode($token);
            if ($this->mailer instanceof TemplatedMailSenderInterface) {
                $this->mailer->send('password_reset', $email, [
                    'username' => $email,
                    'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
                    'reset_url' => $resetUrl,
                    'action_url' => $resetUrl,
                ], function_exists('current_locale') ? current_locale() : 'tr');
            } else {
                $this->mailer->send(
                    $email,
                    $this->trans('messages.password_reset_subject'),
                    $this->trans('messages.password_reset_body', ['url' => $resetUrl])
                );
            }
        }

        return $this->responder->html('admin/login/forgot_password', [
            'pageTitle' => $this->trans('admin.login.forgot_password_title'),
            'error' => null,
            'success' => $this->trans('admin.login.forgot_password_sent'),
        ], 200, '');
    }
}
