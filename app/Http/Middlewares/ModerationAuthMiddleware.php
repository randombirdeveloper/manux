<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Moderation\BanEnforcementService;
use App\Application\Moderation\ModerationPermissionService;
use App\Auth\PersonalAccessToken;
use App\Core\Container;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use App\Exceptions\UnauthorizedException;
use App\Http\Psr7Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ModerationAuthMiddleware implements MiddlewareInterface
{
    private ?ModerationPermissionService $permissions;
    private ?BanEnforcementService $bans;

    public function __construct(
        ?ModerationPermissionService $permissions = null,
        ?BanEnforcementService $bans = null
    ) {
        $container = Container::getInstance();
        $this->permissions = $permissions ?? ($container->has(ModerationPermissionService::class) ? $container->get(ModerationPermissionService::class) : null);
        $this->bans = $bans ?? ($container->has(BanEnforcementService::class) ? $container->get(BanEnforcementService::class) : null);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = $this->resolveUserId($request);

        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json')
            || str_contains($request->getHeaderLine('Content-Type'), 'application/json')
            || str_starts_with($request->getUri()->getPath(), '/api/');

        if ($userId <= 0) {
            if ($isJson) {
                $exception = new UnauthorizedException(__('messages.unauthorized'));
                $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class) ? app(ExceptionHandler::class) : new ExceptionHandler();
                return $exceptionHandler->handle($exception, $request);
            }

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

            return new Psr7Response(302, ['Location' => $redirectTarget], '');
        }

        if ($this->bans !== null && $this->bans->isSiteBanned($userId)) {
            $exception = new ForbiddenException(__('moderation.user_banned_from_site'));
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class) ? app(ExceptionHandler::class) : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        if ($this->permissions !== null && !$this->permissions->canAccessPanel($userId)) {
            $exception = new ForbiddenException(__('moderation.access_denied'));
            $exceptionHandler = function_exists('app') && app()->has(ExceptionHandler::class) ? app(ExceptionHandler::class) : new ExceptionHandler();
            return $exceptionHandler->handle($exception, $request);
        }

        $request = $request
            ->withAttribute('moderation_user_id', $userId)
            ->withAttribute('auth_user_id', $userId)
            ->withAttribute('user_id', $userId);
        return $handler->handle($request);
    }

    private function resolveUserId(ServerRequestInterface $request): int
    {
        $attrId = $request->getAttribute('auth_user_id');
        if (is_int($attrId) && $attrId > 0) {
            return $attrId;
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $sessionId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? null;
        if (is_int($sessionId) && $sessionId > 0) {
            return $sessionId;
        }
        if (is_string($sessionId) && ctype_digit($sessionId) && (int)$sessionId > 0) {
            return (int)$sessionId;
        }

        $authHeader = $request->getHeaderLine('Authorization');
        if (!empty($authHeader) && str_starts_with($authHeader, 'Bearer ')) {
            $token = trim(substr($authHeader, 7));
            $pat = new PersonalAccessToken();
            $verified = $pat->verifyToken($token);
            if ($verified !== null) {
                return (int)$verified['user_id'];
            }
        }

        return 0;
    }
}
