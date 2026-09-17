<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Exceptions\ExceptionHandler;
use App\Exceptions\UnauthorizedException;
use App\Http\Psr7Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class WebAuthMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = $this->resolveSessionUserId();

        if ($userId > 0) {
            return $handler->handle(
                $request->withAttribute('auth_user_id', $userId)
            );
        }

        return $this->buildLoginRedirect($request);
    }

    private function resolveSessionUserId(): int
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId) && !(is_string($userId) && ctype_digit($userId))) {
            return 0;
        }

        return max(0, (int)$userId);
    }

    private function buildLoginRedirect(ServerRequestInterface $request): ResponseInterface
    {
        $currentUrl = (string)$request->getUri();
        $loginUrl = route('login');
        $redirectTarget = $loginUrl . '?return_to=' . urlencode($currentUrl);

        $isHtmx = strtolower($request->getHeaderLine('HX-Request')) === 'true';
        if ($isHtmx) {
            return new Psr7Response(200, [
                'HX-Redirect' => $redirectTarget,
                'Content-Type' => 'text/html; charset=UTF-8',
            ], '');
        }

        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json')
            || str_contains($request->getHeaderLine('Content-Type'), 'application/json');
        if ($isJson) {
            $exception = new UnauthorizedException(__('auth.login_required'));
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class)
                ? app(ExceptionHandler::class)
                : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        return new Psr7Response(302, ['Location' => $redirectTarget], '');
    }
}
