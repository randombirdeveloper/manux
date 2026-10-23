<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\JwtManager;
use App\Auth\PersonalAccessToken;
use App\Core\Container;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\UnauthorizedException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class ApiAuthMiddleware implements MiddlewareInterface
{
    private JwtManager $jwtManager;
    private PersonalAccessToken $patManager;
    private ?PrincipalAuthorizationInterface $authorization;

    public function __construct(
        ?JwtManager $jwtManager = null,
        ?PersonalAccessToken $patManager = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $this->jwtManager = $jwtManager ?? new JwtManager();
        $this->patManager = $patManager ?? new PersonalAccessToken();
        $container = Container::getInstance();
        $this->authorization = $authorization ?? ($container->has(PrincipalAuthorizationInterface::class)
            ? $container->get(PrincipalAuthorizationInterface::class)
            : null);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        if (str_starts_with($path, '/api/v1/newsletter/subscribe') || str_starts_with($path, '/api/v1/newsletter/unsubscribe')) {
            return $handler->handle($request);
        }

        $authHeader = $request->getHeaderLine('Authorization');
        if (!empty($authHeader) && str_starts_with($authHeader, 'Bearer ')) {
            $token = trim(substr($authHeader, 7));

            $payload = $this->jwtManager->validateToken($token);
            $jwtUserId = (int)($payload['sub'] ?? 0);
            if ($payload !== null && $this->principalExists($jwtUserId)) {
                $request = $request->withAttribute('auth_user_id', $jwtUserId)
                                   ->withAttribute('auth_claims', $payload);
                return $handler->handle($request);
            }

            $patUser = $this->patManager->verifyToken($token);
            $patUserId = (int)($patUser['user_id'] ?? 0);
            if ($patUser !== null && $this->principalExists($patUserId)) {
                $request = $request->withAttribute('auth_user_id', $patUserId)
                                   ->withAttribute('auth_token_id', (int)($patUser['token_id'] ?? 0))
                                   ->withAttribute('auth_token_scopes', $patUser['scopes'] ?? [])
                                   ->withAttribute('auth_token_tenant_id', isset($patUser['tenant_id']) && is_numeric($patUser['tenant_id']) ? (int)$patUser['tenant_id'] : null);
                return $handler->handle($request);
            }
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $sessionUserId = (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? 0);
        if ($sessionUserId > 0 && $this->principalExists($sessionUserId)) {
            $request = $request->withAttribute('auth_user_id', $sessionUserId);
            return $handler->handle($request);
        }

        return $this->unauthorizedResponse($request);
    }

    private function principalExists(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        if ($this->authorization === null) {
            return false;
        }
        return $this->authorization->roleId($userId) !== null;
    }

    private function unauthorizedResponse(ServerRequestInterface $request): ResponseInterface
    {
        $exception = new UnauthorizedException(__('messages.unauthorized'));
        $handler = function_exists('app') && app()->has(ExceptionHandler::class)
            ? app(ExceptionHandler::class)
            : new ExceptionHandler();

        return $handler->handle($exception, $request);
    }
}
