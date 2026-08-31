<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AuthWebController
{
    private EntityStoreInterface $em;
    private Translator $translator;
    private TemplateEngine $view;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Translator $translator = null,
        ?TemplateEngine $view = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->view = $view ?? app(TemplateEngine::class);
    }

    public function showLogin(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('auth/login', [
            'title' => $this->translator->trans('messages.login'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function login(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        $users = $this->em->findBy(User::class, ['email' => $email]);
        $user = $users[0] ?? null;

        if ($user instanceof User && password_verify($password, (string)$user->password_hash)) {
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            $_SESSION['user_id'] = $user->id;
            $_SESSION['username'] = $user->username;
            $_SESSION['role'] = $user->role ?? 'member';

            $redirectUrl = function_exists('route') ? route('forum.index') : '/';
            return new Psr7Response(302, ['Location' => $redirectUrl], '');
        }

        $html = $this->view->render('auth/login', [
            'error' => $this->translator->trans('messages.invalid_credentials'),
            'title' => $this->translator->trans('messages.login'),
        ], 'layouts/main');

        return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function showRegister(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('auth/register', [
            'title' => $this->translator->trans('messages.register'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function register(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if (empty($username) || empty($email) || empty($password)) {
            $html = $this->view->render('auth/register', [
                'error' => $this->translator->trans('errors.validation_failed'),
                'title' => $this->translator->trans('messages.register'),
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $existing = $this->em->findBy(User::class, ['email' => $email]);
        if (!empty($existing)) {
            $html = $this->view->render('auth/register', [
                'error' => $this->translator->trans('messages.email_taken'),
                'title' => $this->translator->trans('messages.register'),
            ], 'layouts/main');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $settingsManager = class_exists(\App\Settings\SettingsSchemaManager::class) ? app(\App\Settings\SettingsSchemaManager::class) : null;
        $defaultRole = $settingsManager ? (int)$settingsManager->getSetting('default_member_role_id', \App\Domain\Entities\Role::ROLE_MEMBER) : \App\Domain\Entities\Role::ROLE_MEMBER;

        $user = new User();
        $user->username = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
        $user->email = $email;
        $user->password_hash = password_hash($password, PASSWORD_BCRYPT);
        $user->role_id = $defaultRole;
        $user->created_at = date('Y-m-d H:i:s');
        $user->updated_at = date('Y-m-d H:i:s');

        $this->em->save($user);
        $userId = $user->id;

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $user->username;
        $_SESSION['role'] = 'member';

        $redirectUrl = function_exists('route') ? route('forum.index') : '/';
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function logout(Psr7Request $request): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role']);

        $redirectUrl = function_exists('route') ? route('forum.index') : '/';
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }
}
