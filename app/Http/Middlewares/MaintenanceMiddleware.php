<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\PersonalAccessToken;
use App\Domain\Enums\SystemCapability;
use App\Domain\Enums\HttpHeader;
use App\Http\Htmx\HtmxRequestContext;
use App\Http\Psr7Response;
use App\Http\Responders\HtmxRedirectResponder;
use App\I18n\Translator;
use App\Infrastructure\Services\DefaultMaintenanceManager;
use App\Services\ThemeResolutionService;
use App\View\TemplateEngine;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class MaintenanceMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ?MaintenanceManagerInterface $maintenanceManager = null,
        private readonly ?PrincipalAuthorizationInterface $authorization = null,
        private readonly ?ThemeResolutionService $themeResolution = null,
        private readonly ?TemplateEngine $templateEngine = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $manager = $this->maintenanceManager ?? (function_exists('app') && app()->has(MaintenanceManagerInterface::class) ? app(MaintenanceManagerInterface::class) : new DefaultMaintenanceManager());

        if (!$manager->isMaintenanceActive()) {
            return $handler->handle($request);
        }

        $path = $this->resolvePath($request);
        if ($this->isExemptPath($path)) {
            return $handler->handle($request);
        }

        $serverParams = $request->getServerParams();
        $clientIp = (string)($serverParams['REMOTE_ADDR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
        $isIpExempt = ($clientIp !== '' && $manager->isIpAllowed($clientIp));
        $isAdminExempt = $this->isAdminAuthorized($request);
        $isExempt = ($isIpExempt || $isAdminExempt);

        if ($this->isAdminPath($path)) {
            return $handler->handle($request);
        }

        if ($isExempt) {
            $cookieParams = $request->getCookieParams();
            $bypassCookie = (string)($cookieParams['maintenance_bypass'] ?? '');
            $bypassSession = !empty($_SESSION['maintenance_bypass']);
            if ($bypassCookie === 'always' || $bypassCookie === 'session' || $bypassSession) {
                return $handler->handle($request);
            }
            if ($this->isJsonRequest($request, $path)) {
                return $handler->handle($request);
            }
        }

        if ($this->isJsonRequest($request, $path)) {
            return $this->createJsonResponse($manager);
        }

        if ($this->isHtmxRequest($request)) {
            return HtmxRedirectResponder::toUrl('/', [
                HttpHeader::RetryAfter->value => '300',
                HttpHeader::CacheControl->value => 'no-store, no-cache, must-revalidate',
            ]);
        }

        return $this->createHtmlResponse($manager, $request, $isExempt);
    }

    private function resolvePath(ServerRequestInterface $request): string
    {
        $path = $request->getUri()->getPath();
        if ($path === '' || $path === '/') {
            $rawUri = $request->getServerParams()['REQUEST_URI'] ?? '/';
            $pos = strpos($rawUri, '?');
            $path = $pos !== false ? substr($rawUri, 0, $pos) : $rawUri;
        }
        return '/' . trim($path, '/');
    }

    private function isAdminPath(string $path): bool
    {
        $adminDir = function_exists('admin_dir') ? admin_dir() : (function_exists('admin_prefix') ? admin_prefix() : 'admin');
        $adminBasePath = '/' . trim($adminDir, '/');

        $prefixes = [$adminBasePath];
        if (function_exists('__') && function_exists('supported_locales')) {
            $supportedLocales = supported_locales();
            foreach ($supportedLocales as $loc) {
                $transPrefix = __('routes.admin_prefix', [], $loc);
                if ($transPrefix !== '' && $transPrefix !== 'routes.admin_prefix' && !str_starts_with($transPrefix, 'routes.')) {
                    $prefixes[] = '/' . trim($transPrefix, '/');
                    $prefixes[] = '/' . trim($loc, '/') . '/' . trim($transPrefix, '/');
                }
                $prefixes[] = '/' . trim($loc, '/') . '/' . trim($adminDir, '/');
            }
        }
        $prefixes = array_values(array_unique($prefixes));

        foreach ($prefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }

    private function isExemptPath(string $path): bool
    {
        $exemptExact = array_values(array_filter([
            '/test/maintenance',
            endpoint_resolve('api.v1.maintenance.status'),
            endpoint_resolve('api.v1.post.maintenance.bypass'),
            endpoint_resolve('api.v1.put.user.theme.preferences'),
            endpoint_resolve('api.v1.put.user.preferences.feed_tab'),
            endpoint_resolve('api.health'),
            endpoint_resolve('api.v1.health'),
            '/health',
            '/favicon.ico',
        ]));

        if (in_array($path, $exemptExact, true)) {
            return true;
        }

        $exemptPrefixes = [
            '/assets/',
            '/build/',
            '/uploads/',
        ];

        $prefUrl = endpoint_resolve('api.v1.put.user.theme.preferences');
        if ($prefUrl !== null) {
            $exemptPrefixes[] = $prefUrl;
        }

        foreach ($exemptPrefixes as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function isAdminAuthorized(ServerRequestInterface $request): bool
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $userId = (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? 0);
        if ($userId <= 0) {
            $authHeader = $request->getHeaderLine('Authorization');
            if (!empty($authHeader) && str_starts_with($authHeader, 'Bearer ')) {
                $token = trim(substr($authHeader, 7));
                $pat = new PersonalAccessToken();
                $verified = $pat->verifyToken($token);
                if ($verified !== null) {
                    $userId = (int)$verified['user_id'];
                }
            }
        }

        if ($userId <= 0) {
            return false;
        }

        $auth = $this->authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : null);
        if ($auth === null) {
            return false;
        }

        return $auth->hasCapability($userId, SystemCapability::ROOT) || $auth->allows($userId, SystemCapability::ADMIN_ACCESS);
    }

    private function isJsonRequest(ServerRequestInterface $request, string $path): bool
    {
        if (str_starts_with($path, '/api/')) {
            return true;
        }

        $accept = $request->getHeaderLine('Accept');
        $contentType = $request->getHeaderLine('Content-Type');

        return str_contains($accept, 'application/json')
            || str_contains($contentType, 'application/json')
            || str_contains($accept, 'application/problem+json');
    }

    private function isHtmxRequest(ServerRequestInterface $request): bool
    {
        return HtmxRequestContext::fromRequest($request)->isHtmx;
    }

    private function createJsonResponse(MaintenanceManagerInterface $manager): Psr7Response
    {
        $translator = $this->translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
        $config = $manager->getMaintenanceConfig();

        $body = [
            'success' => false,
            'error' => $translator->trans('maintenance.api_error_503'),
            'maintenance' => [
                'status' => $config['status'] ?? 'active',
                'title' => $config['title'] ?? '',
                'message' => $config['message'] ?? '',
                'start_at' => $config['start_at'] ?? null,
                'estimated_end_at' => $config['estimated_end_at'] ?? null,
                'retry_after' => 300,
                'server_time' => $config['server_time'] ?? date(\DateTimeImmutable::ATOM),
            ],
        ];

        return new Psr7Response(503, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Retry-After' => '300',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ], (string)json_encode($body, JSON_UNESCAPED_UNICODE));
    }

    private function createHtmlResponse(MaintenanceManagerInterface $manager, ServerRequestInterface $request, bool $canBypass = false): Psr7Response
    {
        $config = $manager->getMaintenanceConfig();
        $themeResolution = $this->themeResolution ?? (function_exists('app') && app()->has(ThemeResolutionService::class) ? app(ThemeResolutionService::class) : new ThemeResolutionService());

        $userId = (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $theme = $themeResolution->resolveTheme($tenantId, $userId > 0 ? $userId : null);
        $mode = $themeResolution->resolveMode($tenantId, $userId > 0 ? $userId : null);
        $accent = $themeResolution->resolveAccent($tenantId, $userId > 0 ? $userId : null);

        $templateEngine = $this->templateEngine ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());

        $html = $templateEngine->render('maintenance/index', [
            'config' => $config,
            'theme' => $theme,
            'mode' => $mode,
            'accent' => $accent,
            'preview' => false,
            'can_bypass' => $canBypass,
        ], null);

        return new Psr7Response(503, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Retry-After' => '300',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ], $html);
    }
}
