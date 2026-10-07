<?php

declare(strict_types=1);

namespace App\Http\Responders;

use App\Http\Psr7Response;
use App\Http\View\FlashMessageBag;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

final class ModerationResponder
{
    public function __construct(
        private readonly ?TemplateEngine $renderer = null,
        private readonly ?Translator $translator = null,
        private readonly ?SettingsSchemaManager $settings = null
    ) {
    }

    public function html(string $template, array $data = [], int $status = 200, string $layout = 'layouts/moderation'): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $flash = FlashMessageBag::fromSessionArray($_SESSION ?? []);
        if (isset($_SESSION['_flash'])) {
            unset($_SESSION['_flash']);
        }
        unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['success'], $_SESSION['error']);

        $renderer = $this->renderer ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());
        $translator = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());

        $themeManager = $renderer->getThemeManager();
        $defaultSiteName = $translator->trans('admin.common.default_site_name');
        $siteName = (string)($this->settings?->getSetting('site_name', $defaultSiteName) ?? $defaultSiteName);
        $siteDesc = (string)($this->settings?->getSetting('site_description', '') ?? '');

        $viewData = array_merge([
            'flash' => $flash,
            'themeManager' => $themeManager,
            'siteName' => $siteName,
            'siteDesc' => $siteDesc,
        ], $data);

        $content = $renderer->render($template, $viewData, $layout);
        return new Psr7Response($status, ['Content-Type' => 'text/html; charset=UTF-8'], $content);
    }

    public function json(mixed $data, int $status = 200): Psr7Response
    {
        $payload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return new Psr7Response(
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8'],
            $payload !== false ? $payload : '{}'
        );
    }

    public function redirect(string $url, array|int $paramsOrStatus = [], int $status = 302): Psr7Response
    {
        $resolvedStatus = is_int($paramsOrStatus) ? $paramsOrStatus : $status;
        $finalUrl = $url;
        if (is_array($paramsOrStatus) && !empty($paramsOrStatus)) {
            $query = http_build_query($paramsOrStatus);
            $separator = str_contains($finalUrl, '?') ? '&' : '?';
            $finalUrl .= $separator . $query;
        }

        return new Psr7Response($resolvedStatus, ['Location' => $finalUrl], '');
    }

    public function redirectRoute(string $name, array $params = [], int $status = 302): Psr7Response
    {
        $url = function_exists('route') ? route($name, $params) : '/' . str_replace('.', '/', $name);
        return $this->redirect($url, [], $status);
    }

    public function flash(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $_SESSION['_flash'][$type][] = $message;
    }

    public function flashSuccess(string $message): void
    {
        $this->flash('success', $message);
    }

    public function flashError(string $message): void
    {
        $this->flash('error', $message);
    }
}
