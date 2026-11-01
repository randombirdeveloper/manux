<?php

declare(strict_types=1);

namespace App\Http\Responders;

use App\Http\Psr7Response;
use App\Http\View\FlashMessageBag;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

final class AdminResponder
{
    public function __construct(
        private readonly ?TemplateEngine $renderer = null,
        private readonly ?Translator $translator = null,
        private readonly ?SettingsSchemaManager $settings = null
    ) {
    }

    public function html(string $template, array $data = [], int $status = 200, string $layout = 'layouts/admin'): Psr7Response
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

        $themeManager = $renderer->getThemeManager();
        $defaultSiteName = $translator->trans('admin.common.default_site_name');
        $siteName = (string)($this->settings?->getSetting('site_name', $defaultSiteName) ?? $defaultSiteName);
        $siteDesc = (string)($this->settings?->getSetting('site_description', '') ?? '');
        $siteKeywords = (string)($this->settings?->getSetting('site_keywords', '') ?? '');
        $siteAuthor = (string)($this->settings?->getSetting('site_author', '') ?? '');
        $currentAdminLocale = (string)($data['currentAdminLocale'] ?? ($_GET['lang'] ?? $_SESSION['locale'] ?? $translator->getLocale() ?: 'tr'));
        $rawCurrentUsername = (string)($data['currentUsername'] ?? ($_SESSION['user']['username'] ?? $_SESSION['user']['user_name'] ?? $_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['admin_username'] ?? $translator->trans('admin.header.default_user_name')));
        $currentEmail = (string)($data['currentEmail'] ?? ($_SESSION['user']['email'] ?? ''));
        $currentUserId = (int)($data['currentUserId'] ?? ($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? 1));
        $logoSrc = (string)($data['logoSrc'] ?? ($this->settings?->getSetting('site_logo', '') ?? ''));
        $appName = (string)($data['appName'] ?? $siteName);

        $activeRoute = (string)($data['activeRoute'] ?? '');
        $sidebarHtml = \App\Navigation\SidebarBuilder::create($activeRoute)->render();
        $mybbHeaderHtml = \App\Navigation\MybbHeaderBuilder::create($activeRoute)->render();

        $viewData = array_merge([
            'flash' => $flash,
            'themeManager' => $themeManager,
            'siteName' => $siteName,
            'appName' => $appName,
            'siteDesc' => $siteDesc,
            'siteKeywords' => $siteKeywords,
            'siteAuthor' => $siteAuthor,
            'sidebarHtml' => $sidebarHtml,
            'mybbHeaderHtml' => $mybbHeaderHtml,
            'currentAdminLocale' => $currentAdminLocale,
            'currentLocale' => $currentAdminLocale,
            'currentUsername' => $rawCurrentUsername,
            'currentEmail' => $currentEmail,
            'currentUserId' => $currentUserId,
            'logoSrc' => $logoSrc,
        ], $data);

        $content = $renderer->render($template, $viewData, $layout);
        return new Psr7Response($status, ['Content-Type' => 'text/html; charset=UTF-8'], $content);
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

        if (function_exists('route') && !str_starts_with($urlOrRoute, '/') && !str_starts_with($urlOrRoute, 'http')) {
            $resolved = route($urlOrRoute, $params);
            if ($resolved !== '#') {
                $urlOrRoute = $resolved;
            }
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
        $translatedMessage = $this->translator->trans($messageKey, $params);
        return $this->json([
            'success' => false,
            'error' => $translatedMessage,
            'message' => $translatedMessage,
        ], $status);
    }

    public function successJson(string $messageKey, array $extra = [], array $params = []): Psr7Response
    {
        $translatedMessage = $this->translator->trans($messageKey, $params);
        return $this->json(array_merge([
            'success' => true,
            'message' => $translatedMessage,
        ], $extra));
    }
}
