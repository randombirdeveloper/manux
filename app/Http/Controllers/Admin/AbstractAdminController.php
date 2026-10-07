<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

abstract class AbstractAdminController
{
    public function __construct(
        protected readonly AdminResponder $responder,
        protected readonly Translator $translator
    ) {
    }

    protected function redirect(string $to, array|int $paramsOrStatus = [], int $status = 302): Psr7Response
    {
        return $this->responder->redirect($to, $paramsOrStatus, $status);
    }

    protected function redirectRoute(string $name, array $params = [], int $status = 302): Psr7Response
    {
        return $this->responder->redirectRoute($name, $params, $status);
    }

    protected function render(string $view, array $data = [], int $status = 200, string $layout = 'layouts/admin'): Psr7Response
    {
        return $this->responder->html($view, $data, $status, $layout);
    }

    protected function json(mixed $data, int $status = 200): Psr7Response
    {
        return $this->responder->json($data, $status);
    }

    protected function flash(string $type, string $message): void
    {
        $this->responder->flash($type, $message);
    }

    protected function flashSuccess(string $message): void
    {
        $this->responder->flashSuccess($message);
    }

    protected function flashError(string $message): void
    {
        $this->responder->flashError($message);
    }

    protected function trans(string $key, array $params = []): string
    {
        return $this->translator->trans($key, $params);
    }

    protected function getRequestBody(Psr7Request $request): array
    {
        $body = $request->getParsedBody();
        if (is_array($body)) {
            return $body;
        }

        $raw = (string)$request->getBody();
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function sanitizePerPage(mixed $perPage, int $default = 10, array $allowed = [5, 10, 20, 30, 40, 50]): int
    {
        $val = (int)$perPage;
        return in_array($val, $allowed, true) ? $val : $default;
    }

    protected function getAuthenticatedUserId(Psr7Request $request, int $fallback = 0): int
    {
        $id = $request->getAttribute('user_id') ?? $request->getAttribute('auth_user_id');
        if (is_numeric($id) && (int)$id > 0) {
            return (int)$id;
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $sessId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? null;
        return is_numeric($sessId) && (int)$sessId > 0 ? (int)$sessId : $fallback;
    }

    protected function getAuthenticatedRoleId(Psr7Request $request, int $fallback = 0): int
    {
        $roleId = $request->getAttribute('role_id');
        if (is_numeric($roleId) && (int)$roleId > 0) {
            return (int)$roleId;
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $sessRoleId = $_SESSION['role_id'] ?? $_SESSION['user']['role_id'] ?? null;
        return is_numeric($sessRoleId) && (int)$sessRoleId > 0 ? (int)$sessRoleId : $fallback;
    }

    protected function errorJson(string $messageKey, int $status = 400, array $params = []): Psr7Response
    {
        return $this->responder->errorJson($messageKey, $status, $params);
    }
}
