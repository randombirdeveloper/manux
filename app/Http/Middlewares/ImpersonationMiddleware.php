<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Auth\ImpersonationManager;
use App\Http\Contracts\MiddlewareInterface;
use App\Http\Contracts\RequestHandlerInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

final class ImpersonationMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ?ImpersonationManager $impersonationManager = null
    ) {
    }

    public function process(Psr7Request $request, RequestHandlerInterface $handler): Psr7Response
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
