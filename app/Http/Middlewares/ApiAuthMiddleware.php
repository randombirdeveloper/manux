<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Auth\JwtManager;
use App\Auth\PersonalAccessToken;
use App\Http\Psr7Response;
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
            return $this->unauthorizedResponse();
        }

        $token = trim(substr($authHeader, 7));

        // 1. Try JWT validation
        $payload = $this->jwtManager->validateToken($token);
        if ($payload !== null && isset($payload['sub'])) {
            $request = $request->withAttribute('auth_user_id', (int)$payload['sub'])
                               ->withAttribute('auth_claims', $payload);
            return $handler->handle($request);
        }

        // 2. Fallback to Personal Access Token (PAT)
        $patUser = $this->patManager->verifyToken($token);
        if ($patUser !== null && isset($patUser['user_id'])) {
            $request = $request->withAttribute('auth_user_id', (int)$patUser['user_id'])
                               ->withAttribute('auth_token_scopes', $patUser['scopes'] ?? []);
            return $handler->handle($request);
        }

        return $this->unauthorizedResponse();
    }

    private function unauthorizedResponse(): ResponseInterface
    {
        $response = new Psr7Response(401, ['Content-Type' => 'application/json']);
        $response->getBody()->write(json_encode([
            'success' => false,
            'message' => __('messages.unauthorized')
        ], JSON_UNESCAPED_UNICODE));
        return $response;
    }
}
