<?php

declare(strict_types=1);

namespace App\Http\Controllers\Moderation;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\ModerationResponder;
use App\I18n\Translator;

abstract class AbstractModerationController
{
    public function __construct(
        protected readonly ModerationResponder $responder,
        protected readonly Translator $translator
    ) {
    }

    protected function getAuthenticatedUserId(Psr7Request $request): int
    {
        $userId = $request->getAttribute('moderation_user_id');
        if (is_int($userId) && $userId > 0) {
            return $userId;
        }

        $userId = $request->getAttribute('auth_user_id');
        if (is_int($userId) && $userId > 0) {
            return $userId;
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        return (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0);
    }

    protected function redirect(string $to, array|int $paramsOrStatus = [], int $status = 302): Psr7Response
    {
        return $this->responder->redirect($to, $paramsOrStatus, $status);
    }

    protected function redirectRoute(string $name, array $params = [], int $status = 302): Psr7Response
    {
        return $this->responder->redirectRoute($name, $params, $status);
    }

    protected function render(string $view, array $data = [], int $status = 200, string $layout = 'layouts/moderation'): Psr7Response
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

    protected function getRouteParam(Psr7Request $request, string $name, mixed $default = null): mixed
    {
        $val = $request->getAttribute($name);
        if ($val !== null) {
            return $val;
        }

        $params = $request->getAttribute('route_params');
        if (is_array($params) && isset($params[$name])) {
            return $params[$name];
        }

        return $default;
    }
}
