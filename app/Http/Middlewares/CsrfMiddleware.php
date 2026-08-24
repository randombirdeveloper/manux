<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class CsrfMiddleware implements MiddlewareInterface
{
    private string $sessionKey = '_csrf_token';

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (empty($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = bin2hex(random_bytes(32));
        }

        $method = strtoupper($request->getMethod());
        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            $parsedBody = $request->getParsedBody();
            $token = $parsedBody['_token'] ?? $request->getHeaderLine('X-CSRF-Token');

            if (empty($token) || !hash_equals($_SESSION[$this->sessionKey], (string)$token)) {
                $exception = new ForbiddenException(__('error.csrf_token_mismatch'));
                $handler = function_exists('app') && app()->has(ExceptionHandler::class)
                    ? app(ExceptionHandler::class)
                    : new ExceptionHandler();

                return $handler->handle($exception, $request);
            }
        }

        return $handler->handle($request);
    }

    public static function getToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}
