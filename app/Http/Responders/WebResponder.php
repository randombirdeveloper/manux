<?php

declare(strict_types=1);

namespace App\Http\Responders;

use App\Domain\Enums\HttpHeader;
use App\Domain\Enums\ViewKind;
use App\Http\Psr7Response;
use App\Http\View\FlashMessageBag;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

final class WebResponder
{
    public function __construct(
        private readonly ?TemplateEngine $renderer = null,
        private readonly ?Translator $translator = null,
        private readonly ?SettingsSchemaManager $settings = null
    ) {
    }

    public function html(string $template, array $data = [], int $status = 200, string $layout = 'layouts/main'): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $flash = FlashMessageBag::fromSessionArray($_SESSION ?? []);
        if (isset($_SESSION['_flash'])) {
            unset($_SESSION['_flash']);
        }
        unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['success'], $_SESSION['error']);

        $renderer = $this->renderer ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());
        $translator = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());

        $defaultSiteName = $translator->trans('seo.og.site_name');
        $siteName = (string)($this->settings?->getSetting('site_name', $defaultSiteName) ?? $defaultSiteName);
        $siteDesc = (string)($this->settings?->getSetting('site_description', '') ?? '');

        $viewData = array_merge([
            'flash' => $flash,
            'siteName' => $siteName,
            'siteDesc' => $siteDesc,
        ], $data);

        $content = $renderer->render($template, $viewData, $layout);
        return new Psr7Response($status, [HttpHeader::ContentType->value => 'text/html; charset=UTF-8', HttpHeader::ViewKind->value => ViewKind::Page->value], $content);
    }

    public function fragment(string $template, array $data = [], int $status = 200): Psr7Response
    {
        $renderer = $this->renderer ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());
        $content = $renderer->render($template, $data, null);
        return new Psr7Response($status, [HttpHeader::ContentType->value => 'text/html; charset=UTF-8', HttpHeader::ViewKind->value => ViewKind::Fragment->value], $content);
    }

    public function json(mixed $data, int $status = 200): Psr7Response
    {
        $payload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return new Psr7Response($status, ['Content-Type' => 'application/json; charset=UTF-8'], is_string($payload) ? $payload : '{}');
    }

    public function redirect(string $urlOrRoute, array|int $paramsOrStatus = [], int $status = 302): Psr7Response
    {
        $params = [];
        if (is_int($paramsOrStatus)) {
            $status = $paramsOrStatus;
        } elseif (is_array($paramsOrStatus)) {
            $params = $paramsOrStatus;
        }

        if (function_exists('route') && \App\Core\Routing\RouteCatalog::getDefaultInstance()->has($urlOrRoute)) {
            $urlOrRoute = route($urlOrRoute, $params);
        }

        return new Psr7Response($status, ['Location' => $urlOrRoute]);
    }

    public function redirectRoute(string $name, array $params = [], int $status = 302): Psr7Response
    {
        $url = function_exists('route') ? route($name, $params) : $name;
        return new Psr7Response($status, ['Location' => $url]);
    }

    public function flash(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash_' . $type] = $message;
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            $_SESSION['_flash'] = [];
        }
        $_SESSION['_flash'][$type] = $message;
    }

    public function flashSuccess(string $message): void
    {
        $this->flash('success', $message);
    }

    public function flashError(string $message): void
    {
        $this->flash('error', $message);
    }

    public function errorJson(string $messageKey, int $status = 400, array $params = []): Psr7Response
    {
        $translator = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
        $translatedMessage = $translator->trans($messageKey, $params);
        return $this->json([
            'type' => 'about:blank',
            'title' => $translatedMessage,
            'status' => $status,
            'detail' => $translatedMessage,
        ], $status);
    }

    public function successJson(string $messageKey, array $extra = [], array $params = []): Psr7Response
    {
        $translator = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
        $translatedMessage = $translator->trans($messageKey, $params);
        return $this->json(array_merge([
            'success' => true,
            'message' => $translatedMessage,
        ], $extra));
    }
}
