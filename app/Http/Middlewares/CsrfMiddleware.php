<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Auth\JwtManager;
use App\Auth\PersonalAccessToken;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class CsrfMiddleware implements MiddlewareInterface
{
    private string $sessionKey = '_csrf_token';
    private ?JwtManager $jwtManager = null;
    private ?PersonalAccessToken $personalAccessToken = null;

    public function __construct(
        ?JwtManager $jwtManager = null,
        ?PersonalAccessToken $personalAccessToken = null
    ) {
        $this->jwtManager = $jwtManager;
        $this->personalAccessToken = $personalAccessToken;
    }

    private function getJwtManager(): ?JwtManager
    {
        if ($this->jwtManager === null) {
            try {
                $this->jwtManager = new JwtManager();
            } catch (\Throwable) {
                return null;
            }
        }
        return $this->jwtManager;
    }

    private function getPersonalAccessToken(): PersonalAccessToken
    {
        return $this->personalAccessToken ??= new PersonalAccessToken();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        self::ensureSessionStarted();

        if (empty($_SESSION[$this->sessionKey])) {
            $_SESSION[$this->sessionKey] = bin2hex(random_bytes(32));
        }

        $method = strtoupper($request->getMethod());

        $path = $request->getUri()->getPath();
        $normalizedPath = rtrim($path, '/') ?: '/';
        $hasSessionUser = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_user_id']);

        $authHeader = $request->getHeaderLine('Authorization');
        $isBearerApi = false;
        if (!empty($authHeader) && str_starts_with($authHeader, 'Bearer ') && (!$hasSessionUser || str_starts_with($normalizedPath, '/api/'))) {
            $token = trim(substr($authHeader, 7));
            $jwt = $this->getJwtManager();
            if (($jwt !== null && $jwt->validateToken($token) !== null) || $this->getPersonalAccessToken()->verifyToken($token) !== null) {
                $isBearerApi = true;
            }
        }
        $routeName = (string)($request->getAttribute('route_name') ?? '');
        $publicApiRouteNames = [
            'api.v1.auth.login',
            'api.v1.auth.register',
            'api.v1.auth.forgot_password',
            'api.v1.auth.reset_password',
            'api.v1.newsletter.subscribe',
            'api.v1.maintenance.bypass',
        ];
        if ($routeName !== '' && in_array($routeName, $publicApiRouteNames, true)) {
            $isBearerApi = true;
        }

        if (!$isBearerApi) {
            $publicApiPaths = [];
            if (class_exists(\App\Core\Routing\RouteCatalog::class)) {
                $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
                foreach ($publicApiRouteNames as $name) {
                    $def = $catalog->get($name);
                    if ($def !== null) {
                        $p = $def->getPath();
                        if ($p !== null && $p !== '') {
                            $publicApiPaths[] = rtrim($p, '/') ?: '/';
                        }
                    }
                }
            }
            if (!empty($publicApiPaths) && in_array($normalizedPath, $publicApiPaths, true)) {
                $isBearerApi = true;
            }
        }

        $exemptEndpoints = [
            function_exists('endpoint_resolve') ? endpoint_resolve('api.v1.telemetry.web_vitals') : '/api/v1/telemetry/web-vitals',
            function_exists('endpoint_resolve') ? endpoint_resolve('api.v1.maintenance.bypass') : '/api/v1/maintenance/bypass',
        ];
        if (in_array($normalizedPath, $exemptEndpoints, true)) {
            $isBearerApi = true;
        }

        if (!$isBearerApi && in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            if (!$this->validateOrigin($request)) {
                $exception = new ForbiddenException(__('errors.csrf_token_mismatch'));
                $handlerObj = function_exists('app') && app()->has(ExceptionHandler::class)
                    ? app(ExceptionHandler::class)
                    : new ExceptionHandler();

                return $handlerObj->handle($exception, $request);
            }

            $parsedBody = $request->getParsedBody();
            $bodyToken = is_array($parsedBody) ? ($parsedBody['_token'] ?? ($parsedBody['csrf_token'] ?? null)) : null;
            $token = $bodyToken ?? $request->getHeaderLine('X-CSRF-Token');

            if (empty($token)) {
                $headers = array_change_key_case($request->getHeaders(), CASE_LOWER);
                if (isset($headers['x-csrf-token'][0])) {
                    $token = $headers['x-csrf-token'][0];
                }
            }

            if (empty($token) || !hash_equals($_SESSION[$this->sessionKey], (string)$token)) {
                $exception = new ForbiddenException(__('errors.csrf_token_mismatch'));
                $handlerObj = function_exists('app') && app()->has(ExceptionHandler::class)
                    ? app(ExceptionHandler::class)
                    : new ExceptionHandler();

                return $handlerObj->handle($exception, $request);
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
        return '<input type="hidden" name="_token" value="' . sanitize($token) . '">';
    }

    public static function ensureSessionStarted(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            if (!headers_sent()) {
                session_set_cookie_params([
                    'httponly' => true,
                    'samesite' => 'Strict',
                    'secure' => function_exists('is_https') ? is_https() : (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                ]);
            }
            session_start();
        }
    }

    private function validateOrigin(ServerRequestInterface $request): bool
    {
        $origin = $request->getHeaderLine('Origin');
        if (!empty($origin)) {
            $originHost = strtolower((string)parse_url($origin, PHP_URL_HOST));
            $appHost = $request->getHeaderLine('X-Forwarded-Host')
                ?: ($request->getHeaderLine('Host')
                ?: ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost')));
            $appHost = strtolower(explode(':', $appHost)[0]);

            if ($originHost !== '' && $originHost !== $appHost) {
                $localHosts = ['localhost', '127.0.0.1', '::1'];
                if (in_array($originHost, $localHosts, true) && in_array($appHost, $localHosts, true)) {
                    return true;
                }
                return false;
            }
        }
        return true;
    }
}
