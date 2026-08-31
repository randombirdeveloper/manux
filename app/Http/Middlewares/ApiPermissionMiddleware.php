<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class ApiPermissionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly string $permission,
        private readonly PrincipalAuthorizationInterface $authorization
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = (int)$request->getAttribute('auth_user_id', 0);
        $tokenId = (int)$request->getAttribute('auth_token_id', 0);
        $scopes = (array)$request->getAttribute('auth_token_scopes', []);
        $scopeAllows = $tokenId === 0 || $this->scopeAllows($scopes);

        if ($userId === 1 || ($scopeAllows && $this->authorization->allows($userId, $this->permission))) {
            return $handler->handle($request->withAttribute('granted_permission', $this->permission));
        }

        $exception = new ForbiddenException(__('errors.forbidden'));
        $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
            ? app(ExceptionHandler::class)
            : new ExceptionHandler();

        return $exceptionHandler->handle($exception, $request);
    }

    private function scopeAllows(array $scopes): bool
    {
        foreach ($scopes as $scope) {
            $normalized = trim((string)$scope);
            if ($normalized === '*' || $normalized === $this->permission) {
                return true;
            }

            if (str_ends_with($normalized, '.*') && str_starts_with($this->permission, substr($normalized, 0, -1))) {
                return true;
            }
        }

        return false;
    }
}
