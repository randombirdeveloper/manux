<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Enums\SystemCapability;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use App\Exceptions\UnauthorizedException;
use App\Http\Psr7Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class AdminAuthMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly PrincipalAuthorizationInterface $authorization)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        if ($path === '' || $path === '/') {
            $rawUri = $request->getServerParams()['REQUEST_URI'] ?? '/';
            $pos = strpos($rawUri, '?');
            $path = $pos !== false ? substr($rawUri, 0, $pos) : $rawUri;
        }
        $path = '/' . trim($path, '/');

        $routeName = (string)($request->getAttribute('route_name') ?? '');
        $isAdminRoute = ($routeName !== '' && (str_starts_with($routeName, \App\Domain\Enums\RouteScope::ADMIN->value . '.') || $routeName === \App\Domain\Enums\RouteScope::ADMIN->value));

        $adminDir = function_exists('admin_dir') ? admin_dir() : (function_exists('admin_prefix') ? admin_prefix() : \App\Domain\Enums\RouteScope::ADMIN->value);
        $adminBasePath = '/' . trim($adminDir, '/');

        $adminPrefixes = [$adminBasePath];
        if (function_exists('__')) {
            $supportedLocales = supported_locales();
            foreach ($supportedLocales as $loc) {
                $transPrefix = __('routes.admin_prefix', [], $loc);
                if ($transPrefix !== '' && $transPrefix !== 'routes.admin_prefix' && !str_starts_with($transPrefix, 'routes.')) {
                    $adminPrefixes[] = '/' . trim($transPrefix, '/');
                }
            }
        }
        $adminPrefixes = array_values(array_unique($adminPrefixes));

        $isAdminPath = false;
        foreach ($adminPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                $isAdminPath = true;
                break;
            }
        }

        if (!$isAdminRoute && !$isAdminPath) {
            return $handler->handle($request);
        }

        $loginRouteNames = [
            'admin.login',
            'admin.login.post',
            'admin.logout',
            'admin.password.request',
            'admin.password.email',
        ];
        $isLoginRoute = ($routeName !== '' && in_array($routeName, $loginRouteNames, true));

        if (!$isLoginRoute) {
            $knownLoginPaths = [];
            if (function_exists('route')) {
                $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
                foreach ($loginRouteNames as $name) {
                    $def = $catalog->get($name);
                    if ($def !== null) {
                        foreach ($catalog->getPathResolver()->resolveRegistrationPaths($def) as $rp) {
                            $knownLoginPaths[] = '/' . trim($rp, '/');
                        }
                    }
                }
            }

            $catalog = class_exists(\App\Core\Routing\RouteCatalog::class)
                ? \App\Core\Routing\RouteCatalog::getDefaultInstance()
                : null;
            $supportedLocales = supported_locales();
            $authKeywords = ['login', 'logout', 'forgot-password', 'sifremi-unuttum', 'passwort-vergessen'];
            if (function_exists('route_path')) {
                foreach ($supportedLocales as $loc) {
                    foreach (['login', 'logout', 'admin.login', 'admin.logout', 'admin.password.request'] as $rn) {
                        if ($catalog !== null && !$catalog->has($rn)) {
                            continue;
                        }
                        $rp = route_path($rn, [], $loc);
                        $authKeywords[] = trim($rp, '/');
                        $parts = explode('/', trim($rp, '/'));
                        $authKeywords[] = end($parts);
                    }
                }
            }
            $authKeywords = array_values(array_unique($authKeywords));

            foreach ($adminPrefixes as $prefix) {
                foreach ($authKeywords as $kw) {
                    $knownLoginPaths[] = $prefix . '/' . $kw;
                }
            }

            if (in_array($path, array_unique($knownLoginPaths), true)) {
                $isLoginRoute = true;
            }
        }

        if ($isLoginRoute) {
            return $handler->handle($request);
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $cookieParams = $request->getCookieParams();
            $sessName = session_name() ?: 'PHPSESSID';
            $sid = $cookieParams[$sessName] ?? $cookieParams['session'] ?? $_COOKIE[$sessName] ?? $_COOKIE['session'] ?? null;
            if (PHP_SAPI === 'cli' && is_string($sid) && preg_match('/^[a-zA-Z0-9,-]{22,128}$/', $sid) === 1) {
                session_id($sid);
            }
            session_start();
        }

        $userId = (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? 0);
        if ($userId <= 0) {
            $authHeader = $request->getHeaderLine('Authorization');
            if (!empty($authHeader) && str_starts_with($authHeader, 'Bearer ')) {
                $token = trim(substr($authHeader, 7));
                $pat = new \App\Auth\PersonalAccessToken();
                $verified = $pat->verifyToken($token);
                if ($verified !== null) {
                    $userId = (int)$verified['user_id'];
                    $request = $request
                        ->withAttribute('auth_token_id', (int)($verified['token_id'] ?? $verified['id'] ?? 1))
                        ->withAttribute('auth_token_scopes', (array)($verified['scopes'] ?? []));
                }
            }
        }
        $tenantDbId = (int)($request->getAttribute('tenant_database_id') ?? 1);
        $roleId = $this->authorization->roleId($userId, $tenantDbId);
        $isAuthenticated = $userId > 0 && $roleId !== null;

        if (!$isAuthenticated) {
            $accept = $request->getHeaderLine('Accept');
            $contentType = $request->getHeaderLine('Content-Type');
            $isJson = str_contains($accept, 'application/json')
                || str_contains($contentType, 'application/json')
                || str_starts_with($path, '/api/')
                || str_contains($path, '/search/live');

            if ($isJson) {
                $exception = new UnauthorizedException(__('errors.unauthorized'));
                $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                    ? app(ExceptionHandler::class)
                    : new ExceptionHandler();
                return $exceptionHandler->handle($exception, $request);
            }

            $adminPrefix = function_exists('admin_prefix') ? admin_prefix() : 'admin';
            $isYonetim = $adminPrefix === 'yonetim' || str_contains($path, 'yonetim') || str_contains($path, 'giris');
            $currentLocale = (string)($request->getAttribute('locale') ?? ($isYonetim ? 'tr' : (function_exists('current_locale') ? current_locale() : 'tr')));
            $fallbackPath = function_exists('route_path') ? route_path('admin.login.post', [], $currentLocale) : null;
            $fullLoginTargetUrl = function_exists('route') ? route('admin.login.post', [], $currentLocale) : ($fallbackPath ?? ('/' . $adminPrefix));

            $isHtmx = strtolower($request->getHeaderLine('HX-Request')) === 'true';
            if ($isHtmx) {
                return new Psr7Response(200, [
                    'HX-Redirect' => $fullLoginTargetUrl,
                    'Content-Type' => 'text/html; charset=UTF-8',
                ], '');
            }

            return new Psr7Response(302, [
                'Location' => $fullLoginTargetUrl,
            ]);
        }

        $tokenId = $request->getAttribute('auth_token_id');
        $tokenScopes = (array)($request->getAttribute('auth_token_scopes') ?? []);
        if (is_numeric($tokenId) && (int)$tokenId > 0) {
            $scopeAllowsAdmin = in_array('*', $tokenScopes, true)
                || in_array('system.admin_access', $tokenScopes, true)
                || in_array('admin.*', $tokenScopes, true);
            if (!$scopeAllowsAdmin) {
                $exception = new ForbiddenException('Token scope does not permit admin access');
                $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                    ? app(ExceptionHandler::class)
                    : new ExceptionHandler();
                return $exceptionHandler->handle($exception, $request);
            }
        }

        $isRoot = $this->authorization->hasCapability($userId, SystemCapability::ROOT, $tenantDbId)
            || ($roleId !== null && $this->authorization->roleHasCapability($roleId, SystemCapability::ROOT));

        if ($isRoot && empty($tokenId)) {
            $request = $request
                ->withAttribute('auth_user_id', $userId)
                ->withAttribute('user_id', $userId)
                ->withAttribute('role_id', $roleId ?? 1)
                ->withAttribute('granted_admin_access', true);

            return $handler->handle($request);
        }

        if (!$this->authorization->allows($userId, SystemCapability::ADMIN_ACCESS, $tenantDbId)) {
            $exception = new ForbiddenException(__('errors.forbidden'));
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        $routePermission = (string)($request->getAttribute('permission') ?? '');
        if ($routePermission !== '' && !$this->authorization->allows($userId, $routePermission, $tenantDbId)) {
            $exception = new ForbiddenException(__('errors.forbidden'));
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        $request = $request
            ->withAttribute('auth_user_id', $userId)
            ->withAttribute('user_id', $userId)
            ->withAttribute('role_id', $roleId)
            ->withAttribute('granted_admin_access', true);

        return $handler->handle($request);
    }
}
