<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin\Infrastructure\Http\Middleware;

use App\Http\Psr7Response;
use App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class TwoFactorMiddleware implements MiddlewareInterface
{
    private TwoFactorAuthService $twoFactorService;

    public function __construct(?TwoFactorAuthService $twoFactorService = null)
    {
        $this->twoFactorService = $twoFactorService ?? new TwoFactorAuthService();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = (int)$request->getAttribute('auth_user_id', 0);
        if ($userId <= 0) {
            return $handler->handle($request);
        }

        if ($this->twoFactorService->isEnabled($userId)) {
            $isVerified = (bool)$request->getAttribute('2fa_verified', false);
            if (!$isVerified) {
                $payload = json_encode([
                    'success' => false,
                    'message' => __('two_factor.verification_required'),
                    '2fa_required' => true,
                ], JSON_UNESCAPED_UNICODE);

                return new Psr7Response(403, ['Content-Type' => 'application/json; charset=utf-8'], is_string($payload) ? $payload : '{}');
            }
        }

        return $handler->handle($request);
    }
}
