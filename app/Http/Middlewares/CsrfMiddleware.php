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
        $this->ensureSessionStarted();

        if (empty($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = bin2hex(random_bytes(32));
        }

        $method = strtoupper($request->getMethod());
        // Bearer token stateless API requests skip CSRF check
        $authHeader = $request->getHeaderLine('Authorization');
        $isBearerApi = str_starts_with($authHeader, 'Bearer ');

        if (!$isBearerApi && in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            if (!$this->validateOrigin($request)) {
                $exception = new ForbiddenException(__('error.csrf_token_mismatch'));
                $handler = function_exists('app') && app()->has(ExceptionHandler::class)
                    ? app(ExceptionHandler::class)
                    : new ExceptionHandler();

                return $handler->handle($exception, $request);
            }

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
        self::ensureSessionStarted();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function getField(): string
    {
        $token = self::getToken();
        return '<input type="hidden" name="_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function ensureSessionStarted(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            if (!headers_sent()) {
                session_set_cookie_params([
                    'httponly' => true,
                    'samesite' => 'Strict',
                    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                ]);
            }
            @session_start();
        }
    }

    private function validateOrigin(ServerRequestInterface $request): bool
    {
        $origin = $request->getHeaderLine('Origin');
        if (!empty($origin)) {
            $originHost = parse_url($origin, PHP_URL_HOST);
            $appHost = $request->getHeaderLine('Host') ?: ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $appHost = explode(':', $appHost)[0];
            if ($originHost && strtolower($originHost) !== strtolower($appHost)) {
                return false;
            }
        }
        return true;
    }
}
