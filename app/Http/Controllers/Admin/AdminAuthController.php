<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Auth\AdminAuthService;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminAuthController extends AbstractAdminController
{
    public function __construct(
        private readonly AdminAuthService $authService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function showLogin(Psr7Request $request): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);
        $isAuthenticated = $this->authService->isAuthorized($userId);

        if ($isAuthenticated) {
            return $this->responder->html('admin/login/already_logged_in', [
                'pageTitle' => $this->trans('admin.login.already_logged_in_title'),
                'redirectUrl' => route('admin.dashboard'),
                'userName' => $_SESSION['user_name'] ?? $this->trans('admin.common.admin_user'),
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

        if ($usernameOrEmail === '' || $password === '') {
            return $this->responder->html('admin/login/index', [
                'pageTitle' => $this->trans('admin.login.title'),
                'error' => $this->trans('admin.login.validation_required'),
            ], 400, '');
        }

        $user = $this->authService->authenticate($usernameOrEmail, $password);

        if ($user instanceof User) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            session_regenerate_id(true);
            $sid = session_id() ?: '';
            setcookie('session', $sid, 0, '/');
            $_SESSION['user_id'] = $user->id;
            $_SESSION['user_name'] = $user->username;
            $_SESSION['role_id'] = $user->role_id;
            $_SESSION['demo_user'] = $user->demo_user;

            $resp = $this->redirect(route('admin.dashboard'));
            return $resp->withAddedHeader('Set-Cookie', 'session=' . $sid . '; Path=/; HttpOnly');
        }

        return $this->responder->html('admin/login/index', [
            'pageTitle' => $this->trans('admin.login.title'),
            'error' => $this->trans('messages.invalid_credentials'),
        ], 401, '');
    }

    public function logout(Psr7Request $request): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['role_id'], $_SESSION['demo_user']);
        session_regenerate_id(true);
        return $this->redirect(route('admin.login'));
    }
}
