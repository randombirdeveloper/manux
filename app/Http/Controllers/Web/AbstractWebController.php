<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\WebResponder;
use App\I18n\Translator;

abstract class AbstractWebController
{
    public function __construct(
        protected readonly WebResponder $responder,
        protected readonly Translator $translator
    ) {
    }

    protected function render(string $view, array $data = [], int $status = 200, string $layout = 'layouts/main'): Psr7Response
    {
        return $this->responder->html($view, $data, $status, $layout);
    }

    protected function renderFragment(string $view, array $data = [], int $status = 200): Psr7Response
    {
        return $this->responder->fragment($view, $data, $status);
    }

    protected function json(mixed $data, int $status = 200): Psr7Response
    {
        return $this->responder->json($data, $status);
    }

    protected function redirect(string $to, array|int $paramsOrStatus = [], int $status = 302): Psr7Response
    {
        return $this->responder->redirect($to, $paramsOrStatus, $status);
    }

    protected function redirectRoute(string $name, array $params = [], int $status = 302): Psr7Response
    {
        return $this->responder->redirectRoute($name, $params, $status);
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

    protected function sanitizePerPage(mixed $perPage, int $default = 20, array $allowed = [10, 20, 30, 50]): int
    {
        $val = (int)$perPage;
        return in_array($val, $allowed, true) ? $val : $default;
    }

    protected function getAuthenticatedUserId(Psr7Request $request, int $fallback = 0): int
    {
        $id = $request->getAttribute('user_id') ?? (function_exists('current_user_id') ? current_user_id() : null);
        return is_numeric($id) && (int)$id > 0 ? (int)$id : $fallback;
    }

    protected function errorJson(string $messageKey, int $status = 400, array $params = []): Psr7Response
    {
        return $this->responder->errorJson($messageKey, $status, $params);
    }

    protected function successJson(string $messageKey, array $extra = [], array $params = []): Psr7Response
    {
        return $this->responder->successJson($messageKey, $extra, $params);
    }
}
