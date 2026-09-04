<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Plugins\TwoFactorAuthPlugin\Infrastructure\Http\Middleware\TwoFactorMiddleware as PluginTwoFactorMiddleware;
use App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class TwoFactorMiddleware implements MiddlewareInterface
{
    private PluginTwoFactorMiddleware $delegate;

    public function __construct(?TwoFactorAuthService $twoFactorService = null)
    {
        $this->delegate = new PluginTwoFactorMiddleware($twoFactorService);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        return $this->delegate->process($request, $handler);
    }
}
