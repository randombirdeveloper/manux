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
    )
    {
        $this->jwtManager = $jwtManager ?? new JwtManager();
        $this->patManager = $patManager ?? new PersonalAccessToken();
        $container = Container::getInstance();
        $this->authorization = $authorization ?? ($container->has(PrincipalAuthorizationInterface::class)
            ? $container->get(PrincipalAuthorizationInterface::class)
            : null);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $authHeader = $request->getHeaderLine('Authorization');
        if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
            return $this->unauthorizedResponse($request);
        }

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
                               ->withAttribute('auth_token_scopes', $patUser['scopes'] ?? []);
            return $handler->handle($request);
        }

        return $this->unauthorizedResponse($request);
    }

    private function principalExists(int $userId): bool
    {
        return $userId > 0 && $this->authorization?->roleId($userId) !== null;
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
