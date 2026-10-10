<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Core\Config;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Services\ThemeResolutionService;
use App\Settings\SettingsSchemaManager;
use App\View\Presenters\ErrorPagePresenter;
use App\View\TemplateEngine;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

final class ExceptionHandler
{
    private readonly Translator $translator;
    private readonly TemplateEngine $templates;
    private readonly LoggerInterface $logger;
    private readonly ?MaintenanceManagerInterface $maintenanceManager;
    private readonly ?ThemeResolutionService $themeResolution;
    private readonly ?SettingsSchemaManager $settings;

    public function __construct(
        ?Translator $translator = null,
        ?TemplateEngine $templates = null,
        ?LoggerInterface $logger = null,
        ?MaintenanceManagerInterface $maintenanceManager = null,
        ?ThemeResolutionService $themeResolution = null,
        ?SettingsSchemaManager $settings = null
    ) {
        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
        $this->templates = $templates ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());
        $this->logger = $logger ?? (function_exists('app') && app()->has(LoggerInterface::class) ? app(LoggerInterface::class) : new NullLogger());
        $this->maintenanceManager = $maintenanceManager ?? (function_exists('app') && app()->has(MaintenanceManagerInterface::class) ? app(MaintenanceManagerInterface::class) : null);
        $this->themeResolution = $themeResolution ?? (function_exists('app') && app()->has(ThemeResolutionService::class) ? app(ThemeResolutionService::class) : null);
        $this->settings = $settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : null);
    }

    public function handle(Throwable $exception, ?ServerRequestInterface $request = null): Psr7Response
    {
        $targetObLevel = (defined('PHPUNIT_COMPOSER_INSTALL') || defined('__PHPUNIT_PHAR__')) ? 1 : 0;
        while (ob_get_level() > $targetObLevel) {
            @ob_end_clean();
        }

        $statusCode = $this->statusCode($exception);
        $headers = $exception instanceof HttpException ? $exception->getHeaders() : [];
        $isDebug = (bool)Config::get('app.debug', false);

        $this->logger->error($this->translator->trans('errors.unhandled_exception'), [
            'exception_class' => $exception::class,
            'status_code' => $statusCode,
            'request_path' => $request?->getUri()->getPath() ?? '',
        ]);

        if ($this->shouldReturnJson($request)) {
            return $this->renderJsonResponse($exception, $statusCode, $headers, $isDebug);
        }

        return $this->renderHtmlResponse($exception, $statusCode, $headers, $isDebug, $request);
    }

    private function statusCode(Throwable $exception): int
    {
        if ($exception instanceof HttpException) {
            return $exception->getStatusCode();
        }

        $code = (int)$exception->getCode();
        return $code >= 400 && $code <= 599 ? $code : 500;
    }

    private function shouldReturnJson(?ServerRequestInterface $request): bool
    {
        if ($request === null) {
            return PHP_SAPI === 'cli' || str_starts_with((string)($_SERVER['REQUEST_URI'] ?? ''), '/api/');
        }

        if (str_starts_with($request->getUri()->getPath(), '/api/')) {
            return true;
        }

        $accept = $request->getHeaderLine('Accept');
        return str_contains($accept, 'application/json') || str_contains($accept, 'application/problem+json');
    }

    private function renderJsonResponse(Throwable $exception, int $statusCode, array $extraHeaders, bool $isDebug): Psr7Response
    {
        $detail = $this->publicMessage($exception, $statusCode, $isDebug);
        $problemDetails = [
            'success' => false,
            'message' => $detail,
            'error' => $detail,
            'type' => 'https://tools.ietf.org/html/rfc9457',
            'title' => $this->getLocalizedTitle($statusCode),
            'status' => $statusCode,
            'detail' => $detail,
            'timestamp' => date(DATE_ATOM),
        ];

        if ($exception instanceof ValidationException) {
            $problemDetails['invalid_params'] = $exception->getErrors();
            $problemDetails['errors'] = $exception->getErrors();
        }

        if ($isDebug) {
            $problemDetails['exception'] = $exception::class;
            $problemDetails['file'] = $exception->getFile();
            $problemDetails['line'] = $exception->getLine();
            $problemDetails['trace'] = explode(PHP_EOL, $exception->getTraceAsString());
        }

        return new Psr7Response(
            $statusCode,
            array_merge(['Content-Type' => 'application/problem+json'], $extraHeaders),
            (string)json_encode($problemDetails, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    private function renderHtmlResponse(
        Throwable $exception,
        int $statusCode,
        array $extraHeaders,
        bool $isDebug,
        ?ServerRequestInterface $request
    ): Psr7Response {
        $locale = $this->resolveLocale();
        $this->translator->setLocale($locale);

        $requestPath = $request?->getUri()->getPath() ?? (string)($_SERVER['REQUEST_URI'] ?? '');
        $adminPath = '/' . (function_exists('admin_prefix') ? admin_prefix() : 'admin');
        $isAdmin = str_starts_with($requestPath, $adminPath);

        if ($statusCode === 404 && $isAdmin) {
            $html = $this->templates->render('admin/errors/404', [
                'pageTitle' => $this->getLocalizedTitle(404),
            ], null);
            return new Psr7Response(404, array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $extraHeaders), $html);
        }

        $requestUri = $request?->getUri()->getPath() ?? (string)($_SERVER['REQUEST_URI'] ?? '/');
        $title = $this->getLocalizedTitle($statusCode);
        $message = $this->publicMessage($exception, $statusCode, $isDebug);
        $timestamp = date('Y-m-d H:i:s T');
        $correlationId = 'ERR-' . strtoupper(substr(hash('sha256', $exception::class . $exception->getFile() . $exception->getLine() . hrtime(true)), 0, 12));

        $settingsManager = $this->settings;
        if ($settingsManager === null) {
            try {
                $settingsManager = function_exists('app') && app()->has(SettingsSchemaManager::class)
                    ? app(SettingsSchemaManager::class)
                    : new SettingsSchemaManager();
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $settingsManager = null;
            }
        }

        $siteName = (string)($settingsManager?->getSetting('site_name', $this->translator->trans('admin.common.default_site_name')) ?? $this->translator->trans('admin.common.default_site_name'));
        $homeUrl = function_exists('route') ? route('forum.index') : '/';
        $rawPayload = implode(PHP_EOL, [
            $this->translator->trans('admin.error_page.status_code') . ': ' . $statusCode,
            $title,
            $message,
            $timestamp,
            $requestUri,
            $correlationId,
        ]);
        $debugDetails = $isDebug ? [
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'raw' => $exception::class . PHP_EOL . $exception->getFile() . ':' . $exception->getLine() . PHP_EOL . $exception->getTraceAsString(),
        ] : null;

        $template = match ($statusCode) {
            403 => 'errors/403',
            404 => 'errors/404',
            default => 'errors/500',
        };

        $default404Title = (string)$this->translator->trans('messages.not_found_404');
        $default404Message = (string)$this->translator->trans('errors.not_found_404_subtitle');

        $customTitle = null;
        $customContent = null;
        if ($statusCode === 404 && $settingsManager !== null) {
            try {
                $rawCustomTitle = (string)$settingsManager->getSetting('custom_404_title', '');
                $rawCustomContent = (string)$settingsManager->getSetting('custom_404_content', '');
                if ($rawCustomTitle !== '' && $rawCustomTitle !== 'admin.login.not_found_title') {
                    $customTitle = $rawCustomTitle;
                }
                if ($rawCustomContent !== '' && $rawCustomContent !== 'admin.login.not_found_desc' && $rawCustomContent !== 'admin.login.not_found_title') {
                    $customContent = $rawCustomContent;
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $resolvedTitle = $customTitle !== null && $customTitle !== '' ? $customTitle : ($statusCode === 404 ? $default404Title : $title);
        $resolvedMessage = $customContent !== null && $customContent !== '' ? $customContent : ($statusCode === 404 ? $default404Message : $message);

        $context = ErrorPagePresenter::buildContext([
            'statusCode' => $statusCode,
            'title' => $resolvedTitle,
            'pageTitle' => $resolvedTitle,
            'message' => $resolvedMessage,
            'pageContent' => $resolvedMessage,
            'timestamp' => $timestamp,
            'requestUri' => $requestUri,
            'correlationId' => $correlationId,
            'siteName' => $siteName,
            'homeUrl' => $homeUrl,
            'rawPayload' => $rawPayload,
            'debugDetails' => $debugDetails,
            'maintenanceManager' => $this->maintenanceManager,
            'themeResolution' => $this->themeResolution,
            'settings' => $this->settings,
        ], $request);

        $html = $this->templates->render($template, $context, null);

        return new Psr7Response(
            $statusCode,
            array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $extraHeaders),
            $html
        );
    }

    private function publicMessage(Throwable $exception, int $statusCode, bool $isDebug): string
    {
        return $isDebug || $statusCode < 500
            ? $exception->getMessage()
            : $this->translator->trans('messages.server_error');
    }

    private function resolveLocale(): string
    {
        $locale = strtolower((string)($_GET['lang'] ?? $_SESSION['locale'] ?? $_COOKIE['locale'] ?? Config::get('app.locale', 'en')));
        $supported = supported_locales();
        return in_array($locale, $supported, true) ? $locale : (string)Config::get('app.locale', 'en');
    }

    private function getLocalizedTitle(int $statusCode): string
    {
        return match ($statusCode) {
            401 => $this->translator->trans('errors.unauthorized'),
            403 => $this->translator->trans('errors.forbidden'),
            404 => $this->translator->trans('messages.not_found'),
            422 => $this->translator->trans('errors.validation_failed'),
            429 => $this->translator->trans('messages.too_many_requests'),
            default => $this->translator->trans('messages.server_error'),
        };
    }
}
