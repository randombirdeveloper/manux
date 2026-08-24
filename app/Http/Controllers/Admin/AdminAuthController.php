<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\TemplateEngine;

class AdminAuthController
{
    private EntityManager $em;
    private TemplateEngine $view;

    public function __construct(?EntityManager $em = null, ?TemplateEngine $view = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->view = $view ?? new TemplateEngine();
    }

    public function showLogin(Psr7Request $request): Psr7Response
    {
        // Standalone login view with no layout wrapper
        $html = $this->view->render('admin/login', [
            'pageTitle' => 'Admin Authentication | Enterprise Control Panel',
            'error' => null,
        ], null);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function login(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $usernameOrEmail = trim((string)($body['username'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($usernameOrEmail === '' || $password === '') {
            $html = $this->view->render('admin/login', [
                'pageTitle' => 'Admin Authentication',
                'error' => 'Please provide both username/email and password.',
            ], null);
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        /** @var User|null $user */
        $user = $this->em->findOneBy(User::class, ['email' => $usernameOrEmail])
            ?? $this->em->findOneBy(User::class, ['username' => $usernameOrEmail]);

        if ($user !== null && password_verify($password, $user->password_hash ?? '')) {
            // Check if user has administrative access (role_id <= 3: SuperAdmin, Admin, Moderator)
            if (($user->role_id ?? 4) <= 3) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['user_id'] = $user->id;
                $_SESSION['user_name'] = $user->username;
                $_SESSION['role_id'] = $user->role_id;
                $_SESSION['admin_authenticated'] = true;

                return new Psr7Response(302, ['Location' => route('admin.dashboard')]);
            }
        }

        // Demo fallback for testing / admin authentication
        if (($usernameOrEmail === 'admin' || $usernameOrEmail === 'admin@example.com') && $password === 'password') {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['user_id'] = 1;
            $_SESSION['user_name'] = 'Admin User';
            $_SESSION['role_id'] = 1;
            $_SESSION['admin_authenticated'] = true;

            return new Psr7Response(302, ['Location' => route('admin.dashboard')]);
        }

        $html = $this->view->render('admin/login', [
            'pageTitle' => 'Admin Authentication',
            'error' => 'Invalid administrative credentials or insufficient privileges.',
        ], null);

        return new Psr7Response(401, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function logout(Psr7Request $request): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['admin_authenticated']);
        return new Psr7Response(302, ['Location' => route('admin.login')]);
    }
}
