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
    public function __construct(private readonly LoginSecurityInterface $security)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId > 0 && $this->security->currentSessionRevoked($userId)) {
            unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role']);
            if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return new Psr7Response(401, ['Content-Type' => 'application/json; charset=UTF-8'], json_encode(['error' => __('messages.unauthorized')], JSON_THROW_ON_ERROR));
            }
            if (strtolower($request->getHeaderLine('HX-Request')) === 'true') {
                return new Psr7Response(200, ['HX-Redirect' => route('login')], '');
            }
            return new Psr7Response(302, ['Location' => route('login')]);
        }
        return $handler->handle($request);
    }
}
