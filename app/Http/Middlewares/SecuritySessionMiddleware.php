<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Contracts\LoginSecurityInterface;
use App\Http\Psr7Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SecuritySessionMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly ?LoginSecurityInterface $security = null)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId > 0) {
            if ($this->security !== null && $this->security->currentSessionRevoked($userId)) {
                unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role']);
                if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                    return new Psr7Response(401, ['Content-Type' => 'application/json; charset=UTF-8'], json_encode(['error' => __('messages.unauthorized')], JSON_THROW_ON_ERROR));
                }
                if (strtolower($request->getHeaderLine('HX-Request')) === 'true') {
                    return new Psr7Response(200, ['HX-Redirect' => route('login')], '');
                }
                return new Psr7Response(302, ['Location' => route('login')]);
            }

            $server = $request->getServerParams();
            $ip = (string)($server['REMOTE_ADDR'] ?? '');
            $ua = (string)$request->getHeaderLine('User-Agent');
            if (!\App\Security\SessionManager::verifyFingerprint($ip, $ua)) {
                unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $_SESSION['_sec_ip_subnet'], $_SESSION['_sec_ua_hash']);
                if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                    return new Psr7Response(401, ['Content-Type' => 'application/json; charset=UTF-8'], json_encode(['error' => __('messages.unauthorized')], JSON_THROW_ON_ERROR));
                }
                if (strtolower($request->getHeaderLine('HX-Request')) === 'true') {
                    return new Psr7Response(200, ['HX-Redirect' => route('login')], '');
                }
                return new Psr7Response(302, ['Location' => route('login')]);
            }
        }
        return $handler->handle($request);
    }
}
