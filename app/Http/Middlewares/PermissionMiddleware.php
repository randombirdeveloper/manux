<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\RbacEngine;
use App\Auth\RequestPrincipal;
use App\Core\Container;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use App\Exceptions\UnauthorizedException;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Tenancy\TenantIdentity;
use App\Tenancy\TenantResolver;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class PermissionMiddleware implements MiddlewareInterface
{
    private string $permission;
    private ?PrincipalAuthorizationInterface $authorization;
    private RbacEngine $rbac;
    private Translator $translator;

    public function __construct(
        \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|\BackedEnum|string $permission,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?RbacEngine $rbac = null,
        ?Translator $translator = null
    ) {
        $this->permission = class_exists(\App\Security\PermissionRegistry::class)
            ? \App\Security\PermissionRegistry::getInstance()->normalize($permission)
            : ($permission instanceof \Framework\Contracts\Security\PermissionKeyInterface ? $permission->key() : ($permission instanceof \BackedEnum ? (string)$permission->value : (string)$permission));
        $container = Container::getInstance();
        $this->authorization = $authorization ?? ($container->has(PrincipalAuthorizationInterface::class)
            ? $container->get(PrincipalAuthorizationInterface::class)
            : null);
        $this->rbac = $rbac ?? new RbacEngine();
        $this->translator = $translator ?? ($container->has(Translator::class) ? $container->get(Translator::class) : new Translator());
    }

    public function getPermission(): string
    {
        return $this->permission;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $permission = $this->permission;
        if ($permission === '') {
            return $handler->handle($request);
        }

        $principal = $this->resolvePrincipal($request);
        $tenantDbId = $principal->getTenantDatabaseId();

        if (!$principal->isAuthenticated()) {

            if ($this->rbac->guestHasPermission($permission)) {
                $enriched = $request
                    ->withAttribute('granted_permission', $permission)
                    ->withAttribute('is_guest_access', true)
                    ->withAttribute('principal', $principal);
                return $handler->handle($enriched);
            }

            return $this->unauthorizedResponse($request);
        }

        if ($principal->getAuthMethod() === 'pat' || ($principal->getTokenId() !== null && $principal->getTokenId() > 0)) {
            if (!$principal->allowsScope($permission)) {
                return $this->forbiddenResponse($request, $permission, 'Token scope does not permit this action');
            }
        }

        $userId = $principal->getUserId();
        $allowed = $this->authorization !== null && $this->authorization->allows($userId, $permission, $tenantDbId);

        if ($allowed) {
            $enriched = $request
                ->withAttribute('granted_permission', $permission)
                ->withAttribute('principal', $principal);
            return $handler->handle($enriched);
        }

        return $this->forbiddenResponse($request, $permission);
    }

    private function resolvePrincipal(ServerRequestInterface $request): RequestPrincipal
    {
        $principal = $request->getAttribute('principal');
        if ($principal instanceof RequestPrincipal) {
            return $principal;
        }

        $userId = (int)($request->getAttribute('auth_user_id', 0) ?: $request->getAttribute('user_id', 0));
        if ($userId <= 0) {
            if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
                @session_start();
            }
            $sessId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? null;
            if (is_numeric($sessId) && (int)$sessId > 0) {
                $userId = (int)$sessId;
            }
        }

        $tenant = $request->getAttribute('tenant');
        if (!$tenant instanceof TenantIdentity) {
            $tenantIdSlug = (string)($request->getAttribute('tenant_id') ?? 'default');
            $tenantDbId = (int)($request->getAttribute('tenant_database_id') ?? 1);
            $tenant = TenantIdentity::fromSlug($tenantIdSlug, $tenantDbId);
        }

        if ($userId <= 0) {
            return RequestPrincipal::guest($tenant);
        }

        $roleId = $this->authorization?->roleId($userId, $tenant->getId());
        $isRoot = $this->authorization?->hasCapability($userId, \App\Domain\Enums\SystemCapability::ROOT, $tenant->getId()) ?? false;

        $tokenId = $request->getAttribute('auth_token_id');
        $tokenScopes = (array)($request->getAttribute('auth_token_scopes') ?? []);
        $authMethod = is_numeric($tokenId) && (int)$tokenId > 0 ? 'pat' : ($request->getAttribute('auth_claims') !== null ? 'jwt' : 'session');

        return RequestPrincipal::authenticated(
            userId: $userId,
            authMethod: $authMethod,
            tenant: $tenant,
            roleId: $roleId,
            isRoot: $isRoot,
            tokenScopes: $tokenScopes,
            tokenId: is_numeric($tokenId) ? (int)$tokenId : null
        );
    }

    private function unauthorizedResponse(ServerRequestInterface $request): ResponseInterface
    {
        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json')
            || str_contains($request->getHeaderLine('Content-Type'), 'application/json')
            || str_starts_with($request->getUri()->getPath(), '/api/');

        if ($isJson) {
            $exception = new UnauthorizedException(__('messages.unauthorized') ?? __('auth.login_required'));
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        $isHtmx = strtolower($request->getHeaderLine('HX-Request')) === 'true';
        $currentUrl = (string)$request->getUri();
        $loginUrl = route('login');
        $redirectTarget = $loginUrl . '?return_to=' . urlencode($currentUrl);

        if ($isHtmx) {
            return new Psr7Response(200, [
                'HX-Redirect' => $redirectTarget,
                'Content-Type' => 'text/html; charset=UTF-8',
            ], '');
        }

        return new Psr7Response(302, ['Location' => $redirectTarget], '');
    }

    private function forbiddenResponse(ServerRequestInterface $request, string $permission, ?string $customMessage = null): ResponseInterface
    {
        $messageKey = $this->resolvePermissionMessageKey($permission);
        $message = $customMessage ?? $this->translator->trans($messageKey);

        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json')
            || str_contains($request->getHeaderLine('Content-Type'), 'application/json')
            || str_starts_with($request->getUri()->getPath(), '/api/');

        if ($isJson) {
            $exception = new ForbiddenException($message);
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        $isHtmx = strtolower($request->getHeaderLine('HX-Request')) === 'true';
        if ($isHtmx) {
            return new Psr7Response(403, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ], '<div class="alert alert-danger">' . sanitize($message) . '</div>');
        }

        $container = Container::getInstance();
        $viewEngine = $container->has(\App\View\TemplateEngine::class)
            ? $container->get(\App\View\TemplateEngine::class)
            : null;

        if ($viewEngine !== null) {
            $html = $viewEngine->render('errors/403', [
                'pageTitle' => $this->translator->trans('errors.forbidden'),
                'pageContent' => $message,
            ], 'layouts/main');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], sanitize($message));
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
