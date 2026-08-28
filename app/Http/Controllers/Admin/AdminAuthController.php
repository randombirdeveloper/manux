<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\TemplateEngine;

class AdminAuthController
{
    private EntityStoreInterface $em;
    private TemplateEngine $view;
    private PrincipalAuthorizationInterface $authorization;

    public function __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?PrincipalAuthorizationInterface $authorization = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->view = $view ?? new TemplateEngine();
        $this->authorization = $authorization ?? app(PrincipalAuthorizationInterface::class);
    }

    public function showLogin(Psr7Request $request): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);
        $isAuthenticated = $this->authorization->allows($userId, 'system.admin_access');

        if ($isAuthenticated) {
            $html = $this->view->render('admin/login/already_logged_in', [
                'pageTitle' => __('admin.login.already_logged_in_title'),
                'redirectUrl' => route('admin.dashboard'),
                'userName' => $_SESSION['user_name'] ?? __('admin.common.admin_user'),
            ], null);

            return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $html = $this->view->render('admin/login/index', [
            'pageTitle' => __('admin.login.title'),
            'error' => null,
        ], null);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function login(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $usernameOrEmail = trim((string)($body['username'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($usernameOrEmail === '' || $password === '') {
            $html = $this->view->render('admin/login/index', [
                'pageTitle' => __('admin.login.title'),
                'error' => __('admin.login.validation_required'),
            ], null);
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $user = $this->em->findOneBy(User::class, ['email' => $usernameOrEmail])
            ?? $this->em->findOneBy(User::class, ['username' => $usernameOrEmail]);

        if ($user instanceof User && password_verify($password, (string)$user->password_hash)) {
            $hasAdminAccess = $this->authorization->allows((int)$user->id, 'system.admin_access');

            if ($hasAdminAccess) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user->id;
                $_SESSION['user_name'] = $user->username;
                $_SESSION['role_id'] = $user->role_id;
                $_SESSION['demo_user'] = (bool)($user->demo_user ?? false);

                return new Psr7Response(302, ['Location' => route('admin.dashboard')]);
            }
        }

        $html = $this->view->render('admin/login/index', [
            'pageTitle' => __('admin.login.title'),
            'error' => __('messages.invalid_credentials'),
        ], null);

        return new Psr7Response(401, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function logout(Psr7Request $request): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['role_id'], $_SESSION['demo_user']);
        session_regenerate_id(true);
        return new Psr7Response(302, ['Location' => route('admin.login')]);
    }
}
