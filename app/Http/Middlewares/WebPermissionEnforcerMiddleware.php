<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\RbacEngine;
use App\Core\Container;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use App\Http\Htmx\HtmxRequestContext;
use App\Http\Psr7Response;
use App\I18n\Translator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class WebPermissionEnforcerMiddleware implements MiddlewareInterface
{
    private ?PrincipalAuthorizationInterface $authorization;
    private RbacEngine $rbac;
    private Translator $translator;

    public function __construct(
        ?PrincipalAuthorizationInterface $authorization = null,
        ?RbacEngine $rbac = null,
        ?Translator $translator = null
    ) {
        $container = Container::getInstance();
        $this->authorization = $authorization ?? ($container->has(PrincipalAuthorizationInterface::class)
            ? $container->get(PrincipalAuthorizationInterface::class)
            : null);
        $this->rbac = $rbac ?? new RbacEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $permission = (string)$request->getAttribute('permission', '');

        if ($permission === '') {
            return $handler->handle($request);
        }

        $userId = $this->resolveUserId($request);

        if ($userId > 0) {
            return $this->checkAuthenticatedPermission($request, $handler, $userId, $permission);
        }

        return $this->checkGuestPermission($request, $handler, $permission);
    }

    private function resolveUserId(ServerRequestInterface $request): int
    {
        $attrUserId = (int)($request->getAttribute('auth_user_id', 0) ?: $request->getAttribute('user_id', 0));
        if ($attrUserId > 0) {
            return $attrUserId;
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $sessionUserId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? null;
        if (is_int($sessionUserId) || (is_string($sessionUserId) && ctype_digit($sessionUserId))) {
            return max(0, (int)$sessionUserId);
        }

        return 0;
    }

    private function checkAuthenticatedPermission(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
        int $userId,
        string $permission
    ): ResponseInterface {
        $tenantDbId = (int)($request->getAttribute('tenant_database_id') ?? 1);
        $allowed = $this->authorization !== null
            && $this->authorization->allows($userId, $permission, $tenantDbId);

        if ($allowed) {
            return $handler->handle(
                $request->withAttribute('granted_permission', $permission)
            );
        }

        return $this->forbiddenResponse($request, $permission);
    }

    private function checkGuestPermission(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
        string $permission
    ): ResponseInterface {
        $guestAllowed = $this->rbac->guestHasPermission($permission);

        if ($guestAllowed) {
            return $handler->handle(
                $request->withAttribute('granted_permission', $permission)
                    ->withAttribute('is_guest_access', true)
            );
        }

        return $this->forbiddenResponse($request, $permission);
    }

    private function forbiddenResponse(ServerRequestInterface $request, string $permission): ResponseInterface
    {
        $messageKey = $this->resolvePermissionMessageKey($permission);

        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json')
            || str_contains($request->getHeaderLine('Content-Type'), 'application/json');

        if ($isJson) {
            $exception = new ForbiddenException($this->translator->trans($messageKey));
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        if (HtmxRequestContext::fromRequest($request)->isHtmx) {
            return new Psr7Response(403, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ], '<div class="alert alert-danger">' . sanitize($this->translator->trans($messageKey)) . '</div>');
        }

        $viewEngine = function_exists('app') && app()->has(\App\View\TemplateEngine::class)
            ? app(\App\View\TemplateEngine::class)
            : null;

        if ($viewEngine !== null) {
            $html = $viewEngine->render('errors/403', [
                'pageTitle' => $this->translator->trans('errors.forbidden'),
                'pageContent' => $this->translator->trans($messageKey),
            ], 'layouts/main');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], sanitize($this->translator->trans($messageKey)));
    }

    private function resolvePermissionMessageKey(string $permission): string
    {
        return match ($permission) {
            'thread.create' => 'auth.permission_denied_thread_create',
            'thread.edit', 'thread.edit_any' => 'auth.permission_denied_thread_edit',
            'post.create' => 'auth.permission_denied_post_create',
            'post.edit', 'post.edit_any' => 'auth.permission_denied_post_edit',
            default => 'auth.permission_denied',
        };
    }
}
