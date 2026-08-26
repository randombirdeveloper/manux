<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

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
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()?->getPath() ?? '';
        if ($path === '' || $path === '/') {
            $rawUri = $request->getServerParams()['REQUEST_URI'] ?? '/';
            $pos = strpos($rawUri, '?');
            $path = $pos !== false ? substr($rawUri, 0, $pos) : $rawUri;
        }
        $path = '/' . trim($path, '/');

        $adminPrefix = function_exists('admin_prefix') ? admin_prefix() : 'admin';
        $adminBasePath = '/' . trim($adminPrefix, '/');

        // Enforce authentication for all admin routes
        $isAdminPath = ($path === $adminBasePath || str_starts_with($path, $adminBasePath . '/') || str_contains($path, $adminBasePath));
        if (!$isAdminPath) {
            return $handler->handle($request);
        }

        // Whitelisted admin routes (Login, Login Post, Logout)
        if ($path === $adminBasePath . '/login' || $path === $adminBasePath . '/logout' || str_contains($path, $adminBasePath . '/login')) {
            return $handler->handle($request);
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $isAuthenticated = !empty($_SESSION['admin_authenticated'])
            || (!empty($_SESSION['user_id']) && (($_SESSION['role_id'] ?? 4) <= 3));

        if (!$isAuthenticated) {
            $accept = $request->getHeaderLine('Accept');
            if (str_contains($accept, 'application/json') || str_contains($path, '/search/live')) {
                $exception = new UnauthorizedException(__('error.unauthorized'));
                $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                    ? app(ExceptionHandler::class)
                    : new ExceptionHandler();
                return $exceptionHandler->handle($exception, $request);
            }

            $loginUrl = function_exists('route') ? route('admin.login') : ($adminBasePath . '/login');
            return new Psr7Response(302, ['Location' => $loginUrl]);
        }

        $roleId = (int)($_SESSION['role_id'] ?? 1);
        if ($roleId > 3) {
            $exception = new ForbiddenException(__('error.unauthorized'));
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        $request = $request
            ->withAttribute('user_id', $_SESSION['user_id'] ?? 1)
            ->withAttribute('role_id', $roleId)
            ->withAttribute('is_admin', true);

        return $handler->handle($request);
    }
}
