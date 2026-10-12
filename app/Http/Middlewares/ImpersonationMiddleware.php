<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Auth\ImpersonationManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ImpersonationMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ?ImpersonationManager $impersonationManager = null
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $manager = $this->impersonationManager ?? new ImpersonationManager();

        if ($manager->isImpersonating()) {
            $adminId = $manager->getOriginalAdminId();
            $impersonatedUserId = $manager->getImpersonatedUserId();

            $request = $request
                ->withAttribute('impersonated_by', $adminId)
                ->withAttribute('impersonated_user_id', $impersonatedUserId)
                ->withAttribute('is_impersonating', true);
        }

        return $handler->handle($request);
    }
}
