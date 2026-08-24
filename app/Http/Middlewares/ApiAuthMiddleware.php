<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Auth\JwtManager;
use App\Auth\PersonalAccessToken;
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

    public function __construct(?JwtManager $jwtManager = null, ?PersonalAccessToken $patManager = null)
    {
        $this->jwtManager = $jwtManager ?? new JwtManager();
        $this->patManager = $patManager ?? new PersonalAccessToken();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $authHeader = $request->getHeaderLine('Authorization');
        if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
            return $this->unauthorizedResponse($request);
        }

        $token = trim(substr($authHeader, 7));

        $payload = $this->jwtManager->validateToken($token);
        if ($payload !== null && isset($payload['sub'])) {
            $request = $request->withAttribute('auth_user_id', (int)$payload['sub'])
                               ->withAttribute('auth_claims', $payload);
            return $handler->handle($request);
        }

        $patUser = $this->patManager->verifyToken($token);
        if ($patUser !== null && isset($patUser['user_id'])) {
            $request = $request->withAttribute('auth_user_id', (int)$patUser['user_id'])
                               ->withAttribute('auth_token_scopes', $patUser['scopes'] ?? []);
            return $handler->handle($request);
        }

        return $this->unauthorizedResponse($request);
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

