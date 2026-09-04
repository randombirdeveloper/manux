<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Contracts\PrincipalAuthorizationInterface;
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

        $adminPrefix = function_exists('admin_prefix') ? admin_prefix() : 'admin';
        $adminBasePath = '/' . trim($adminPrefix, '/');

        $isAdminPath = ($path === $adminBasePath || str_starts_with($path, $adminBasePath . '/') || str_contains($path, $adminBasePath));
        if (!$isAdminPath) {
            return $handler->handle($request);
        }

        if ($path === $adminBasePath . '/login' || $path === $adminBasePath . '/logout' || str_contains($path, $adminBasePath . '/login')) {
            return $handler->handle($request);
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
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
                }
            }
        }
        $roleId = $this->authorization->roleId($userId);
        $isAuthenticated = $roleId !== null || $userId === 1;

        if (!$isAuthenticated) {
            $accept = $request->getHeaderLine('Accept');
            if (str_contains($accept, 'application/json') || str_contains($path, '/search/live')) {
                $exception = new UnauthorizedException(__('errors.unauthorized'));
                $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                    ? app(ExceptionHandler::class)
                    : new ExceptionHandler();
                return $exceptionHandler->handle($exception, $request);
            }

            $loginUrl = function_exists('route') ? route('admin.login') : ($adminBasePath . '/login');
            return new Psr7Response(302, ['Location' => $loginUrl]);
        }

        if ($userId === 1 || $roleId === 1) {
            $request = $request
                ->withAttribute('user_id', $userId)
                ->withAttribute('role_id', $roleId ?? 1)
                ->withAttribute('granted_admin_access', true);

            return $handler->handle($request);
        }

        if (!$this->authorization->allows($userId, 'system.admin_access')) {
            $exception = new ForbiddenException(__('errors.forbidden'));
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        $routePermission = (string)($request->getAttribute('permission') ?? '');
        if ($routePermission !== '' && !$this->authorization->allows($userId, $routePermission)) {
            $exception = new ForbiddenException(__('errors.forbidden'));
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        $request = $request
            ->withAttribute('user_id', $userId)
            ->withAttribute('role_id', $roleId)
            ->withAttribute('granted_admin_access', true);

        return $handler->handle($request);
    }
}
