<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Auth\RememberLoginService;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class RememberLoginMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly RememberLoginService $rememberLoginService,
        private readonly UserRepositoryInterface $userRepository,
        private readonly SessionAuthenticatorInterface $session
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            $cookies = $request->getCookieParams();
            $cookieToken = (string)($cookies[RememberLoginService::COOKIE_NAME] ?? ($_COOKIE[RememberLoginService::COOKIE_NAME] ?? ''));

            if ($cookieToken !== '') {
                $serverParams = $request->getServerParams();
                $userAgent = (string)($serverParams['HTTP_USER_AGENT'] ?? '');
                $ipAddress = (string)($serverParams['REMOTE_ADDR'] ?? '0.0.0.0');

                $resolvedUserId = $this->rememberLoginService->validateAndRotateToken($cookieToken, $userAgent, $ipAddress);

                if ($resolvedUserId !== null && $resolvedUserId > 0) {
                    $user = $this->userRepository->find($resolvedUserId);

                    if ($user instanceof User && $user->isActive() && !$user->isBanned() && !$user->isSuspended() && !$user->requiresEmailVerification()) {
                        $this->session->authenticate($user);
                    } else {
                        $this->rememberLoginService->revokeCurrentDevice($cookieToken);
                    }
                }
            }
        }

        return $handler->handle($request);
    }
}
